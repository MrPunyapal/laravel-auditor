<?php

declare(strict_types=1);

namespace LaravelAuditor\Console\Commands;

use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use LaravelAuditor\Audit\Domains\DomainRegistry;
use LaravelAuditor\Audit\Rules\RuleRegistry;
use LaravelAuditor\Context\ContextRegistry;
use LaravelAuditor\Support\BoostDetector;
use LaravelAuditor\Support\PackageVersion;
use LaravelAuditor\Support\ResourcesTarget;
use stdClass;
use Throwable;

/**
 * Reports the installation and runtime status of Laravel Auditor.
 */
class AuditorStatusCommand extends Command
{
    private const int MAX_BOOST_BYTES = 65536;

    /**
     * The command signature.
     */
    protected $signature = 'auditor:status';

    /**
     * The command description.
     */
    protected $description = 'Show the status of Laravel Auditor in this application.';

    public function __construct(
        private readonly BoostDetector $boost,
        private readonly RuleRegistry $rules,
        private readonly DomainRegistry $domains,
        private readonly ContextRegistry $context,
        private readonly Filesystem $files,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->components->info('Laravel Auditor status');

        $this->components->twoColumnDetail('Installed', 'yes');
        $this->components->twoColumnDetail('Version', PackageVersion::current());
        $this->components->twoColumnDetail('Laravel', $this->laravelVersion() ?? 'unknown');
        $this->components->twoColumnDetail('PHP', PHP_VERSION);

        $this->newLine();
        $this->components->info('Integration');

        if ($this->boost->isInstalled()) {
            $this->components->twoColumnDetail('Laravel Boost', $this->boost->version() ?? 'installed');
            $this->components->twoColumnDetail('Integration method', 'Third-party guidelines/skills via Boost');

            $selection = $this->boostSelection();
            $this->components->twoColumnDetail('Auditor in boost.json', $selection);

            if ($selection === 'selected') {
                $this->line('Package selection only. Skill publication and agent configuration are unverified.');
            } else {
                $this->warn('Auditor selection is unconfirmed. Check boost.json before running Boost.');
                $this->line('Select '.PackageVersion::PACKAGE.' interactively in boost:install or, where supported, boost:update.');
            }
        } else {
            $this->components->twoColumnDetail('Laravel Boost', 'not installed');
            $this->components->twoColumnDetail('Integration method', 'Standalone installer / resources');
            $this->components->twoColumnDetail(
                'Standalone resources',
                $this->files->isDirectory(base_path($this->resourcesTarget())) ? 'present' : 'not prepared (run `auditor:install`)',
            );
        }

        $this->components->twoColumnDetail('Configuration', $this->files->exists(config_path('laravel-auditor.php')) ? 'published' : 'using package defaults');

        $this->newLine();
        $this->components->info('Audit domains');

        $domains = $this->domains->all();

        $this->table(['Domain', 'Label'], array_map(
            fn (string $key): array => [$key, $domains[$key]['label'] ?? $key],
            $this->domains->keys(),
        ));

        $this->newLine();
        $this->components->info('Rules');
        $this->components->twoColumnDetail('Total rules', (string) $this->rules->count());

        foreach ($this->rules->countsByDomain() as $domain => $count) {
            $this->components->twoColumnDetail($domain, (string) $count);
        }

        $this->newLine();
        $this->components->info('Context tools');
        $this->components->twoColumnDetail('Available tools', implode(', ', $this->context->names()));

        return self::SUCCESS;
    }

    private function boostSelection(): string
    {
        $path = base_path('boost.json');

        if (is_link($path)) {
            return 'symlink skipped';
        }

        if (! is_file($path)) {
            return file_exists($path) ? 'not a regular file' : 'file missing';
        }

        $json = @file_get_contents($path, length: self::MAX_BOOST_BYTES + 1);

        if ($json === false || strlen($json) > self::MAX_BOOST_BYTES) {
            return 'unreadable or over 64 KiB';
        }

        $config = json_decode($json, depth: 32);

        if (! $config instanceof stdClass) {
            return 'invalid JSON object';
        }

        if (! property_exists($config, 'packages')) {
            return 'packages missing';
        }

        // Decode objects separately so even an empty JSON object cannot pass as a list.
        $packages = $config->packages;

        if (! is_array($packages)) {
            return 'invalid packages list';
        }

        foreach ($packages as $package) {
            if (! is_string($package) || trim($package) === '') {
                return 'invalid packages list';
            }
        }

        return in_array(PackageVersion::PACKAGE, $packages, true) ? 'selected' : 'not selected';
    }

    private function laravelVersion(): ?string
    {
        try {
            return InstalledVersions::getPrettyVersion('laravel/framework');
        } catch (Throwable) {
            return null;
        }
    }

    private function resourcesTarget(): string
    {
        return ResourcesTarget::resolve();
    }
}
