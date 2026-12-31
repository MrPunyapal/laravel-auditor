<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Collectors;

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
use LaravelAuditor\Context\ContextCollector;
use LaravelAuditor\Context\FilterableCollector;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Collects the application's composer dependencies and versions.
 */
final class DependenciesCollector implements ContextCollector, FilterableCollector
{
    public function __construct(
        private readonly Filesystem $files,
    ) {}

    public function name(): string
    {
        return 'dependencies';
    }

    public function description(): string
    {
        return 'List installed composer packages with versions and dev status. Optional composer and npm audit results when enabled. Optional filter: package (substring).';
    }

    public function filters(): array
    {
        return [
            'package' => 'Case-insensitive substring match on the installed package name, e.g. "livewire". Only narrows the packages list; requires, requires_dev, and composer_audit stay complete.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function collect(): array
    {
        $composer = $this->composerFile();
        $requires = is_array($composer['require'] ?? null) ? $composer['require'] : [];
        $requiresDev = is_array($composer['require-dev'] ?? null) ? $composer['require-dev'] : [];

        $packages = [];

        foreach (array_unique(array_merge(array_keys($requires), array_keys($requiresDev), ['laravel/framework'])) as $package) {
            if (! is_string($package) || $package === '' || $package === 'php') {
                continue;
            }

            if (! InstalledVersions::isInstalled($package)) {
                continue;
            }

            $packages[$package] = [
                'version' => InstalledVersions::getPrettyVersion($package),
                'dev' => isset($requiresDev[$package]),
            ];
        }

        ksort($packages);

        return [
            'count' => count($packages),
            'packages' => $packages,
            'requires' => $requires,
            'requires_dev' => $requiresDev,
            'installed_count' => count(InstalledVersions::getInstalledPackages()),
            'composer_audit' => $this->composerAudit(),
            'npm_audit' => $this->npmAudit(),
        ];
    }

    public function collectFiltered(array $arguments): array
    {
        $payload = $this->collect();

        if (! isset($arguments['package'])) {
            return $payload;
        }

        $needle = mb_strtolower($arguments['package']);

        $packages = array_filter(
            (array) $payload['packages'],
            fn (array $meta, string $name): bool => str_contains(mb_strtolower($name), $needle),
            ARRAY_FILTER_USE_BOTH,
        );

        $payload['filtered'] = true;
        $payload['total_count'] = count($payload['packages']);
        $payload['count'] = count($packages);
        $payload['packages'] = $packages;

        return $payload;
    }

    /**
     * Best-effort `composer audit` output. Read-only and never mutates the
     * project; returns `available: false` when the binary, network, or a
     * working lock file is missing instead of throwing.
     *
     * @return array<string, mixed>
     */
    private function composerAudit(): array
    {
        if (! config('laravel-auditor.context.composer_audit', true)) {
            return ['available' => false, 'reason' => 'composer audit is disabled by configuration'];
        }

        if (! class_exists(Process::class)) {
            return ['available' => false, 'reason' => 'symfony/process is not installed'];
        }

        $lock = base_path('composer.lock');

        if (! $this->files->exists($lock)) {
            return ['available' => false, 'reason' => 'composer.lock is missing'];
        }

        $locked = (bool) config('laravel-auditor.context.composer_audit_locked', false);
        $noDev = (bool) config('laravel-auditor.context.composer_audit_no_dev', false);

        try {
            $process = new Process(self::composerAuditCommand($locked, $noDev), base_path());
            $process->setTimeout(60);
            $process->run();
        } catch (Throwable) {
            return ['available' => false, 'reason' => 'composer audit could not run'];
        }

        $output = json_decode($process->getOutput(), true);
        $parsed = is_array($output) ? ComposerAuditResultParser::parse($output, $process->getExitCode()) : null;

        if ($parsed === null) {
            return [
                'available' => false,
                'reason' => self::composerAuditFailureReason(
                    $process->getExitCode(),
                    $process->getOutput(),
                    $process->getErrorOutput(),
                ),
            ];
        }

        // Composer returns non-zero for security findings, not only failures.
        // A JSON payload with missing repositories is usable but incomplete.
        if (! $parsed['complete']) {
            $parsed['reason'] = 'Some Composer advisory repositories were unreachable';
        }

        return [...$parsed, 'mode' => $locked ? 'locked' : 'installed', 'scope' => $noDev ? 'production' : 'all'];
    }

    /**
     * Build the read-only Composer command for the requested audit target.
     *
     * @return list<string>
     */
    public static function composerAuditCommand(bool $locked = false, bool $noDev = false): array
    {
        return [
            'composer',
            'audit',
            ...($locked ? ['--locked'] : []),
            ...($noDev ? ['--no-dev'] : []),
            '--format=json',
            '--no-interaction',
            '--no-plugins',
        ];
    }

    /**
     * Run an optional read-only npm audit on npm's supported lockfiles.
     *
     * @return array<string, mixed>
     */
    private function npmAudit(): array
    {
        if (! config('laravel-auditor.context.npm_audit', false)) {
            return ['available' => false, 'reason' => 'npm audit is disabled by configuration'];
        }

        if (! class_exists(Process::class)) {
            return ['available' => false, 'reason' => 'symfony/process is not installed'];
        }

        if (! $this->files->exists(base_path('package.json'))) {
            return ['available' => false, 'reason' => 'package.json is missing'];
        }

        if (! $this->files->exists(base_path('package-lock.json')) && ! $this->files->exists(base_path('npm-shrinkwrap.json'))) {
            return ['available' => false, 'reason' => 'npm lockfile is missing'];
        }

        try {
            $process = new Process(['npm', 'audit', '--json', '--omit=dev', '--ignore-scripts'], base_path());
            $process->setTimeout(60);
            $process->run();
        } catch (Throwable) {
            return ['available' => false, 'reason' => 'npm audit could not run'];
        }

        $output = json_decode($process->getOutput(), true);
        $parsed = is_array($output) ? NpmAuditResultParser::parse($output, $process->getExitCode()) : null;

        if ($parsed === null) {
            return [
                'available' => false,
                'reason' => self::npmAuditFailureReason($process->getExitCode(), $process->getErrorOutput()),
            ];
        }

        return $parsed;
    }

    /**
     * Process diagnostics can include private manifest excerpts, URLs and local paths.
     * Only return fixed descriptions and the exit code to evidence consumers.
     */
    public static function composerAuditFailureReason(?int $exitCode, string $stdout, string $stderr): string
    {
        $exit = $exitCode ?? -1;

        if (trim($stderr) === '') {
            return trim($stdout) === ''
                ? "composer audit produced no parseable JSON output (exit {$exit})"
                : "composer audit produced an invalid report (exit {$exit})";
        }

        $reason = "composer audit failed (exit {$exit})";

        return match (true) {
            str_contains($stderr, 'curl error') => $reason.': download error',
            str_contains($stderr, 'does not contain valid JSON') => $reason.': invalid JSON input',
            default => $reason,
        };
    }

    public static function npmAuditFailureReason(?int $exitCode, string $stderr): string
    {
        $exit = $exitCode ?? -1;

        if (str_contains($stderr, 'code ENOLOCK')) {
            return "npm audit failed (exit {$exit}): lockfile unavailable";
        }

        return "npm audit produced no parseable vulnerability report (exit {$exit})";
    }

    /**
     * @return array<string, mixed>
     */
    private function composerFile(): array
    {
        $path = base_path('composer.json');

        if (! $this->files->exists($path)) {
            return [];
        }

        $data = json_decode((string) $this->files->get($path), true);

        return is_array($data) ? $data : [];
    }
}
