<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Snapshots;

use Composer\Semver\Constraint\Constraint;
use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\Intervals;
use Composer\Semver\VersionParser;
use JsonException;
use RuntimeException;
use stdClass;
use UnexpectedValueException;

/**
 * @phpstan-type DependencyEntry array{name: string, version: string, scope: 'production'|'development'|'production_and_development', relationship: 'direct'|'transitive'}
 * @phpstan-type LockedPackage array{version: string, normalized: string, scopes: array<'production'|'development', true>, direct: bool}
 * @phpstan-type DependencyState array{version: string, scope: 'production'|'development'|'production_and_development', relationship: 'direct'|'transitive'}
 * @phpstan-type DependencyEvidence array{status: 'not_requested'|'observed'|'partial'|'unavailable', reason?: string}
 * Reads only allowlisted package identity fields from Composer project files.
 */
final class DependencySnapshot
{
    private const int MAX_FILE_BYTES = 16_777_216;

    private const array UNAVAILABLE_REASONS = [
        'lockfile_inconsistent',
        'lockfile_malformed',
        'lockfile_missing',
        'lockfile_unreadable',
        'manifest_malformed',
        'manifest_missing',
        'manifest_unreadable',
    ];

    private const array PARTIAL_REASONS = [
        'development_dependencies_unavailable',
        'lockfile_freshness_unavailable',
        'manifest_lock_mismatch',
    ];

    /** @return array{status: 'observed', entries: list<DependencyEntry>}|array{status: 'partial'|'unavailable', reason: string, entries: list<DependencyEntry>} */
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
        $productionPackages = $lockData->packages ?? null;
        $developmentPackages = $lockData->{'packages-dev'} ?? null;

        if (! is_array($productionPackages) || ($developmentPackages !== null && ! is_array($developmentPackages))) {
            return self::unavailable('lockfile_malformed');
        }

        $parser = new VersionParser;
        $production = self::links($manifestData, 'require', $parser);
        $development = self::links($manifestData, 'require-dev', $parser);
        $rootProvides = self::links($manifestData, 'provide', $parser, true);
        $rootReplaces = self::links($manifestData, 'replace', $parser, true);

        if ($production === null || $development === null || $rootProvides === null || $rootReplaces === null) {
            return self::unavailable('manifest_malformed');
        }

        $records = [];
        $providers = [];
        $lockedRequirements = [];
        foreach ([['production', $productionPackages], ['development', $developmentPackages ?? []]] as [$scope, $packages]) {
            foreach ($packages as $package) {
                if (! $package instanceof stdClass || ! self::validName($package->name ?? null) || ! self::validVersion($package->version ?? null)) {
                    return self::unavailable('lockfile_inconsistent');
                }

                $name = $package->name;
                $version = $package->version;
                $requires = self::links($package, 'require', $parser);
                $provides = self::links($package, 'provide', $parser, true);
                $replaces = self::links($package, 'replace', $parser, true);

                if ($requires === null || $provides === null || $replaces === null || isset($records[$name]['scopes'][$scope]) ||
                    (isset($records[$name]) && $records[$name]['version'] !== $version)) {
                    return self::unavailable('lockfile_inconsistent');
                }

                try {
                    $normalized = $parser->normalize($version);
                } catch (UnexpectedValueException) {
                    return self::unavailable('lockfile_inconsistent');
                }

                $records[$name] ??= ['version' => $version, 'normalized' => $normalized, 'scopes' => [], 'direct' => false];
                $records[$name]['scopes'][$scope] = true;
                $lockedRequirements[] = [$scope, $requires];
                foreach ([$provides, $replaces] as $links) {
                    foreach ($links as $target => $constraint) {
                        $providers[$target][$scope][$name][] = $constraint ?? new Constraint('==', $normalized);
                    }
                }
            }
        }

        $manifestMismatch = false;
        foreach ([['production', $production], ['development', $development]] as [$scope, $requirements]) {
            foreach ($requirements as $requiredName => $requiredConstraint) {
                if ($requiredConstraint === null || self::platformRequirement($requiredName)) {
                    continue;
                }

                // Composer's dev install also includes production packages. Root declarations
                // do not move a locked package between install scopes.
                $matches = self::matches($requiredName, $requiredConstraint, $scope, $records, $providers);

                // Root substitutions do not appear as locked packages. Do not claim direct
                // provider evidence when the root could satisfy the declaration instead.
                if (array_key_exists($requiredName, $rootProvides) || array_key_exists($requiredName, $rootReplaces)) {
                    $manifestMismatch = true;

                    continue;
                }

                $matchedName = count($matches) === 1 ? array_key_first($matches) : null;

                if ($matchedName !== null && isset($records[$matchedName])) {
                    $records[$matchedName]['direct'] = true;
                } elseif ($scope !== 'development' || $developmentPackages !== null || $matches !== []) {
                    $manifestMismatch = true;
                }
            }
        }

        // A manifest hash does not cover the lockfile payload. Check that existing
        // locked packages name no missing or incompatible non-platform dependency,
        // without attempting to re-resolve versions or verify installed files.
        foreach ($lockedRequirements as [$scope, $requirements]) {
            foreach ($requirements as $name => $constraint) {
                if ($constraint !== null && ! self::platformRequirement($name) &&
                    self::matches($name, $constraint, $scope, $records, $providers) === []) {
                    $manifestMismatch = true;
                }
            }
        }

        $entries = [];
        foreach ($records as $name => $record) {
            $scope = isset($record['scopes']['production'])
                ? (isset($record['scopes']['development']) ? 'production_and_development' : 'production')
                : 'development';

            $entries[] = [
                'name' => $name,
                'version' => $record['version'],
                'scope' => $scope,
                'relationship' => $record['direct'] ? 'direct' : 'transitive',
            ];
        }

        usort($entries, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));
        $contentHash = $lockData->{'content-hash'} ?? null;

        if (! is_string($contentHash) || preg_match('/^[a-f0-9]{32}$/D', $contentHash) !== 1) {
            return ['status' => 'partial', 'reason' => 'lockfile_freshness_unavailable', 'entries' => $entries];
        }

        try {
            $expectedHash = self::contentHash($manifest['raw']);
        } catch (JsonException) {
            return ['status' => 'partial', 'reason' => 'lockfile_freshness_unavailable', 'entries' => $entries];
        }

        if ($manifestMismatch || $contentHash !== $expectedHash) {
            return ['status' => 'partial', 'reason' => 'manifest_lock_mismatch', 'entries' => $entries];
        }

        if ($developmentPackages === null) {
            return ['status' => 'partial', 'reason' => 'development_dependencies_unavailable', 'entries' => $entries];
        }

        return ['status' => 'observed', 'entries' => $entries];
    }

    /**
     * @param  'production'|'development'  $scope
     * @param  array<string, LockedPackage>  $records
     * @param  array<string, array<'production'|'development', array<string, list<ConstraintInterface>>>>  $providers
     * @return array<string, true>
     */
    private static function matches(string $name, ConstraintInterface $required, string $scope, array $records, array $providers): array
    {
        $matches = [];
        foreach ($scope === 'production' ? ['production'] : ['production', 'development'] as $eligible) {
            if (isset($records[$name]['scopes'][$eligible]) &&
                $required->matches(new Constraint('==', $records[$name]['normalized']))) {
                $matches[$name] = true;
            }

            foreach ($providers[$name][$eligible] ?? [] as $provider => $constraints) {
                foreach ($constraints as $constraint) {
                    if (Intervals::haveIntersections($required, $constraint)) {
                        $matches[$provider] = true;
                    }
                }
            }
        }

        return $matches;
    }

    private static function contentHash(string $json): string
    {
        // Match Composer 2.11's Locker::getContentHash byte-for-byte. This is a
        // freshness marker, not integrity or provenance evidence.
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($data)) {
            throw new RuntimeException('Expected an object in composer.json.');
        }

        $relevant = array_intersect_key($data, array_flip([
            'name', 'version', 'require', 'require-dev', 'conflict', 'replace', 'provide',
            'minimum-stability', 'prefer-stable', 'repositories', 'extra',
        ]));
        $config = $data['config'] ?? null;

        if (is_array($config)) {
            foreach (['platform', 'policy'] as $key) {
                if (isset($config[$key])) {
                    $relevant['config'][$key] = $config[$key];
                }
            }
        }
        ksort($relevant);

        return hash('md5', json_encode($relevant, JSON_THROW_ON_ERROR));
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
            ($status !== 'observed' && (count($snapshot) !== 3 || ! is_string($reason) || ! in_array($reason, $status === 'partial' ? self::PARTIAL_REASONS : self::UNAVAILABLE_REASONS, true)))) {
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

    /** @return array{status: 'read', data: stdClass, raw: string}|array{status: 'error', reason: string} */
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
            $data = json_decode($contents, flags: JSON_THROW_ON_ERROR);

            if (! $data instanceof stdClass || ! self::hasUniqueKeys($contents)) {
                return ['status' => 'error', 'reason' => $malformed];
            }
        } catch (JsonException) {
            return ['status' => 'error', 'reason' => $malformed];
        }

        return ['status' => 'read', 'data' => $data, 'raw' => $contents];
    }

    /** @return array<string, ConstraintInterface|null>|null */
    private static function links(stdClass $object, string $field, VersionParser $parser, bool $allowSelf = false): ?array
    {
        if (! property_exists($object, $field)) {
            return [];
        }

        $links = $object->{$field};

        if (! $links instanceof stdClass && $links !== []) {
            return null;
        }

        $result = [];
        foreach ((array) $links as $name => $constraint) {
            if (! is_string($name) || (! self::validName($name) && ! self::platformRequirement($name)) ||
                ! is_string($constraint) || trim($constraint) === '' || strlen($constraint) > 512) {
                return null;
            }

            if ($allowSelf && $constraint === 'self.version') {
                $result[$name] = null;

                continue;
            }

            try {
                $result[$name] = $parser->parseConstraints($constraint);
            } catch (UnexpectedValueException) {
                return null;
            }
        }

        return $result;
    }

    /** The JSON has already passed json_decode; scan its keys without retaining values. */
    private static function hasUniqueKeys(string $json): bool
    {
        $offset = 0;
        $seen = [];
        while ($offset < strlen($json)) {
            $offset += strcspn($json, '"{[}]', $offset);
            $token = $json[$offset] ?? null;

            if ($token === '{' || $token === '[') {
                $seen[] = [];
            } elseif ($token === '}' || $token === ']') {
                array_pop($seen);
            } elseif ($token === '"') {
                $start = $offset;
                do {
                    $offset++;
                    $offset += strcspn($json, '"\\', $offset);

                    if ($json[$offset] === '"') {
                        break;
                    }
                    $offset++;
                } while (true);

                $next = $offset + 1 + strspn($json, " \t\r\n", $offset + 1);

                if (($json[$next] ?? null) === ':') {
                    $key = json_decode(substr($json, $start, $offset - $start + 1), flags: JSON_THROW_ON_ERROR);
                    $top = count($seen) - 1;

                    if (! is_string($key) || isset($seen[$top][$key])) {
                        return false;
                    }
                    $seen[$top][$key] = true;
                }
            }
            $offset++;
        }

        return true;
    }

    private static function platformRequirement(string $name): bool
    {
        return preg_match('/^(?:php(?:-64bit|-ipv6|-zts|-debug)?|hhvm|(?:ext|lib)-[a-z0-9](?:[_.-]?[a-z0-9]+)*|composer(?:-(?:plugin|runtime)-api)?)$/iD', $name) === 1;
    }

    /** @phpstan-assert-if-true =string $name */
    private static function validName(mixed $name): bool
    {
        return is_string($name) && preg_match('/^[a-z0-9_.-]+\/[a-z0-9_.-]+$/D', $name) === 1;
    }

    /** @phpstan-assert-if-true =string $version */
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
