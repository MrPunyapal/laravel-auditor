<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Context\Snapshots\QueueJobDeclarations;
use LaravelAuditor\Context\Snapshots\QueueJobsSnapshot;
use LaravelAuditor\Context\Snapshots\SnapshotComparator;

it('resolves direct Laravel queue declarations without loading source', function () {
    $source = <<<'PHP'
        <?php
        declare(strict_types=1);
        namespace Synthetic\Jobs;

        use Illuminate\Contracts\Queue as Queue;
        use Illuminate\Foundation\Queue\Queueable as JobTrait;
        use function strlen;
        use const PHP_VERSION;

        final class Send implements Queue\ShouldQueueAfterCommit, \Illuminate\Contracts\Queue\ShouldBeUnique
        {
            use JobTrait;

            public function handle(): void
            {
                $name = self::class;
                $anonymous = new class {};
                $callback = function () use ($name): void {};
            }
        }
        abstract class AbstractJob implements Queue\ShouldQueue {}
        class TraitOnly { use JobTrait; }
        class Lookalike implements ShouldQueue {}
        class Inherited extends Send {}
        PHP;

    expect(QueueJobDeclarations::inspect($source))->toBe([
        'partial' => true,
        'classes' => ['synthetic\jobs\send', 'synthetic\jobs\abstractjob', 'synthetic\jobs\traitonly', 'synthetic\jobs\lookalike', 'synthetic\jobs\inherited'],
        'entries' => [[
            'class' => 'Synthetic\Jobs\Send',
            'interfaces' => ['illuminate\contracts\queue\shouldbeunique', 'illuminate\contracts\queue\shouldqueueaftercommit'],
            'traits' => ['illuminate\foundation\queue\queueable'],
        ]],
    ]);
});

it('withholds unsupported PHP source forms', function (string $source) {
    expect(QueueJobDeclarations::inspect('<?php '.$source))->toBe(['partial' => true, 'classes' => [], 'entries' => []]);
})->with([
    'grouped class imports' => 'use Illuminate\Contracts\Queue\{ShouldQueue}; class Job implements ShouldQueue {}',
    'bracketed namespace' => 'namespace Jobs { class Job implements \Illuminate\Contracts\Queue\ShouldQueue {} }',
    'multiple namespace sections' => 'namespace A; class Job implements \Illuminate\Contracts\Queue\ShouldQueue {} namespace B; class Other {}',
    'conditional class' => 'if (true): class Job implements \Illuminate\Contracts\Queue\ShouldQueue {} endif;',
    'invalid syntax' => 'class Job {',
]);

it('applies class and trait imports at their declaration position', function () {
    $source = <<<'PHP'
        <?php
        namespace Synthetic\Jobs;
        class Before implements Queued {}
        class BeforeTrait implements \Illuminate\Contracts\Queue\ShouldQueue { use Behavior; }
        use Illuminate\Contracts\Queue\ShouldQueue as Queued;
        use Illuminate\Bus\Queueable as Behavior;
        class After implements Queued { use Behavior; }
        PHP;

    $result = QueueJobDeclarations::inspect($source);
    expect($result['partial'])->toBeTrue()
        ->and(array_column($result['entries'], 'class'))->toBe(['Synthetic\Jobs\BeforeTrait', 'Synthetic\Jobs\After'])
        ->and(array_column($result['entries'], 'traits'))->toBe([[], ['illuminate\bus\queueable']]);
});

it('captures the synthetic application Jobs tree through Artisan and never executes it', function () {
    $base = realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR.'auditor-jobs-'.uniqid();
    $appPath = $base.'/app';
    $root = $appPath.'/Jobs';
    $originalAppPath = app_path();
    $originalBase = base_path();
    mkdir($appPath, 0777, true);

    try {
        app()->setBasePath($base);
        app()->useAppPath($appPath);
        $capture = static function (bool $enabled): array {
            expect(Artisan::call('auditor:snapshot', $enabled ? ['--queue-jobs' => true] : []))->toBe(0);

            return json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        };
        $legacy = $capture(false);
        expect($legacy['sections'])->not->toHaveKey('queue_jobs');
        $empty = $capture(true);
        expect($empty['sections']['queue_jobs']['status'])->toBe('observed')
            ->and($empty['sections']['queue_jobs']['entries'])->toBe([]);

        file_put_contents($root, 'ordinary file');
        expect($capture(true)['sections']['queue_jobs']['status'])->toBe('unavailable');
        unlink($root);
        mkdir($root);
        expect($capture(true)['sections']['queue_jobs'])->toBe($empty['sections']['queue_jobs']);

        file_put_contents($root.'/B.php', '<?php namespace Fixture; class Second implements \Illuminate\Contracts\Queue\ShouldQueue {}');
        file_put_contents($root.'/A.php', '<?php namespace Fixture; class First implements \Illuminate\Contracts\Queue\ShouldQueue {}');
        $observed = $capture(true);
        expect($capture(true))->toBe($observed)
            ->and(array_column($observed['sections']['queue_jobs']['entries'], 'class'))->toBe(['Fixture\First', 'Fixture\Second'])
            ->and(class_exists('Fixture\First', false))->toBeFalse();
        $comparator = app(SnapshotComparator::class);
        expect($comparator->compare($legacy, $observed)['changes']['queue_jobs']['status'])->toBe('omitted')
            ->and($comparator->compare($empty, $observed)['changes']['queue_jobs']['added'])->toHaveCount(2);
        $changed = $observed;
        $changed['sections']['queue_jobs']['entries'] = [[
            'class' => 'fixture\FIRST',
            'interfaces' => ['illuminate\contracts\queue\shouldqueueaftercommit'],
            'traits' => [],
        ]];
        $changes = $comparator->compare($observed, $changed)['changes']['queue_jobs'];
        expect(array_column($changes['removed'], 'class'))->toBe(['Fixture\Second'])
            ->and($changes['modified'])->toHaveCount(1)
            ->and($changes['added'])->toBe([]);

        file_put_contents($root.'/B.php', '<?php file_put_contents(__DIR__."/executed", "sentinel");');
        $partial = $capture(true);
        expect(is_file($root.'/executed'))->toBeFalse()
            ->and($partial['sections']['queue_jobs']['status'])->toBe('partial')
            ->and($partial['sections']['queue_jobs']['entries'])->toHaveCount(1);

        $partial['sections']['routes'][0]['name'] = 'unrelated-change';
        $diff = $comparator->compare($observed, $partial);
        expect($diff['complete'])->toBeFalse()
            ->and($diff['changes']['queue_jobs'])->toBe(['status' => 'incomplete', 'added' => [], 'removed' => [], 'modified' => []])
            ->and($diff['changes']['routes']['modified'])->toHaveCount(1);

        file_put_contents($root.'/B.php', '<?php namespace Fixture; class FIRST {}');
        expect($capture(true)['sections']['queue_jobs']['entries'])->toBe([]);
        file_put_contents($root.'/B.php', str_repeat(' ', 262_145));
        expect($capture(true)['sections']['queue_jobs']['status'])->toBe('partial')
            ->and(QueueJobsSnapshot::capture($base, $appPath.'/..')['status'])->toBe('unavailable')
            ->and(QueueJobsSnapshot::capture($base, dirname($base))['status'])->toBe('unavailable');

        file_put_contents($base.'/external.php', '<?php namespace Outside; class Job implements \Illuminate\Contracts\Queue\ShouldQueue {}');

        if (@symlink($base.'/external.php', $root.'/Link.php')) {
            expect(array_column($capture(true)['sections']['queue_jobs']['entries'], 'class'))->toBe(['Fixture\First']);
        }

        if (DIRECTORY_SEPARATOR === '/') {
            file_put_contents($root.'/Native\\Name.php', '<?php namespace Fixture; class NativeName implements \Illuminate\Contracts\Queue\ShouldQueue {}');
            expect(array_column($capture(true)['sections']['queue_jobs']['entries'], 'class'))->toBe(['Fixture\First', 'Fixture\NativeName']);
        }

        foreach (['A.php', 'B.php', 'Link.php', 'Native\\Name.php'] as $file) {
            if (is_file($root.'/'.$file)) {
                unlink($root.'/'.$file);
            }
        }
        rmdir($root);
        $last = $comparator->compare($observed, $capture(true))['changes']['queue_jobs'];
        expect($last['status'])->toBe('compared')
            ->and(array_column($last['removed'], 'class'))->toBe(['Fixture\First', 'Fixture\Second']);
    } finally {
        app()->setBasePath($originalBase);
        app()->useAppPath($originalAppPath);
        foreach (['A.php', 'B.php', 'Link.php', 'Native\\Name.php', 'executed'] as $file) {
            if (is_file($root.'/'.$file)) {
                unlink($root.'/'.$file);
            }
        }

        if (is_dir($root)) {
            rmdir($root);
        } elseif (is_file($root)) {
            unlink($root);
        }
        rmdir($appPath);

        if (is_file($base.'/external.php')) {
            unlink($base.'/external.php');
        }
        rmdir($base);
    }
});
