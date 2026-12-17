<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Snapshots;

use JsonException;
use RuntimeException;

/**
 * @phpstan-type DependencyEntry array{name: string, version: string, scope: 'production'|'development'|'production_and_development', relationship: 'direct'|'transitive'}
 * @phpstan-type DependencyState array{version: string, scope: 'production'|'development'|'production_and_development', relationship: 'direct'|'transitive'}
 * @phpstan-type DependencyEvidence array{status: 'not_requested'|'observed'|'partial'|'unavailable', reason?: string}
 * Reads only allowlisted package identity fields from Composer project files.
 */
final class DependencySnapshot
{
    private const int MAX_FILE_BYTES = 16_777_216;

    private const array REASONS = [
        'development_dependencies_unavailable',
        'lockfile_inconsistent',
        'lockfile_malformed',
        'lockfile_missing',
        'lockfile_unreadable',
        'manifest_lock_mismatch',
        'manifest_malformed',
        'manifest_missing',
        'manifest_unreadable',
    ];

    /** @return array{status: 'observed'|'partial'|'unavailable', entries: list<DependencyEntry>}|array{status: 'partial'|'unavailable', reason: string, entries: list<DependencyEntry>} */
    public static function capture(string $projectPath): array
    {
        $manifest = self::readJson($projectPath.'/composer.json', 'manifest');

        if ($manifest['status'] !== 'read') {
            return self::unavailable($manifest['reason']);
        }

        $lock = self::readJson($projectPath.'/composer.lock', 'lockfile');

        if ($lock['status'] !== 'read') {
            return self::unavailable($lock['reason']);
        }

        $manifestData = $manifest['data'];
        $lockData = $lock['data'];

        if (! is_array($lockData['packages'] ?? null) || ! array_is_list($lockData['packages'])) {
            return self::unavailable('lockfile_malformed');
        }

        $productionRequirements = self::requirements($manifestData['require'] ?? []);
        $developmentRequirements = self::requirements($manifestData['require-dev'] ?? []);

        if ($productionRequirements === null || $developmentRequirements === null) {
            return self::unavailable('manifest_malformed');
        }

        $developmentPackages = $lockData['packages-dev'] ?? null;
        $developmentAvailable = is_array($developmentPackages) && array_is_list($developmentPackages);

        if (! $developmentAvailable && $developmentPackages !== null) {
            return self::unavailable('lockfile_malformed');
        }

        $records = [];
        $providers = [];

        foreach ([['production', $lockData['packages']], ['development', $developmentAvailable ? $developmentPackages : []]] as [$scope, $packages]) {
            foreach ($packages as $package) {
                if (! is_array($package) || ! self::validName($package['name'] ?? null) || ! self::validVersion($package['version'] ?? null)) {
                    return self::unavailable('lockfile_inconsistent');
                }

                $name = $package['name'];

                if (isset($package['name']) && strtolower($name) !== $name) {
                    return self::unavailable('lockfile_inconsistent');
                }

                if (isset($records[$name]['scopes'][$scope])) {
                    return self::unavailable('lockfile_inconsistent');
                }

                if (isset($records[$name]) && $records[$name]['version'] !== $package['version']) {
                    return self::unavailable('lockfile_inconsistent');
                }

                $records[$name] ??= ['version' => $package['version'], 'scopes' => [], 'direct' => false];
                $records[$name]['scopes'][$scope] = true;

                foreach (['provide', 'replace'] as $field) {
                    $links = $package[$field] ?? [];

                    if (! is_array($links) || array_is_list($links)) {
                        if ($links !== []) {
                            return self::unavailable('lockfile_inconsistent');
                        }

                        continue;
                    }

                    foreach ($links as $providedName => $constraint) {
                        if ((! self::validName($providedName) && ! self::platformRequirement($providedName)) || ! is_string($constraint)) {
                            return self::unavailable('lockfile_inconsistent');
                        }

                        $providers[$providedName][$name] = true;
                    }
                }
            }
        }

        $manifestMismatch = false;
        foreach ([['production', $productionRequirements], ['development', $developmentRequirements]] as [$scope, $requirements]) {
            foreach ($requirements as $requiredName) {
                if (isset($records[$requiredName])) {
                    $records[$requiredName]['direct'] = true;
                    $records[$requiredName]['scopes'][$scope] = true;

                    continue;
                }

                $matches = array_keys($providers[$requiredName] ?? []);

                if (count($matches) === 1 && isset($records[$matches[0]])) {
                    $records[$matches[0]]['direct'] = true;
                    $records[$matches[0]]['scopes'][$scope] = true;

                    continue;
                }

                if ($scope === 'development' && ! $developmentAvailable) {
                    continue;
                }

                $manifestMismatch = true;
            }
        }

        $entries = [];
        foreach ($records as $name => $record) {
            $scopes = array_keys($record['scopes']);
            sort($scopes, SORT_STRING);
            $scope = match ($scopes) {
                ['development'] => 'development',
                ['production'] => 'production',
                ['development', 'production'] => 'production_and_development',
                default => null,
            };

            if ($scope === null) {
                return self::unavailable('lockfile_inconsistent');
            }

            $entries[] = [
                'name' => $name,
                'version' => $record['version'],
                'scope' => $scope,
                'relationship' => $record['direct'] ? 'direct' : 'transitive',
            ];
        }

        usort($entries, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        if ($manifestMismatch) {
            return ['status' => 'partial', 'reason' => 'manifest_lock_mismatch', 'entries' => $entries];
        }

        if (! $developmentAvailable && $developmentRequirements !== []) {
            return ['status' => 'partial', 'reason' => 'development_dependencies_unavailable', 'entries' => $entries];
        }

        return ['status' => 'observed', 'entries' => $entries];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @return array{status: 'compared'|'incomplete'|'omitted', added: list<DependencyEntry>, removed: list<DependencyEntry>, modified: list<array{name: string, before: DependencyState, after: DependencyState}>, evidence: array{before: DependencyEvidence, after: DependencyEvidence}}
     */
    public static function compare(?array $before, ?array $after): array
    {
        if ($before === null) {
            $new = $after === null ? self::notRequested() : self::validate($after);

            return [
                'status' => 'omitted',
                'added' => [],
                'removed' => [],
                'modified' => [],
                'evidence' => [
                    'before' => self::evidence('not_requested', null),
                    'after' => self::evidence($new['status'], $new['reason'] ?? null),
                ],
            ];
        }

        $old = self::validate($before);

        if ($after === null) {
            return [
                'status' => 'omitted',
                'added' => [],
                'removed' => [],
                'modified' => [],
                'evidence' => [
                    'before' => self::evidence($old['status'], $old['reason'] ?? null),
                    'after' => self::evidence('not_requested', null),
                ],
            ];
        }

        $new = self::validate($after);
        $evidence = [
            'before' => self::evidence($old['status'], $old['reason'] ?? null),
            'after' => self::evidence($new['status'], $new['reason'] ?? null),
        ];

        if ($old['status'] !== 'observed' || $new['status'] !== 'observed') {
            return ['status' => 'incomplete', 'added' => [], 'removed' => [], 'modified' => [], 'evidence' => $evidence];
        }

        $oldEntries = [];
        foreach ($old['entries'] as $entry) {
            $oldEntries[$entry['name']] = $entry;
        }

        $newEntries = [];
        foreach ($new['entries'] as $entry) {
            $newEntries[$entry['name']] = $entry;
        }
        $added = [];
        $removed = [];
        $modified = [];

        foreach ($newEntries as $name => $entry) {
            if (! isset($oldEntries[$name])) {
                $added[] = $entry;

                continue;
            }

            $previous = self::state($oldEntries[$name]);
            $current = self::state($entry);

            if ($previous !== $current) {
                $modified[] = ['name' => $name, 'before' => $previous, 'after' => $current];
            }
        }

        foreach ($oldEntries as $name => $entry) {
            if (! isset($newEntries[$name])) {
                $removed[] = $entry;
            }
        }

        return ['status' => 'compared', 'added' => $added, 'removed' => $removed, 'modified' => $modified, 'evidence' => $evidence];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     *
     * @phpstan-return array{status: 'observed', entries: list<array{name: string, version: string, scope: 'production'|'development'|'production_and_development', relationship: 'direct'|'transitive'}>}|array{status: 'partial'|'unavailable', reason: string, entries: list<array{name: string, version: string, scope: 'production'|'development'|'production_and_development', relationship: 'direct'|'transitive'}>}
     */
    public static function validate(array $snapshot): array
    {
        $status = $snapshot['status'] ?? null;
        $reason = $snapshot['reason'] ?? null;
        $entries = $snapshot['entries'] ?? null;

        if (! in_array($status, ['observed', 'partial', 'unavailable'], true) || ! is_array($entries) || ! array_is_list($entries)) {
            throw new RuntimeException('Snapshot contains invalid Composer dependency evidence.');
        }

        if (($status === 'observed' && (count($snapshot) !== 2 || $reason !== null)) ||
            ($status !== 'observed' && (count($snapshot) !== 3 || ! is_string($reason) || ! in_array($reason, self::REASONS, true)))) {
            throw new RuntimeException('Snapshot contains invalid Composer dependency coverage.');
        }

        if ($status === 'unavailable' && $entries !== []) {
            throw new RuntimeException('Unavailable Composer dependency evidence cannot contain packages.');
        }

        $result = [];
        $previousName = null;
        foreach ($entries as $entry) {
            if (! is_array($entry) || count($entry) !== 4) {
                throw new RuntimeException('Snapshot contains invalid Composer dependency package metadata.');
            }

            $name = $entry['name'] ?? null;
            $version = $entry['version'] ?? null;
            $scope = $entry['scope'] ?? null;
            $relationship = $entry['relationship'] ?? null;

            if (! is_string($name) || ! self::validName($name) || ! is_string($version) || ! self::validVersion($version) ||
                ! in_array($scope, ['production', 'development', 'production_and_development'], true) ||
                ! in_array($relationship, ['direct', 'transitive'], true) ||
                ($previousName !== null && strcmp($previousName, $name) >= 0)) {
                throw new RuntimeException('Snapshot contains invalid Composer dependency package metadata.');
            }

            $result[] = ['name' => $name, 'version' => $version, 'scope' => $scope, 'relationship' => $relationship];
            $previousName = $name;
        }

        if ($status === 'observed') {
            return ['status' => 'observed', 'entries' => $result];
        }

        return ['status' => $status, 'reason' => $reason, 'entries' => $result];
    }

    /** @return array{status: 'read', data: array<string, mixed>}|array{status: 'error', reason: string} */
    private static function readJson(string $path, string $kind): array
    {
        $missing = $kind.'_missing';
        $unreadable = $kind.'_unreadable';
        $malformed = $kind.'_malformed';

        if (! is_file($path)) {
            return ['status' => 'error', 'reason' => $missing];
        }

        if (! is_readable($path)) {
            return ['status' => 'error', 'reason' => $unreadable];
        }

        $contents = @file_get_contents($path, false, null, 0, self::MAX_FILE_BYTES + 1);

        if (! is_string($contents) || strlen($contents) > self::MAX_FILE_BYTES) {
            return ['status' => 'error', 'reason' => $malformed];
        }

        if (! str_starts_with(ltrim($contents), '{')) {
            return ['status' => 'error', 'reason' => $malformed];
        }

        try {
            $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return ['status' => 'error', 'reason' => $malformed];
        }

        return is_array($data) ? ['status' => 'read', 'data' => $data] : ['status' => 'error', 'reason' => $malformed];
    }

    /** @return list<string>|null */
    private static function requirements(mixed $requirements): ?array
    {
        if (! is_array($requirements) || array_is_list($requirements) && $requirements !== []) {
            return null;
        }

        $names = [];
        foreach ($requirements as $name => $constraint) {
            if (! is_string($name) || ! is_string($constraint) || $constraint === '') {
                return null;
            }

            if (self::platformRequirement($name)) {
                continue;
            }

            if (! self::validName($name)) {
                return null;
            }

            $names[] = $name;
        }

        sort($names, SORT_STRING);

        return $names;
    }

    private static function platformRequirement(string $name): bool
    {
        return preg_match('/^(?:php(?:-[a-z0-9-]+)?|hhvm|ext-[a-z0-9_.-]+|lib-[a-z0-9_.-]+|composer-(?:plugin|runtime)-api)$/D', $name) === 1;
    }

    private static function validName(mixed $name): bool
    {
        return is_string($name) && preg_match('/^[a-z0-9_.-]+\/[a-z0-9_.-]+$/D', $name) === 1;
    }

    private static function validVersion(mixed $version): bool
    {
        return is_string($version) && preg_match('/^[A-Za-z0-9][A-Za-z0-9.+_~\/-]{0,127}$/D', $version) === 1;
    }

    /** @return array{status: 'unavailable', reason: string, entries: list<DependencyEntry>} */
    private static function unavailable(string $reason): array
    {
        return ['status' => 'unavailable', 'reason' => $reason, 'entries' => []];
    }

    /**
     * @param  'not_requested'|'observed'|'partial'|'unavailable'  $status
     *
     * @phpstan-return array{status: 'not_requested'|'observed'|'partial'|'unavailable', reason?: string}
     */
    private static function evidence(string $status, ?string $reason): array
    {
        if ($reason === null) {
            return ['status' => $status];
        }

        return ['status' => $status, 'reason' => $reason];
    }

    /**
     * @param  DependencyEntry  $entry
     *
     * @phpstan-return array{version: string, scope: 'production'|'development'|'production_and_development', relationship: 'direct'|'transitive'}
     */
    private static function state(array $entry): array
    {
        return ['version' => $entry['version'], 'scope' => $entry['scope'], 'relationship' => $entry['relationship']];
    }

    /** @return array{status: 'not_requested'} */
    private static function notRequested(): array
    {
        return ['status' => 'not_requested'];
    }
}
