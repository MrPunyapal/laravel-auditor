<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Support\BoostDetector;

beforeEach(function () {
    $this->originalBase = base_path();
    $this->root = sys_get_temp_dir().'/auditor-boost-'.bin2hex(random_bytes(8));
    mkdir($this->root);
    app()->setBasePath($this->root);

    $this->app->instance(BoostDetector::class, new class extends BoostDetector
    {
        public function isInstalled(): bool
        {
            return true;
        }

        public function version(): ?string
        {
            return null;
        }
    });
});

afterEach(function () {
    app()->setBasePath($this->originalBase);
    removeRepository($this->root);
});

it('checks Boost package selection without printing or changing project data', function (?string $contents, string $state) {
    $path = base_path('boost.json');

    if ($contents !== null) {
        file_put_contents($path, $contents);
    }

    expect(Artisan::call('auditor:status'))->toBe(0);
    $output = Artisan::output();
    expect($output)->toContain('Auditor in boost.json', $state)
        ->not->toContain('auditor:install', 'private-canary');

    if ($state === 'selected') {
        expect($output)->toContain('publication and agent configuration are unverified')
            ->not->toContain('boost:install');
    } else {
        expect($output)->toContain('selection is unconfirmed', 'boost:install', 'boost:update', 'mrpunyapal/laravel-auditor');
    }

    expect(file_exists($path) ? file_get_contents($path) : null)->toBe($contents);
})->with([
    'missing file' => [null, 'file missing'],
    'malformed' => ['{"private-canary":', 'invalid JSON object'],
    'array root' => ['[]', 'invalid JSON object'],
    'missing packages' => ['{"agents":["private-canary"]}', 'packages missing'],
    'object packages' => ['{"packages":{}}', 'invalid packages list'],
    'invalid entry' => ['{"packages":["mrpunyapal/laravel-auditor",null]}', 'invalid packages list'],
    'empty list' => ['{"packages":[]}', 'not selected'],
    'lookalike' => ['{"packages":["mrpunyapal/laravel-auditor-extra"]}', 'not selected'],
    'selected' => ['{"packages":["private-canary","mrpunyapal/laravel-auditor"]}', 'selected'],
    'oversized' => [str_repeat(' ', 65536).'{"packages":["mrpunyapal/laravel-auditor"]}', 'unreadable or over 64 KiB'],
]);

it('skips a linked Boost configuration', function () {
    $target = base_path('other.json');
    file_put_contents($target, '{"packages":["mrpunyapal/laravel-auditor"]}');

    if (! function_exists('symlink') || ! @symlink($target, base_path('boost.json'))) {
        $this->markTestSkipped('Symlinks are unavailable.');
    }

    $this->artisan('auditor:status')->expectsOutputToContain('symlink skipped')->assertSuccessful();
    expect(is_link(base_path('boost.json')))->toBeTrue();
});
