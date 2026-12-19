<?php

declare(strict_types=1);

use LaravelAuditor\Context\Reviews\ChangeReviewBuilder;
use LaravelAuditor\Context\Reviews\ChangeReviewRenderer;
use LaravelAuditor\Context\Snapshots\DependencySnapshot;
use LaravelAuditor\Context\Snapshots\SnapshotBuilder;
use LaravelAuditor\Context\Snapshots\SnapshotComparator;

/** @param array<string, mixed> $manifest @param array<string, mixed> $lock */
function dependencySnapshotFixture(array $manifest, array $lock): string
{
    $directory = sys_get_temp_dir().'/laravel-auditor-dependencies-'.uniqid('', true);
    mkdir($directory, 0700, true);
    file_put_contents($directory.'/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR));

    if (! array_key_exists('content-hash', $lock)) {
        $fixtureManifest = $manifest;
        ksort($fixtureManifest);
        $lock['content-hash'] = hash('md5', json_encode($fixtureManifest, JSON_THROW_ON_ERROR));
    }
    file_put_contents($directory.'/composer.lock', json_encode($lock, JSON_THROW_ON_ERROR));

    return $directory;
}

/** @param array<string, mixed> $extra */
function dependencyPackage(string $name, string $version, array $extra = []): array
{
    return ['name' => $name, 'version' => $version, ...$extra];
}

/** @param array<string, mixed> $snapshot @param array<string, mixed> $dependencies @return array<string, mixed> */
function dependencySnapshotWithSection(array $snapshot, array $dependencies): array
{
    $snapshot['sections']['dependencies'] = $dependencies;

    return $snapshot;
}

it('captures only deterministic lockfile package identities with directness and production or development scope', function () {
    $manifest = [
        'require' => ['acme/direct' => '^2.0', 'php' => '^8.3'],
        'require-dev' => ['acme/test-runner' => '^1.0'],
        'repositories' => [['type' => 'composer', 'url' => 'https://user:private-token@packages.example.test']],
    ];
    $lock = [
        'packages' => [
            dependencyPackage('acme/transitive', '1.4.0', ['source' => ['url' => 'https://private.example.test/repo.git'], 'dist' => ['url' => 'https://private.example.test/archive.zip']]),
            dependencyPackage('acme/direct', '2.1.0', ['custom-secret' => 'never-export-this']),
        ],
        'packages-dev' => [
            dependencyPackage('acme/dev-transitive', '3.0.0'),
            dependencyPackage('acme/test-runner', '1.2.0'),
        ],
    ];
    $directory = dependencySnapshotFixture($manifest, $lock);

    try {
        $first = DependencySnapshot::capture($directory);
        $second = DependencySnapshot::capture($directory);
        $serialized = json_encode($first, JSON_THROW_ON_ERROR);

        expect($first)->toEqual($second)
            ->and($first['status'])->toBe('observed')
            ->and($first['entries'])->toBe([
                ['name' => 'acme/dev-transitive', 'version' => '3.0.0', 'scope' => 'development', 'relationship' => 'transitive'],
                ['name' => 'acme/direct', 'version' => '2.1.0', 'scope' => 'production', 'relationship' => 'direct'],
                ['name' => 'acme/test-runner', 'version' => '1.2.0', 'scope' => 'development', 'relationship' => 'direct'],
                ['name' => 'acme/transitive', 'version' => '1.4.0', 'scope' => 'production', 'relationship' => 'transitive'],
            ])
            ->and($serialized)->not->toContain('private-token', 'private.example.test', 'never-export-this', 'repositories', 'source', 'dist');
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
});

it('reports missing, malformed and inconsistent lockfiles with fixed unavailable reasons', function (string $case, string $reason) {
    $directory = dependencySnapshotFixture(['require' => []], ['packages' => [], 'packages-dev' => []]);

    try {
        if ($case === 'missing') {
            unlink($directory.'/composer.lock');
        } elseif ($case === 'malformed') {
            file_put_contents($directory.'/composer.lock', '{not-json');
        } elseif ($case === 'oversized') {
            file_put_contents($directory.'/composer.lock', str_repeat(' ', 16_777_217));
        } else {
            file_put_contents($directory.'/composer.lock', json_encode([
                'packages' => [dependencyPackage('acme/duplicate', '1.0.0'), dependencyPackage('acme/duplicate', '2.0.0')],
                'packages-dev' => [],
            ], JSON_THROW_ON_ERROR));
        }

        expect(DependencySnapshot::capture($directory))
            ->toBe(['status' => 'unavailable', 'reason' => $reason, 'entries' => []]);
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
})->with([
    'missing lockfile' => ['missing', 'lockfile_missing'],
    'malformed lockfile' => ['malformed', 'lockfile_malformed'],
    'oversized lockfile' => ['oversized', 'lockfile_malformed'],
    'inconsistent duplicate packages' => ['inconsistent', 'lockfile_inconsistent'],
]);

it('rejects top-level JSON arrays for Composer object files', function () {
    $directory = dependencySnapshotFixture([], []);

    try {
        expect(DependencySnapshot::capture($directory))->toBe([
            'status' => 'unavailable',
            'reason' => 'manifest_malformed',
            'entries' => [],
        ]);

        file_put_contents($directory.'/composer.json', json_encode(['require' => []], JSON_THROW_ON_ERROR));
        file_put_contents($directory.'/composer.lock', '[]');

        expect(DependencySnapshot::capture($directory))->toBe([
            'status' => 'unavailable',
            'reason' => 'lockfile_malformed',
            'entries' => [],
        ]);
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
});

it('marks malformed manifests and unsatisfied direct requirements explicitly', function () {
    $malformed = dependencySnapshotFixture(['require' => []], ['packages' => [], 'packages-dev' => []]);
    $inconsistent = dependencySnapshotFixture(['require' => ['acme/missing' => '^1.0']], ['packages' => [], 'packages-dev' => []]);

    try {
        file_put_contents($malformed.'/composer.json', '{not-json');

        expect(DependencySnapshot::capture($malformed))->toBe(['status' => 'unavailable', 'reason' => 'manifest_malformed', 'entries' => []])
            ->and(DependencySnapshot::capture($inconsistent))->toBe(['status' => 'partial', 'reason' => 'manifest_lock_mismatch', 'entries' => []]);
    } finally {
        foreach ([$malformed, $inconsistent] as $directory) {
            @unlink($directory.'/composer.json');
            @unlink($directory.'/composer.lock');
            @rmdir($directory);
        }
    }
});

it('marks development coverage partial when Composer lock metadata excludes development dependencies', function () {
    $directory = dependencySnapshotFixture(
        ['require' => ['acme/app' => '^1.0'], 'require-dev' => ['acme/test' => '^1.0']],
        ['packages' => [dependencyPackage('acme/app', '1.2.0')], 'packages-dev' => null],
    );

    try {
        expect(DependencySnapshot::capture($directory))->toBe([
            'status' => 'partial',
            'reason' => 'development_dependencies_unavailable',
            'entries' => [['name' => 'acme/app', 'version' => '1.2.0', 'scope' => 'production', 'relationship' => 'direct']],
        ]);
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
});

it('compares dependency additions, removals, version, scope and relationship changes in unified review', function () {
    $beforeDirectory = dependencySnapshotFixture(
        ['require' => ['acme/app' => '^1.0', 'acme/shared' => '^1.0'], 'require-dev' => ['acme/tool' => '^1.0']],
        [
            'packages' => [dependencyPackage('acme/app', '1.0.0'), dependencyPackage('acme/shared', '1.0.0'), dependencyPackage('acme/tool', '1.0.0')],
            'packages-dev' => [dependencyPackage('acme/tool', '1.0.0'), dependencyPackage('acme/old-dev', '1.0.0')],
        ],
    );
    $afterDirectory = dependencySnapshotFixture(
        ['require' => ['acme/app' => '^2.0', 'acme/new' => '^1.0'], 'require-dev' => ['acme/shared' => '^1.0']],
        [
            'packages' => [dependencyPackage('acme/app', '2.0.0'), dependencyPackage('acme/new', '1.1.0')],
            'packages-dev' => [dependencyPackage('acme/shared', '1.0.0'), dependencyPackage('acme/tool', '1.0.0')],
        ],
    );

    try {
        $before = dependencySnapshotWithSection(app(SnapshotBuilder::class)->capture(), DependencySnapshot::capture($beforeDirectory));
        $after = dependencySnapshotWithSection(app(SnapshotBuilder::class)->capture(), DependencySnapshot::capture($afterDirectory));
        $diff = app(SnapshotComparator::class)->compare($before, $after);
        $dependencies = $diff['changes']['dependencies'];
        $review = app(ChangeReviewBuilder::class)->review($before, $after);
        $rendered = ChangeReviewRenderer::render($review, 'markdown');
        $text = ChangeReviewRenderer::render($review, 'text');

        expect($dependencies['status'])->toBe('compared')
            ->and($dependencies['added'])->toContain(['name' => 'acme/new', 'version' => '1.1.0', 'scope' => 'production', 'relationship' => 'direct'])
            ->and($dependencies['removed'])->toContain(['name' => 'acme/old-dev', 'version' => '1.0.0', 'scope' => 'development', 'relationship' => 'transitive'])
            ->and($dependencies['modified'])->toContain([
                'name' => 'acme/app',
                'before' => ['version' => '1.0.0', 'scope' => 'production', 'relationship' => 'direct'],
                'after' => ['version' => '2.0.0', 'scope' => 'production', 'relationship' => 'direct'],
            ])
            ->and($dependencies['modified'])->toContain([
                'name' => 'acme/shared',
                'before' => ['version' => '1.0.0', 'scope' => 'production', 'relationship' => 'direct'],
                'after' => ['version' => '1.0.0', 'scope' => 'development', 'relationship' => 'direct'],
            ])
            ->and($diff['has_changes'])->toBeTrue()
            ->and($review['coverage']['dependencies'])->toBeTrue()
            ->and($rendered)->toContain('Composer dependencies', 'acme/app', 'acme/old-dev')
            ->and($text)->toContain('Composer dependencies', 'acme/app', 'acme/old-dev');
    } finally {
        foreach ([$beforeDirectory, $afterDirectory] as $directory) {
            @unlink($directory.'/composer.json');
            @unlink($directory.'/composer.lock');
            @rmdir($directory);
        }
    }
});

it('does not claim dependency changes when either snapshot has incomplete lockfile evidence', function () {
    $completeDirectory = dependencySnapshotFixture(['require' => [], 'require-dev' => []], ['packages' => [], 'packages-dev' => []]);
    $incompleteDirectory = dependencySnapshotFixture(['require' => [], 'require-dev' => ['acme/test' => '^1']], ['packages' => [], 'packages-dev' => null]);

    try {
        $before = dependencySnapshotWithSection(app(SnapshotBuilder::class)->capture(), DependencySnapshot::capture($completeDirectory));
        $after = dependencySnapshotWithSection(app(SnapshotBuilder::class)->capture(), DependencySnapshot::capture($incompleteDirectory));
        $diff = app(SnapshotComparator::class)->compare($before, $after);
        $dependencies = $diff['changes']['dependencies'];
        $review = app(ChangeReviewBuilder::class)->review($before, $after);
        $rendered = ChangeReviewRenderer::render($review, 'markdown');

        expect($dependencies['status'])->toBe('incomplete')
            ->and($dependencies['added'])->toBeEmpty()
            ->and($dependencies['removed'])->toBeEmpty()
            ->and($dependencies['modified'])->toBeEmpty()
            ->and($dependencies['evidence']['after'])->toBe(['status' => 'partial', 'reason' => 'development_dependencies_unavailable'])
            ->and($review['coverage']['dependencies'])->toBeFalse()
            ->and($rendered)->toContain('Composer dependencies', 'package differences are withheld', 'development_dependencies_unavailable');
    } finally {
        foreach ([$completeDirectory, $incompleteDirectory] as $directory) {
            @unlink($directory.'/composer.json');
            @unlink($directory.'/composer.lock');
            @rmdir($directory);
        }
    }
});

it('keeps dependency comparison optional for legacy snapshots and validates captured entries strictly', function () {
    $base = app(SnapshotBuilder::class)->capture();
    $legacy = app(SnapshotComparator::class)->compare($base, $base);
    $complete = ['status' => 'observed', 'entries' => [dependencyPackage('acme/a', '1.0.0') + ['scope' => 'production', 'relationship' => 'direct']]];
    $withDependencies = dependencySnapshotWithSection($base, $complete);
    $omitted = app(SnapshotComparator::class)->compare($base, $withDependencies);
    $malformed = $withDependencies;
    $malformed['sections']['dependencies']['entries'][0]['repository'] = 'https://private.example.test';

    expect($legacy['changes'])->not->toHaveKey('dependencies')
        ->and($omitted['changes']['dependencies']['status'])->toBe('omitted')
        ->and($omitted['changes']['dependencies']['added'])->toBeEmpty()
        ->and(fn () => app(SnapshotComparator::class)->compare($malformed, $malformed))
        ->toThrow(RuntimeException::class);
});

it('publishes a strict shared dependency change schema and keeps the Rust resource synchronized', function () {
    $schemaPath = dirname(__DIR__, 2).'/resources/auditor/schema/change-review.schema.json';
    $schema = json_decode((string) file_get_contents($schemaPath), true, flags: JSON_THROW_ON_ERROR);
    $dependency = $schema['$defs']['composerDependencyComparison'];
    $entry = $schema['$defs']['composerDependencyEntry'];

    expect($dependency['properties']['status']['enum'])->toBe(['compared', 'incomplete', 'omitted'])
        ->and($dependency['additionalProperties'])->toBeFalse()
        ->and($entry['required'])->toBe(['name', 'version', 'scope', 'relationship'])
        ->and($entry['additionalProperties'])->toBeFalse()
        ->and($entry['properties']['scope']['enum'])->toBe(['production', 'development', 'production_and_development'])
        ->and($entry['properties']['relationship']['enum'])->toBe(['direct', 'transitive'])
        ->and(file_get_contents(dirname(__DIR__, 2).'/packages/rust/resources/schema/change-review.schema.json'))->toBe(file_get_contents($schemaPath));
});

it('verifies Composer-generated freshness, platform requirements, and the actual install scopes', function () {
    $fixture = dirname(__DIR__).'/Fixtures/composer-dependency-snapshot';
    $captured = DependencySnapshot::capture($fixture);
    expect($captured['status'])->toBe('observed')
        ->and($captured['entries'])->toBe([
            ['name' => 'audit-fixture/runtime', 'version' => '1.2.0', 'scope' => 'production', 'relationship' => 'direct'],
            ['name' => 'audit-fixture/runtime-helper', 'version' => '1.0.0', 'scope' => 'production', 'relationship' => 'transitive'],
            ['name' => 'audit-fixture/test-tool', 'version' => '2.0.0', 'scope' => 'development', 'relationship' => 'direct'],
        ]);

    $manifest = json_decode((string) file_get_contents($fixture.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $lock = json_decode((string) file_get_contents($fixture.'/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
    $manifest['require']['audit-fixture/runtime'] = '^2';
    $directory = dependencySnapshotFixture($manifest, $lock);

    try {
        $stale = DependencySnapshot::capture($directory);
        expect($stale['status'])->toBe('partial')
            ->and($stale['reason'])->toBe('manifest_lock_mismatch')
            ->and(DependencySnapshot::compare($captured, $stale)['status'])->toBe('incomplete');
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
});

it('only attributes compatible unambiguous dependency providers without changing lock membership', function (array $packages, array $dev, array $root, string $status, array $direct) {
    $directory = dependencySnapshotFixture(
        ['require' => ['audit-fixture/virtual' => '^2.0'], ...$root],
        ['packages' => $packages, 'packages-dev' => $dev],
    );

    try {
        $capture = DependencySnapshot::capture($directory);
        $directEntries = array_values(array_filter($capture['entries'], static fn (array $entry): bool => $entry['relationship'] === 'direct'));
        expect($capture['status'])->toBe($status)
            ->and(array_column($directEntries, 'name'))->toBe($direct);
        foreach ($dev as $package) {
            $entry = array_values(array_filter($capture['entries'], static fn (array $entry): bool => $entry['name'] === $package['name']));
            expect($entry[0]['scope'])->toBe('development');
        }
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
})->with([
    'compatible provider' => [[dependencyPackage('audit-fixture/provider', '1.0.0', ['provide' => ['audit-fixture/virtual' => '^2']])], [], [], 'observed', ['audit-fixture/provider']],
    'incompatible provider' => [[dependencyPackage('audit-fixture/provider', '1.0.0', ['provide' => ['audit-fixture/virtual' => '^1']])], [], [], 'partial', []],
    'dev-only provider for prod requirement' => [[], [dependencyPackage('audit-fixture/provider', '2.0.0', ['replace' => ['audit-fixture/virtual' => 'self.version']])], [], 'partial', []],
    'ambiguous providers' => [[dependencyPackage('audit-fixture/provider', '1.0.0', ['provide' => ['audit-fixture/virtual' => '^2']]), dependencyPackage('audit-fixture/other', '2.0.0', ['replace' => ['audit-fixture/virtual' => 'self.version']])], [], [], 'partial', []],
    'root replacement' => [[], [], ['replace' => ['audit-fixture/virtual' => 'self.version']], 'partial', []],
]);

it('rejects duplicate escaped JSON keys and fails closed when freshness cannot be checked', function () {
    $directory = dependencySnapshotFixture(['require' => []], ['packages' => [], 'packages-dev' => [], 'content-hash' => null]);

    try {
        expect(DependencySnapshot::capture($directory))->toBe(['status' => 'partial', 'reason' => 'lockfile_freshness_unavailable', 'entries' => []]);
        file_put_contents($directory.'/composer.lock', '{"packages":null,"packag\u0065s":[],"packages-dev":[]}');
        expect(DependencySnapshot::capture($directory))->toBe(['status' => 'unavailable', 'reason' => 'lockfile_malformed', 'entries' => []]);
        file_put_contents($directory.'/composer.json', '{"require":{"audit-fixture/dependency":null,"audit-fixture/dependenc\u0079":"^1"}}');
        expect(DependencySnapshot::capture($directory))->toBe(['status' => 'unavailable', 'reason' => 'manifest_malformed', 'entries' => []]);
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
});

it('treats a missing locked transitive dependency as partial even with the original Composer content hash', function () {
    $fixture = dirname(__DIR__).'/Fixtures/composer-dependency-snapshot';
    $manifest = json_decode((string) file_get_contents($fixture.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $lock = json_decode((string) file_get_contents($fixture.'/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
    $lock['packages'] = array_values(array_filter(
        $lock['packages'],
        static fn (array $package): bool => $package['name'] !== 'audit-fixture/runtime-helper',
    ));
    $directory = dependencySnapshotFixture($manifest, $lock);

    try {
        $capture = DependencySnapshot::capture($directory);
        expect($capture['status'])->toBe('partial')
            ->and($capture['reason'])->toBe('manifest_lock_mismatch')
            ->and(DependencySnapshot::compare(DependencySnapshot::capture($fixture), $capture)['removed'])->toBeEmpty();
    } finally {
        @unlink($directory.'/composer.json');
        @unlink($directory.'/composer.lock');
        @rmdir($directory);
    }
});
