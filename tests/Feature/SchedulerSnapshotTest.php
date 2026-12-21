<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Context\Snapshots\SchedulerSnapshot;
use LaravelAuditor\Context\Snapshots\SnapshotBuilder;
use LaravelAuditor\Context\Snapshots\SnapshotComparator;

it('captures only allowlisted structural metadata through the snapshot command', function () {
    app()->afterResolving(Schedule::class, static function (Schedule $schedule): void {
        $schedule->exec('synthetic-command --token=private-value')
            ->description('private-description')
            ->cron('15 2 * * *')
            ->timezone('Asia/Kolkata')
            ->withoutOverlapping()
            ->when(static fn (): never => throw new RuntimeException('filter must not run'));
        $schedule->call(static fn (): never => throw new RuntimeException('task must not run'))
            ->name('private-callback-name')
            ->cron('15 2 * * *')
            ->timezone('Asia/Kolkata')
            ->withoutOverlapping();
    });

    expect(Artisan::call('auditor:snapshot', ['--scheduler' => true, '--resolve-scheduler' => true]))->toBe(0);
    $output = Artisan::output();
    $snapshot = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    $record = ['expression' => '15 2 * * *', 'timezone' => 'Asia/Kolkata', 'without_overlapping' => true];

    expect($snapshot['sections']['scheduler'])->toBe(['status' => 'observed', 'reason' => null, 'records' => [$record, $record]])
        ->and($output)->not->toContain('private-value', 'private-description', 'synthetic-command');
    expect(Artisan::call('auditor:snapshot', ['--scheduler' => true]))->toBe(0);
    expect(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['sections']['scheduler'])->toBe($snapshot['sections']['scheduler']);
    expect(Artisan::call('auditor:snapshot'))->toBe(0);
    expect(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['sections'])->not->toHaveKey('scheduler');
});

it('leaves a lazy schedule untouched and reports it unavailable', function () {
    $resolved = false;
    app()->singleton(Schedule::class, static function () use (&$resolved): Schedule {
        $resolved = true;

        return new Schedule;
    });
    expect(Artisan::call('auditor:snapshot', ['--scheduler' => true]))->toBe(0);
    $snapshot = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    expect($resolved)->toBeFalse()
        ->and($snapshot['sections']['scheduler'])->toBe(['status' => 'unavailable', 'reason' => 'registry_unavailable', 'records' => []]);
});

it('distinguishes an observed empty schedule from unsupported metadata', function () {
    $schedule = new Schedule;
    $capture = new SchedulerSnapshot;
    $container = new Container;
    $container->singleton(Schedule::class, static fn (): Schedule => $schedule);
    $container->afterResolving(Schedule::class, $capture->observe(...));
    expect($capture->capture($container))->toBe(['status' => 'observed', 'reason' => null, 'records' => []]);

    $schedule->exec('a-private-fixture')->cron('0 0 * JAN *');
    $schedule->exec('another-fixture')->cron('1 0 * * *');
    $partial = $capture->capture();
    expect($partial['status'])->toBe('partial')
        ->and($partial['reason'])->toBe('unsupported_metadata')
        ->and($partial['records'])->toHaveCount(1);
});

it('withholds incomplete schedule evidence and preserves unrelated route differences', function () {
    $before = app(SnapshotBuilder::class)->capture();
    $before['sections']['scheduler'] = ['status' => 'observed', 'reason' => null, 'records' => []];
    $after = $before;
    $after['sections']['scheduler'] = ['status' => 'partial', 'reason' => 'unsupported_metadata', 'records' => []];
    app('router')->get('/scheduler-unrelated-route', static fn (): string => 'safe');
    $routes = app(SnapshotBuilder::class)->capture()['sections'];
    $after['sections']['routes'] = $routes['routes'];
    $after['sections']['route_order'] = $routes['route_order'];
    $comparator = app(SnapshotComparator::class);
    $review = $comparator->compare($before, $after);
    expect($review['complete'])->toBeFalse()
        ->and($review['has_changes'])->toBeTrue()
        ->and($review['changes']['scheduler'])->toBe(['status' => 'incomplete', 'changed' => false, 'before' => [], 'after' => []]);

    unset($after['sections']['scheduler']);
    expect($comparator->compare($before, $after)['changes']['scheduler']['status'])->toBe('omitted');
    unset($before['sections']['scheduler']);
    expect($comparator->compare($before, $after)['changes'])->not->toHaveKey('scheduler');
});

it('compares metadata sequences without claiming task identity', function () {
    $record = ['expression' => '0 1 * * *', 'timezone' => null, 'without_overlapping' => false];
    $earlier = ['expression' => '0 0 * * *', 'timezone' => 'UTC', 'without_overlapping' => true];
    $before = ['status' => 'observed', 'reason' => null, 'records' => [$record, $record, $earlier]];
    $after = ['status' => 'observed', 'reason' => null, 'records' => [$earlier, $record]];
    expect(SchedulerSnapshot::compare($before, $before)['changed'])->toBeFalse()
        ->and(SchedulerSnapshot::compare($before, $after))->toBe([
            'status' => 'compared', 'changed' => true,
            'before' => $before['records'], 'after' => $after['records'],
        ]);
    $invalid = ['status' => 'unavailable', 'reason' => 'inspection_failed', 'records' => [$record]];
    expect(fn () => SchedulerSnapshot::validate($invalid))->toThrow(RuntimeException::class);
});

it('requires both flags before resolving a lazy scheduler and does not run tasks', function () {
    $registrations = 0;
    $taskCalls = 0;

    app()->singleton(Schedule::class, static function () use (&$registrations, &$taskCalls): Schedule {
        $registrations++;
        $schedule = new Schedule;
        $schedule->call(static function () use (&$taskCalls): void {
            $taskCalls++;
        })
            ->cron('15 2 * * *')
            ->timezone('UTC')
            ->when(static fn (): never => throw new RuntimeException('filter must not run'));

        return $schedule;
    });

    expect(Artisan::call('auditor:snapshot', ['--resolve-scheduler' => true]))->toBe(2)
        ->and($registrations)->toBe(0);

    for ($attempt = 0; $attempt < 2; $attempt++) {
        expect(Artisan::call('auditor:snapshot', ['--scheduler' => true, '--resolve-scheduler' => true]))->toBe(0);
        $snapshot = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        expect($snapshot['sections']['scheduler'])->toBe([
            'status' => 'observed', 'reason' => null,
            'records' => [['expression' => '15 2 * * *', 'timezone' => 'UTC', 'without_overlapping' => false]],
        ]);
    }

    expect($registrations)->toBe(1)->and($taskCalls)->toBe(0);
});

it('reports scheduler registration failure without exposing the exception message', function () {
    app()->singleton(Schedule::class, static fn (): never => throw new RuntimeException('private registration diagnostic'));
    expect(Artisan::call('auditor:snapshot', ['--scheduler' => true, '--resolve-scheduler' => true]))->toBe(0);
    $output = Artisan::output();
    $snapshot = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    expect($output)->not->toContain('private registration diagnostic')
        ->and($snapshot['sections']['scheduler'])->toBe(['status' => 'unavailable', 'reason' => 'registration_failed', 'records' => []]);
});

it('does not later trust a cached scheduler after its registration callback failed', function () {
    $registrations = 0;
    app()->afterResolving(Schedule::class, static function (Schedule $schedule) use (&$registrations): void {
        $registrations++;
        $schedule->call(static fn (): never => throw new RuntimeException('task must not run'))->cron('15 2 * * *');

        throw new RuntimeException('private callback error');
    });

    $flags = ['--scheduler' => true, '--resolve-scheduler' => true];
    foreach ([$flags, ['--scheduler' => true], $flags] as $options) {
        expect(Artisan::call('auditor:snapshot', $options))->toBe(0);
        $output = Artisan::output();
        $snapshot = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        expect($output)->not->toContain('private callback error')
            ->and($snapshot['sections']['scheduler'])->toBe(['status' => 'unavailable', 'reason' => 'registration_failed', 'records' => []]);
    }

    expect($registrations)->toBe(1);
});

it('does not trust a schedule after registration initiated outside Auditor failed', function () {
    $registrations = 0;
    $resolutions = 0;
    app()->beforeResolving(Schedule::class, static function () use (&$resolutions): void {
        $resolutions++;
    });
    app()->afterResolving(Schedule::class, static function (Schedule $schedule) use (&$registrations): void {
        $registrations++;
        $schedule->call(static fn (): never => throw new RuntimeException('task must not run'))->cron('15 2 * * *');

        throw new RuntimeException('outside registration failed');
    });

    expect(fn () => app(Schedule::class))->toThrow(RuntimeException::class, 'outside registration failed');
    foreach ([['--scheduler' => true], ['--scheduler' => true, '--resolve-scheduler' => true]] as $options) {
        expect(Artisan::call('auditor:snapshot', $options))->toBe(0);
        $snapshot = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        expect($snapshot['sections']['scheduler'])->toBe(['status' => 'unavailable', 'reason' => 'registry_unavailable', 'records' => []]);
    }

    expect($registrations)->toBe(1)->and($resolutions)->toBe(1);
});
