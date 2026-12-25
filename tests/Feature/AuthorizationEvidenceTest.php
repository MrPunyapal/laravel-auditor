<?php

declare(strict_types=1);

use Illuminate\Auth\Access\Gate as LaravelGate;
use Illuminate\Contracts\Auth\Access\Gate;
use LaravelAuditor\Context\Collectors\AuthorizationCollector;
use LaravelAuditor\Context\Snapshots\SnapshotBuilder;
use LaravelAuditor\Context\Snapshots\SnapshotComparator;
use LaravelAuditor\Support\ApplicationPaths;

it('records gate metadata without executing authorization callbacks', function () {
    $gate = app(Gate::class);
    $calls = 0;
    $gate->define('synthetic-edit', function (object $user) use (&$calls): bool {
        $calls++;

        return $user->allowed === true;
    });

    $snapshot = app(SnapshotBuilder::class)->capture();
    expect($snapshot['sections']['authorization']['gates'])->toContain('synthetic-edit')
        ->and($calls)->toBe(0);

    expect($gate->forUser((object) ['allowed' => true])->allows('synthetic-edit'))->toBeTrue()
        ->and($gate->forUser((object) ['allowed' => false])->allows('synthetic-edit'))->toBeFalse();
});

it('captures changes in delegated gate registries without evaluating abilities', function () {
    $registry = new LaravelGate(app(), static fn (): null => null);
    $gate = Mockery::mock(LaravelGate::class);
    $gate->shouldReceive('abilities')->andReturnUsing($registry->abilities(...));
    $gate->shouldReceive('policies')->andReturnUsing($registry->policies(...));
    app()->instance(Gate::class, $gate);

    $builder = app(SnapshotBuilder::class);
    $before = $builder->capture();
    $calls = 0;
    $registry->define('synthetic-edit', function () use (&$calls): bool {
        $calls++;

        return true;
    });
    $registry->policy('App\\Post', 'App\\PostPolicy');
    $after = $builder->capture();
    $changes = app(SnapshotComparator::class)->compare($before, $after)['changes']['authorization'];

    expect($after['sections']['authorization']['evidence']['gates']['status'])->toBe('complete')
        ->and($after['sections']['authorization']['evidence']['policies']['status'])->toBe('complete')
        ->and($changes['gates']['added'])->toBe(['synthetic-edit'])
        ->and($changes['policies']['added'])->toBe(['App\\Post' => 'App\\PostPolicy'])
        ->and($calls)->toBe(0);
});

it('keeps independent gate evidence when policy metadata is inaccessible', function () {
    $gate = Mockery::mock(Gate::class);
    $gate->shouldReceive('abilities')->andReturn(['synthetic-edit' => static fn (): bool => true]);
    $result = (new AuthorizationCollector(app('files'), app(ApplicationPaths::class), $gate))->collect();

    expect($result['gates'])->toBe(['synthetic-edit'])
        ->and($result['evidence']['gates']['status'])->toBe('complete')
        ->and($result['evidence']['policies'])->toBe(['status' => 'failed', 'reason' => 'collection_failed']);
});

it('reports failed gate inspection without exposing exception details', function () {
    $collector = new AuthorizationCollector(app('files'), app(ApplicationPaths::class), Mockery::mock(Gate::class));
    $result = $collector->collect();

    expect($result['evidence']['gates'])->toBe(['status' => 'failed', 'reason' => 'collection_failed'])
        ->and($result['evidence']['policies']['status'])->toBe('failed')
        ->and(json_encode($result, JSON_THROW_ON_ERROR))->not->toContain('ReflectionException');
});

it('distinguishes unavailable gate evidence from observed empty registries', function () {
    $collector = new AuthorizationCollector(app('files'), app(ApplicationPaths::class));
    $result = $collector->collect();

    expect($result['gates'])->toBe([])
        ->and($result['evidence']['gates'])->toBe(['status' => 'unavailable', 'reason' => 'gate_unavailable'])
        ->and($result['evidence']['policies']['status'])->toBe('unavailable')
        ->and($result['evidence']['policy_files']['status'])->toBe('complete');
});

it('withholds incomplete authorization differences while retaining other changes', function () {
    $before = app(SnapshotBuilder::class)->capture();
    $after = $before;
    $after['sections']['authorization']['evidence']['gates'] = ['status' => 'failed', 'reason' => 'collection_failed'];
    $after['sections']['authorization']['gates'] = ['invented'];
    $after['sections']['authorization']['policies']['App\\Model'] = 'App\\Policy';
    $result = app(SnapshotComparator::class)->compare($before, $after);

    expect($result['authorization_evidence']['gates']['status'])->toBe('incomplete')
        ->and($result['changes']['authorization']['gates']['added'])->toBe([])
        ->and($result['changes']['authorization']['policies']['added'])->toHaveKey('App\\Model');
});

it('reads legacy authorization snapshots without assuming completeness', function () {
    $before = app(SnapshotBuilder::class)->capture();
    unset($before['sections']['authorization']['evidence']);
    $after = $before;
    $after['sections']['authorization']['gates'] = ['new'];
    $result = app(SnapshotComparator::class)->compare($before, $after);

    expect($result['authorization_evidence']['gates'])->toBe(['status' => 'incomplete', 'before' => 'legacy', 'after' => 'legacy'])
        ->and($result['changes']['authorization']['gates']['added'])->toBe([]);
});
