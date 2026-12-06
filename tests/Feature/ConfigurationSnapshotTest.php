<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Context\Reviews\ChangeReviewBuilder;
use LaravelAuditor\Context\Reviews\ChangeReviewRenderer;
use LaravelAuditor\Context\Snapshots\SnapshotBuilder;
use LaravelAuditor\Context\Snapshots\SnapshotComparator;

/** @param array<string, mixed> $snapshot @return array<string, mixed> */
function completeConfigurationSnapshot(array $snapshot): array
{
    $values = [
        'app.debug' => false,
        'app.environment' => 'testing',
        'database.driver' => 'sqlite',
        'cache.driver' => 'array',
        'queue.driver' => 'sync',
        'session.driver' => 'file',
    ];

    foreach ($snapshot['sections']['configuration']['entries'] as &$entry) {
        $entry = ['key' => $entry['key'], 'status' => 'observed', 'value' => $values[$entry['key']]];
    }
    unset($entry);
    $snapshot['sections']['configuration']['status'] = 'observed';

    return $snapshot;
}

it('leaves existing snapshots unchanged unless configuration capture is explicitly selected', function () {
    $snapshot = app(SnapshotBuilder::class)->capture();
    $review = app(ChangeReviewBuilder::class)->review($snapshot, $snapshot);

    expect($snapshot['sections'])->not->toHaveKey('configuration');
    expect($review['coverage'])->not->toHaveKey('configuration');
});

it('captures deterministic normalized configuration without arbitrary names or values', function () {
    config([
        'app.name' => 'private-app-name',
        'app.env' => 'production',
        'app.debug' => false,
        'database.default' => 'private-connection-name',
        'database.connections.private-connection-name.driver' => 'mysql',
        'cache.default' => 'private-cache-name',
        'cache.stores.private-cache-name.driver' => 'redis',
        'queue.default' => 'private-queue-name',
        'queue.connections.private-queue-name.driver' => 'database',
        'session.driver' => 'file',
    ]);

    $builder = app(SnapshotBuilder::class);
    $first = $builder->capture(withConfiguration: true);
    $second = $builder->capture(withConfiguration: true);
    $json = json_encode($first, JSON_THROW_ON_ERROR);

    expect($first)->toEqual($second)
        ->and($first['sections']['configuration']['status'])->toBe('observed')
        ->and($json)->toContain('production', 'mysql', 'redis', 'database')
        ->and($json)->not->toContain('private-app-name', 'private-connection-name', 'private-cache-name', 'private-queue-name');
});

it('exposes configuration capture only through the explicit Artisan option', function () {
    expect(Artisan::call('auditor:snapshot'))->toBe(0)
        ->and(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['sections'])->not->toHaveKey('configuration');

    expect(Artisan::call('auditor:snapshot', ['--configuration' => true]))->toBe(0)
        ->and(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['sections'])->toHaveKey('configuration');
});

it('omits unapproved configuration values rather than persisting them', function () {
    config(['app.env' => 'https://secret.example.test/token']);

    $snapshot = app(SnapshotBuilder::class)->capture(withConfiguration: true);
    $environment = collect($snapshot['sections']['configuration']['entries'])->firstWhere('key', 'app.environment');

    expect($environment)->toBe(['key' => 'app.environment', 'status' => 'omitted'])
        ->and(json_encode($snapshot, JSON_THROW_ON_ERROR))->not->toContain('secret.example.test', 'token');
});

it('reports normalized changes and conservatively marks comparisons with old snapshots omitted', function () {
    $before = completeConfigurationSnapshot(app(SnapshotBuilder::class)->capture(withConfiguration: true));
    $after = $before;
    foreach ($after['sections']['configuration']['entries'] as &$entry) {
        if ($entry['key'] === 'app.debug') {
            $entry['value'] = true;
        }
    }
    unset($entry);
    $diff = app(SnapshotComparator::class)->compare($before, $after);

    expect($diff['has_changes'])->toBeTrue()
        ->and($diff['changes']['configuration']['status'])->toBe('complete')
        ->and($diff['changes']['configuration']['complete'])->toBeTrue()
        ->and($diff['changes']['configuration']['changed'])->toContain(['key' => 'app.debug', 'before' => false, 'after' => true]);

    $old = app(SnapshotBuilder::class)->capture();
    $legacyDiff = app(SnapshotComparator::class)->compare($old, $after);
    expect($legacyDiff['changes']['configuration']['status'])->toBe('omitted')
        ->and($legacyDiff['changes']['configuration']['complete'])->toBeFalse()
        ->and($legacyDiff['has_changes'])->toBeFalse();
    $legacyReview = app(ChangeReviewBuilder::class)->review($old, $after);
    expect(ChangeReviewRenderer::render($legacyReview, 'markdown'))
        ->toContain('Not compared: configuration evidence was omitted from one or both snapshots.');
});

it('reports unchanged categories and renders configuration changes in unified review', function () {
    $before = completeConfigurationSnapshot(app(SnapshotBuilder::class)->capture(withConfiguration: true));
    $same = $before;
    $comparison = app(SnapshotComparator::class)->compare($before, $same);
    expect($comparison['changes']['configuration']['changed'])->toBeEmpty()
        ->and($comparison['changes']['configuration']['unchanged'])->toContain('app.debug');

    $after = $before;
    foreach ($after['sections']['configuration']['entries'] as &$entry) {
        if ($entry['key'] === 'app.debug') {
            $entry['value'] = true;
        }
    }
    unset($entry);
    $review = app(ChangeReviewBuilder::class)->review($before, $after);
    $rendered = ChangeReviewRenderer::render($review, 'markdown');
    expect($review['coverage']['configuration'])->toBeTrue()
        ->and($rendered)->toContain('Configuration compatibility', 'Comparison coverage: complete.', 'app.debug', 'false', 'true');

    $beforeForOrder = $before;
    $afterForOrder = $after;
    $beforeForOrder['sections']['authorization']['gates'] = [];
    $afterForOrder['sections']['authorization']['gates'] = ['review.configuration-order'];
    $ordered = ChangeReviewRenderer::render(app(ChangeReviewBuilder::class)->review($beforeForOrder, $afterForOrder), 'markdown');
    expect(strpos($ordered, 'Route registration order changed:'))
        ->toBeLessThan(strpos($ordered, 'gates added: `review.configuration-order`'))
        ->and(strpos($ordered, 'gates added: `review.configuration-order`'))
        ->toBeLessThan(strpos($ordered, '## Configuration compatibility'));
});

it('distinguishes unavailable configuration evidence without copying the raw value', function () {
    config(['app.env' => null]);
    $before = app(SnapshotBuilder::class)->capture(withConfiguration: true);
    $beforeJson = json_encode($before, JSON_THROW_ON_ERROR);
    config(['app.env' => 'custom-private-environment']);
    $after = app(SnapshotBuilder::class)->capture(withConfiguration: true);
    $diff = app(SnapshotComparator::class)->compare($before, $after);
    $rendered = ChangeReviewRenderer::render(app(ChangeReviewBuilder::class)->review($before, $after), 'markdown');

    expect($beforeJson)->not->toContain('custom-private-environment')
        ->and($diff['changes']['configuration']['status'])->toBe('partial')
        ->and($diff['changes']['configuration']['complete'])->toBeFalse()
        ->and($rendered)->toContain('Comparison coverage: partial; some configuration categories lack comparable evidence.')
        ->and($diff['changes']['configuration']['evidence'])->toContain([
            'key' => 'app.environment',
            'before_status' => 'unavailable',
            'after_status' => 'omitted',
        ]);
});

it('publishes a strict configuration comparison schema with approved keys and normalized entry values', function () {
    $schema = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/resources/auditor/schema/change-review.schema.json'), true, flags: JSON_THROW_ON_ERROR);
    $definitions = $schema['$defs'];
    $configuration = $definitions['configurationComparison'];
    $normalizedValues = [
        'debugChange' => ['app.debug', 'boolean'],
        'environmentChange' => ['app.environment', ['local', 'testing', 'staging', 'production']],
        'cacheDriverChange' => ['cache.driver', ['array', 'database', 'dynamodb', 'failover', 'file', 'memcached', 'null', 'octane', 'redis']],
        'databaseDriverChange' => ['database.driver', ['mysql', 'mariadb', 'pgsql', 'sqlite', 'sqlsrv']],
        'queueDriverChange' => ['queue.driver', ['background', 'beanstalkd', 'database', 'deferred', 'null', 'redis', 'sqs', 'sync']],
        'sessionDriverChange' => ['session.driver', ['array', 'cookie', 'database', 'dynamodb', 'file', 'memcached', 'redis']],
    ];

    foreach ($normalizedValues as $definition => [$key, $values]) {
        $change = $definitions[$definition];
        expect($change['properties']['key']['const'])->toBe($key)
            ->and($change['additionalProperties'])->toBeFalse();

        if ($values === 'boolean') {
            expect($change['properties']['before']['type'])->toBe('boolean')
                ->and($change['properties']['after']['type'])->toBe('boolean');
        } else {
            expect($change['properties']['before']['enum'])->toBe($values)
                ->and($change['properties']['after']['enum'])->toBe($values);
        }
    }

    expect($configuration['required'])->toBe(['status', 'complete', 'changed', 'unchanged', 'evidence'])
        ->and($configuration['additionalProperties'])->toBeFalse()
        ->and($configuration['properties']['status']['enum'])->toBe(['complete', 'partial', 'omitted'])
        ->and($definitions['configurationKey']['enum'])->toBe([
            'app.debug', 'app.environment', 'cache.driver', 'database.driver', 'queue.driver', 'session.driver',
        ])
        ->and($definitions['configurationEvidence']['not']['properties']['before_status']['const'])->toBe('observed')
        ->and($definitions['configurationEvidenceStatus']['enum'])->toBe(['observed', 'omitted', 'unavailable', 'unsupported']);
});

it('marks values with an unsupported type without recording them', function () {
    config(['app.debug' => 'private-debug-setting']);
    $before = app(SnapshotBuilder::class)->capture(withConfiguration: true);
    config(['app.debug' => false]);
    $after = app(SnapshotBuilder::class)->capture(withConfiguration: true);
    $diff = app(SnapshotComparator::class)->compare($before, $after);

    expect(json_encode($before, JSON_THROW_ON_ERROR))->not->toContain('private-debug-setting')
        ->and($diff['changes']['configuration']['evidence'])->toContain([
            'key' => 'app.debug',
            'before_status' => 'unsupported',
            'after_status' => 'observed',
        ]);
});

it('rejects malformed configuration values and evidence shapes', function () {
    $snapshot = app(SnapshotBuilder::class)->capture(withConfiguration: true);
    $snapshot['sections']['configuration']['entries'][0]['value'] = 'https://secret.example/token';

    expect(fn () => app(SnapshotComparator::class)->compare($snapshot, $snapshot))
        ->toThrow(RuntimeException::class);
});
