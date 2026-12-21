<?php

declare(strict_types=1);

use Illuminate\Contracts\Events\Dispatcher as DispatcherContract;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Context\Snapshots\RegisteredEventsSnapshot;
use LaravelAuditor\Context\Snapshots\SnapshotBuilder;
use LaravelAuditor\Context\Snapshots\SnapshotComparator;

it('rejects entries in unavailable evidence while accepting partial entries', function () {
    $snapshot = ['status' => 'unavailable', 'reason' => 'collection_failed', 'entries' => ['OrderPlaced' => ['App\\Listener']]];
    expect(fn () => RegisteredEventsSnapshot::validate($snapshot))->toThrow(RuntimeException::class);
    $snapshot['status'] = 'partial';
    $snapshot['reason'] = 'unsupported_registration';
    RegisteredEventsSnapshot::validate($snapshot);
    expect($snapshot['entries'])->toHaveKey('OrderPlaced');
});

it('exposes registered event evidence through the snapshot command', function () {
    expect(Artisan::call('auditor:snapshot', ['--registered-events' => true]))->toBe(0);
    $snapshot = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    expect($snapshot['sections']['registered_events'])->toHaveKeys(['status', 'entries']);
});

it('reports unavailable and failed registry inspection without exposing errors', function () {
    $unavailable = RegisteredEventsSnapshot::capture(Mockery::mock(DispatcherContract::class));
    $dispatcher = new class extends Dispatcher
    {
        public function getRawListeners(): array
        {
            throw new RuntimeException('private path and credentials');
        }
    };
    $failed = RegisteredEventsSnapshot::capture($dispatcher);
    expect($unavailable['reason'])->toBe('registry_unavailable')
        ->and($failed['reason'])->toBe('collection_failed')
        ->and(json_encode($failed, JSON_THROW_ON_ERROR))->not->toContain('credentials');
});

it('captures raw identities without invoking listeners', function () {
    $dispatcher = new Dispatcher;
    expect(RegisteredEventsSnapshot::capture($dispatcher)['status'])->toBe('observed');
    $dispatcher->listen('OrderPlaced', 'App\\Listeners\\Notify@handle');
    $dispatcher->listen('OrderPlaced', ['App\\Listeners\\Notify', 'handle']);
    $observed = RegisteredEventsSnapshot::capture($dispatcher);
    expect($observed['entries']['OrderPlaced'])->toBe(['App\\Listeners\\Notify@handle', 'App\\Listeners\\Notify@handle'])
        ->and(RegisteredEventsSnapshot::capture($dispatcher))->toBe($observed);
    $dispatcher->listen('OrderPlaced', static fn (): never => throw new RuntimeException('private callback'));
    $partial = RegisteredEventsSnapshot::capture($dispatcher);
    expect($partial['status'])->toBe('partial')
        ->and(json_encode($partial, JSON_THROW_ON_ERROR))->not->toContain('private callback')
        ->and(RegisteredEventsSnapshot::compare($observed, $partial)['status'])->toBe('incomplete');
});

it('compares order and preserves legacy and default snapshots', function () {
    $dispatcher = new Dispatcher;
    $dispatcher->listen('OrderPlaced', 'App\\First');
    $dispatcher->listen('OrderPlaced', 'App\\Second');
    $before = RegisteredEventsSnapshot::capture($dispatcher);
    $after = $before;
    $after['entries']['OrderPlaced'] = array_reverse($before['entries']['OrderPlaced']);
    $after['entries']['OtherEvent'] = ['App\\Other'];
    $diff = RegisteredEventsSnapshot::compare($before, $after);
    expect($diff['modified'])->toHaveKey('OrderPlaced')->and($diff['added'])->toHaveKey('OtherEvent')
        ->and(RegisteredEventsSnapshot::compare(null, $after)['status'])->toBe('omitted');
    $snapshot = app(SnapshotBuilder::class)->capture();
    expect($snapshot['sections'])->not->toHaveKey('registered_events');
    $with = app(SnapshotBuilder::class)->capture(withRegisteredEvents: true);
    expect(app(SnapshotComparator::class)->compare($snapshot, $with)['changes']['registered_events']['status'])->toBe('omitted');
});
