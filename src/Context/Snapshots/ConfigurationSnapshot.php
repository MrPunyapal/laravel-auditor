<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Snapshots;

use RuntimeException;

/** Captures only allowlisted, normalized configuration compatibility metadata. */
final class ConfigurationSnapshot
{
    private const array ENUMS = [
        'app.environment' => ['local', 'testing', 'staging', 'production'],
        'database.driver' => ['mysql', 'mariadb', 'pgsql', 'sqlite', 'sqlsrv'],
        'cache.driver' => ['array', 'database', 'dynamodb', 'failover', 'file', 'memcached', 'null', 'octane', 'redis'],
        'queue.driver' => ['background', 'beanstalkd', 'database', 'deferred', 'null', 'redis', 'sqs', 'sync'],
        'session.driver' => ['array', 'cookie', 'database', 'dynamodb', 'file', 'memcached', 'redis'],
    ];

    /** @return array{status: string, entries: list<array<string, mixed>>} */
    public static function capture(): array
    {
        $entries = [self::boolean('app.debug', 'app.debug')];
        $entries[] = self::enum('app.environment', config('app.env'));
        $entries[] = self::connectionDriver('database.driver', 'database.default', 'database.connections');
        $entries[] = self::namedDriver('cache.driver', 'cache.default', 'cache.stores');
        $entries[] = self::namedDriver('queue.driver', 'queue.default', 'queue.connections');
        $entries[] = self::enum('session.driver', config('session.driver'));

        $complete = count(array_filter($entries, static fn (array $entry): bool => $entry['status'] === 'observed')) === count($entries);

        return ['status' => $complete ? 'observed' : 'partial', 'entries' => $entries];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, array{status: 'observed', value: bool|string}|array{status: 'omitted'|'unavailable'|'unsupported'}>
     */
    public static function validate(array $section): array
    {
        if (count($section) !== 2 || ! in_array($section['status'] ?? null, ['observed', 'partial'], true) ||
            ! is_array($section['entries'] ?? null) || ! array_is_list($section['entries'])) {
            throw new RuntimeException('Snapshot contains invalid configuration metadata.');
        }
        $result = [];
        foreach ($section['entries'] as $entry) {
            if (! is_array($entry) || ! is_string($entry['key'] ?? null) || ! array_key_exists($entry['key'], self::ENUMS + ['app.debug' => []]) ||
                ! in_array($entry['status'] ?? null, ['observed', 'omitted', 'unavailable', 'unsupported'], true) || isset($result[$entry['key']])) {
                throw new RuntimeException('Snapshot contains invalid configuration evidence.');
            }
            $key = $entry['key'];

            if ($entry['status'] === 'observed') {
                $value = $entry['value'] ?? null;
                $valid = $key === 'app.debug' ? is_bool($value) : is_string($value) && in_array($value, self::ENUMS[$key], true);
                $fields = array_keys($entry);
                sort($fields, SORT_STRING);

                if (! $valid || $fields !== ['key', 'status', 'value']) {
                    throw new RuntimeException('Snapshot contains an invalid normalized configuration value.');
                }
                $result[$key] = ['status' => 'observed', 'value' => $value];
            } else {
                $fields = array_keys($entry);
                sort($fields, SORT_STRING);

                if (array_key_exists('value', $entry) || $fields !== ['key', 'status']) {
                    throw new RuntimeException('Non-observed configuration evidence cannot contain a value.');
                }
                $result[$key] = ['status' => $entry['status']];
            }
        }
        ksort($result, SORT_STRING);
        $expected = array_keys(self::ENUMS);
        $expected[] = 'app.debug';
        sort($expected, SORT_STRING);

        if (array_keys($result) !== $expected) {
            throw new RuntimeException('Snapshot configuration evidence is incomplete.');
        }
        $allObserved = count(array_filter($result, static fn (array $entry): bool => $entry['status'] === 'observed')) === count($result);

        if (($section['status'] === 'observed') !== $allObserved) {
            throw new RuntimeException('Snapshot configuration status does not match its evidence.');
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{status: string, changed: list<array{key: string, before: mixed, after: mixed}>, unchanged: list<string>, evidence: list<array{key: string, before_status: string, after_status: string}>}
     */
    public static function compare(array $before, array $after): array
    {
        $old = self::validate($before);
        $new = self::validate($after);
        $changed = $unchanged = $evidence = [];
        foreach ($old as $key => $previous) {
            $current = $new[$key];

            if ($previous['status'] === 'observed' && $current['status'] === 'observed') {
                if ($previous['value'] === $current['value']) {
                    $unchanged[] = $key;
                } else {
                    $changed[] = ['key' => $key, 'before' => $previous['value'], 'after' => $current['value']];
                }
            } else {
                $evidence[] = ['key' => $key, 'before_status' => $previous['status'], 'after_status' => $current['status']];
            }
        }

        return ['status' => 'compared', 'changed' => $changed, 'unchanged' => $unchanged, 'evidence' => $evidence];
    }

    /** @return array{key: string, status: string, value?: mixed} */
    private static function boolean(string $key, string $path): array
    {
        $value = config($path);

        return is_bool($value) ? ['key' => $key, 'status' => 'observed', 'value' => $value] : ['key' => $key, 'status' => $value === null ? 'unavailable' : 'unsupported'];
    }

    /** @return array{key: string, status: string, value?: mixed} */
    private static function enum(string $key, mixed $value): array
    {
        if ($value === null) {
            return ['key' => $key, 'status' => 'unavailable'];
        }

        if (! is_string($value)) {
            return ['key' => $key, 'status' => 'unsupported'];
        }

        if (! in_array($value, self::ENUMS[$key], true)) {
            return ['key' => $key, 'status' => 'omitted'];
        }

        return ['key' => $key, 'status' => 'observed', 'value' => $value];
    }

    /** @return array{key: string, status: string, value?: mixed} */
    private static function namedDriver(string $key, string $defaultPath, string $collectionPath): array
    {
        $name = config($defaultPath);

        if (! is_string($name) || $name === '') {
            return ['key' => $key, 'status' => $name === null ? 'unavailable' : 'unsupported'];
        }
        $collection = config($collectionPath);

        if (! is_array($collection) || ! is_array($collection[$name] ?? null)) {
            return ['key' => $key, 'status' => 'unavailable'];
        }

        return self::enum($key, $collection[$name]['driver'] ?? null);
    }

    /** @return array{key: string, status: string, value?: mixed} */
    private static function connectionDriver(string $key, string $defaultPath, string $collectionPath): array
    {
        return self::namedDriver($key, $defaultPath, $collectionPath);
    }
}
