<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Snapshots;

use FilesystemIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;

final class QueueJobsSnapshot
{
    private const int FILE_BYTES = 262_144;

    private const int TOTAL_BYTES = 4_194_304;

    /** @return array<string, mixed> */
    public static function capture(string $basePath, string $appPath): array
    {
        $separators = DIRECTORY_SEPARATOR === '\\' ? '/\\' : '/';
        $base = rtrim($basePath, $separators);
        $app = rtrim($appPath, $separators);
        $baseKey = self::pathKey($base);
        $appKey = self::pathKey($app);

        if (! str_starts_with($appKey, $baseKey.'/') || ! self::containedDirectory($base)) {
            return ['status' => 'unavailable', 'reason' => 'unsafe_root', 'entries' => []];
        }
        $directory = $base;
        foreach (explode('/', substr($appKey, strlen($baseKey) + 1)) as $component) {
            if (in_array($component, ['', '.', '..'], true)) {
                return ['status' => 'unavailable', 'reason' => 'unsafe_root', 'entries' => []];
            }
            $directory .= DIRECTORY_SEPARATOR.$component;

            if (! self::containedDirectory($directory)) {
                return ['status' => 'unavailable', 'reason' => 'unsafe_root', 'entries' => []];
            }
        }
        $root = $app.DIRECTORY_SEPARATOR.'Jobs';

        if (is_link($root) || (file_exists($root) && ! self::containedDirectory($root))) {
            return ['status' => 'unavailable', 'reason' => 'unsafe_root', 'entries' => []];
        }

        if (! is_dir($root)) {
            if (self::jobsDirectoryAbsent($app)) {
                return ['status' => 'observed', 'reason' => null, 'entries' => []];
            }

            return ['status' => 'unavailable', 'reason' => 'root_unavailable', 'entries' => []];
        }

        $pending = [[$root, 0]];
        $files = [];
        $entries = [];
        $duplicates = [];
        $declared = [];
        $seen = 0;
        $remaining = self::TOTAL_BYTES;
        $partial = false;

        try {
            while ($pending !== []) {
                [$directory, $depth] = array_pop($pending);

                if (! self::containedDirectory($directory)) {
                    $partial = true;

                    continue;
                }
                foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $item) {
                    if (++$seen > 1_024) {
                        return ['status' => 'partial', 'reason' => 'inspection_limit', 'entries' => []];
                    }

                    if (! $item instanceof SplFileInfo) {
                        return ['status' => 'unavailable', 'reason' => 'root_unavailable', 'entries' => []];
                    }
                    $path = $item->getPathname();

                    if ($item->isLink() || ! self::samePath($path)) {
                        $partial = true;
                    } elseif ($item->isDir()) {
                        if ($depth >= 12) {
                            $partial = true;
                        } else {
                            $pending[] = [$path, $depth + 1];
                        }
                    } elseif (strtolower($item->getExtension()) === 'php') {
                        if ($item->isFile()) {
                            $files[] = $path;
                        } else {
                            $partial = true;
                        }
                    }
                }
            }
        } catch (Throwable) {
            return ['status' => 'unavailable', 'reason' => 'root_unavailable', 'entries' => []];
        }

        usort($files, static fn (string $left, string $right): int => strcmp(self::pathKey($left), self::pathKey($right)));
        foreach ($files as $path) {
            if (! self::samePath($path) || is_link($path) || ! is_file($path)) {
                $partial = true;

                continue;
            }
            $limit = min(self::FILE_BYTES, $remaining);

            if ($limit === 0) {
                $partial = true;

                break;
            }
            $source = @file_get_contents($path, false, null, 0, $limit + 1);

            if ($source === false) {
                $partial = true;

                continue;
            }
            $remaining = max(0, $remaining - strlen($source));

            if (strlen($source) > $limit) {
                $partial = true;

                continue;
            }
            $declarations = QueueJobDeclarations::inspect($source);
            $partial = $partial || $declarations['partial'];
            foreach ($declarations['classes'] as $id) {
                if (isset($declared[$id])) {
                    $duplicates[$id] = true;
                    unset($entries[$id]);
                    $partial = true;
                }
                $declared[$id] = true;
            }
            foreach ($declarations['entries'] as $entry) {
                $id = strtolower($entry['class']);

                if (isset($duplicates[$id])) {
                    continue;
                }

                if (self::validEntry($entry)) {
                    $entries[$id] = $entry;
                } else {
                    $partial = true;
                }
            }
        }
        ksort($entries, SORT_STRING);

        return ['status' => $partial ? 'partial' : 'observed', 'reason' => $partial ? 'incomplete_source' : null, 'entries' => array_values($entries)];
    }

    private static function containedDirectory(string $path): bool
    {
        return is_dir($path) && ! is_link($path) && self::samePath($path);
    }

    private static function jobsDirectoryAbsent(string $app): bool
    {
        // A failed stat alone cannot distinguish a missing entry from inaccessible metadata.
        try {
            $parent = new FilesystemIterator($app, FilesystemIterator::SKIP_DOTS);
            $seen = 0;
            for ($parent->rewind(); $parent->valid(); $parent->next()) {
                $name = $parent->getFilename();

                if (++$seen > 1_024 || $name === 'Jobs' || (DIRECTORY_SEPARATOR === '\\' && strcasecmp($name, 'Jobs') === 0)) {
                    return false;
                }
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private static function pathKey(string $path): string
    {
        return DIRECTORY_SEPARATOR === '\\' ? str_replace('\\', '/', $path) : $path;
    }

    private static function samePath(string $path): bool
    {
        clearstatcache(true, $path);
        $resolved = realpath($path);

        return $resolved !== false && self::pathKey($resolved) === self::pathKey($path);
    }

    private static function validEntry(mixed $entry): bool
    {
        return is_array($entry) && count($entry) === 3
            && is_string($entry['class'] ?? null) && strlen($entry['class']) <= 256
            && preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/D', $entry['class']) === 1
            && self::allowedList($entry['interfaces'] ?? null, QueueJobDeclarations::INTERFACES)
            && array_intersect($entry['interfaces'], QueueJobDeclarations::QUEUE_INTERFACES) !== []
            && self::allowedList($entry['traits'] ?? null, QueueJobDeclarations::TRAITS);
    }

    /** @param list<string> $allowed */
    private static function allowedList(mixed $values, array $allowed): bool
    {
        if (! is_array($values) || ! array_is_list($values)) {
            return false;
        }
        $expected = array_values(array_filter($allowed, static fn (string $value): bool => in_array($value, $values, true)));
        sort($expected, SORT_STRING);

        return $values === $expected;
    }

    /** @param array<string, mixed> $snapshot */
    public static function validate(array $snapshot): void
    {
        $entries = $snapshot['entries'] ?? null;
        $reason = $snapshot['reason'] ?? null;
        $valid = match ($snapshot['status'] ?? null) {
            'observed' => $reason === null,
            'partial' => $reason === 'incomplete_source' || ($reason === 'inspection_limit' && $entries === []),
            'unavailable' => $entries === [] && in_array($reason, ['unsafe_root', 'root_unavailable'], true),
            default => false,
        };

        if (! $valid || ! is_array($entries) || ! array_is_list($entries)) {
            throw new RuntimeException('Invalid queue job snapshot evidence.');
        }
        $ids = [];
        foreach ($entries as $entry) {
            if (! self::validEntry($entry) || isset($ids[strtolower($entry['class'])])) {
                throw new RuntimeException('Invalid or duplicate queue job declaration.');
            }
            $ids[strtolower($entry['class'])] = true;
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @return array<string, mixed>
     */
    public static function compare(?array $before, ?array $after): array
    {
        $status = match (true) {
            $before === null || $after === null => 'omitted',
            $before['status'] !== 'observed' || $after['status'] !== 'observed' => 'incomplete',
            default => 'compared',
        };
        $result = ['status' => $status, 'added' => [], 'removed' => [], 'modified' => []];

        if ($status !== 'compared') {
            return $result;
        }

        $old = self::index($before['entries']);
        $new = self::index($after['entries']);
        $result['added'] = array_values(array_diff_key($new, $old));
        $result['removed'] = array_values(array_diff_key($old, $new));
        foreach (array_intersect_key($new, $old) as $id => $entry) {
            if ($entry['interfaces'] !== $old[$id]['interfaces'] || $entry['traits'] !== $old[$id]['traits']) {
                $result['modified'][] = ['before' => $old[$id], 'after' => $entry];
            }
        }

        return $result;
    }

    /**
     * @param  list<array{class: string, interfaces: list<string>, traits: list<string>}>  $entries
     * @return array<string, array{class: string, interfaces: list<string>, traits: list<string>}>
     */
    private static function index(array $entries): array
    {
        $indexed = [];
        foreach ($entries as $entry) {
            $indexed[strtolower($entry['class'])] = $entry;
        }
        ksort($indexed, SORT_STRING);

        return $indexed;
    }
}
