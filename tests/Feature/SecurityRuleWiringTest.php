<?php

declare(strict_types=1);

use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('exposes the rule to agents through the command, the skills, and the reference', function (string $id) {
    $root = dirname(__DIR__, 2).'/resources';

    Artisan::call('auditor:rules', ['--json' => true, '--domain' => 'security', '--applicable' => true]);

    expect(Artisan::output())->toContain($id)
        ->and((string) file_get_contents($root.'/auditor/skills/laravel-audit-security/SKILL.md'))->toContain($id)
        ->and((string) file_get_contents($root.'/boost/skills/laravel-audit-security/SKILL.md'))->toContain($id)
        ->and((string) file_get_contents($root.'/auditor/rules/RULES.md'))->toContain("| {$id} |");
})->with(['AUD-SEC-001', 'AUD-SEC-017', 'AUD-SEC-018', 'AUD-SEC-019']);

it('requires evidence that a denied user can still reach the sensitive operation', function () {
    $exit = Artisan::call('auditor:rules', ['--json' => true, '--domain' => 'security', '--applicable' => true]);
    $rules = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    $rule = array_column($rules, null, 'id')['AUD-SEC-001'];

    expect($exit)->toBe(0)
        ->and($rule['severity'])->toBe('high')
        ->and($rule['confidence'])->toBe('high')
        ->and(implode(' ', $rule['evidence']))
        ->toContain('Gate::allows', 'Gate::denies', 'Gate::check', 'Gate::inspect', 'denied')
        ->and($rule['recommendation'])->toContain('Gate::authorize')
        ->and(implode(' ', $rule['false_positive_considerations']))
        ->toContain('early return', 'middleware', 'form request', 'diagnostics');
});

it('distinguishes a discarded Gate decision from an enforced denial in Laravel', function () {
    Gate::define('read-report', static fn (?object $user): bool => false);

    Route::get('/report/ignored', static function (): string {
        Gate::allows('read-report');
        Gate::inspect('read-report');

        return 'private report';
    });
    Route::get('/report/conditional', static function (): string {
        abort_if(Gate::denies('read-report'), 403);

        return 'private report';
    });
    Route::get('/report/enforced', static function (): string {
        Gate::authorize('read-report');

        return 'private report';
    });
    Route::get('/report/middleware', static fn (): string => 'private report')
        ->middleware(Authorize::class.':read-report');

    $this->get('/report/ignored')->assertOk()->assertSee('private report');
    $this->get('/report/conditional')->assertForbidden();
    $this->get('/report/enforced')->assertForbidden();
    $this->get('/report/middleware')->assertForbidden();
});
