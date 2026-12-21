<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Snapshots;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Events\Dispatcher as LaravelDispatcher;
use RuntimeException;
use Throwable;

final class RegisteredEventsSnapshot
{
    /** @return array<string, mixed> */
    public static function capture(Dispatcher $dispatcher): array
    {
        if (! $dispatcher instanceof LaravelDispatcher) {
            return ['status' => 'unavailable', 'reason' => 'registry_unavailable', 'entries' => []];
        }

        try {
            $raw = $dispatcher->getRawListeners();
            $entries = [];
            $partial = false;
            foreach ($raw as $event => $listeners) {
                if (preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\.*-]{0,255}$/D', (string) $event) !== 1 || ! is_array($listeners) || ! array_is_list($listeners)) {
                    $partial = true;

                    continue;
                }

                $identities = [];
                foreach ($listeners as $listener) {
                    $identity = self::identity($listener);

                    if ($identity === null) {
                        $partial = true;
                    } else {
                        $identities[] = $identity;
                    }
                }
                $entries[$event] = $identities;
            }
            ksort($entries, SORT_STRING);

            return ['status' => $partial ? 'partial' : 'observed', 'reason' => $partial ? 'unsupported_registration' : null, 'entries' => $entries];
        } catch (Throwable) {
            return ['status' => 'unavailable', 'reason' => 'collection_failed', 'entries' => []];
        }
    }

    private static function identity(mixed $listener): ?string
    {
        if (is_array($listener) && array_is_list($listener) && count($listener) === 2 && is_string($listener[0]) && is_string($listener[1])) {
            $listener = $listener[0].'@'.$listener[1];
        }

        return is_string($listener) && preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*(?:@[A-Za-z_][A-Za-z0-9_]*)?$/D', $listener) === 1 && strlen($listener) <= 256
            ? $listener : null;
    }

    /** @param array<string, mixed> $snapshot */
    public static function validate(array $snapshot): void
    {
        if (! in_array($snapshot['status'] ?? null, ['observed', 'partial', 'unavailable'], true) || ! is_array($snapshot['entries'] ?? null)) {
            throw new RuntimeException('Invalid registered event evidence.');
        }
        $reason = $snapshot['reason'] ?? null;

        if ($snapshot['status'] === 'unavailable' && $snapshot['entries'] !== []) {
            throw new RuntimeException('Unavailable registered event evidence cannot contain entries.');
        }

        if (($snapshot['status'] === 'observed' && $reason !== null) ||
            ($snapshot['status'] === 'partial' && $reason !== 'unsupported_registration') ||
            ($snapshot['status'] === 'unavailable' && ! in_array($reason, ['registry_unavailable', 'collection_failed'], true))) {
            throw new RuntimeException('Invalid registered event evidence reason.');
        }
        foreach ($snapshot['entries'] as $event => $listeners) {
            if (! is_string($event) || preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\.*-]{0,255}$/D', $event) !== 1 || ! is_array($listeners) || ! array_is_list($listeners)) {
                throw new RuntimeException('Invalid registered event entry.');
            }
            foreach ($listeners as $listener) {
                if (self::identity($listener) !== $listener || $listener === null) {
                    throw new RuntimeException('Invalid registered listener identity.');
                }
            }
        }
    }

    /** @param array<string, mixed>|null $before
     * @param  array<string, mixed>|null  $after
     * @return array<string, mixed>
     */
    public static function compare(?array $before, ?array $after): array
    {
        foreach ([$before, $after] as $snapshot) {
            if ($snapshot !== null) {
                self::validate($snapshot);
            }
        }
        $result = ['status' => 'omitted', 'added' => [], 'removed' => [], 'modified' => []];

        if ($before === null || $after === null) {
            return $result;
        }

        if ($before['status'] !== 'observed' || $after['status'] !== 'observed') {
            $result['status'] = 'incomplete';

            return $result;
        }
        $old = $before['entries'];
        $new = $after['entries'];
        $result['status'] = 'compared';
        $result['added'] = array_diff_key($new, $old);
        $result['removed'] = array_diff_key($old, $new);
        foreach (array_intersect_key($new, $old) as $event => $listeners) {
            if ($listeners !== $old[$event]) {
                $result['modified'][$event] = ['before' => $old[$event], 'after' => $listeners];
            }
        }
        foreach (['added', 'removed', 'modified'] as $key) {
            ksort($result[$key], SORT_STRING);
        }

        return $result;
    }
}
