<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use LaravelAuditor\Audit\Enums\AuditDomain;
use LaravelAuditor\Audit\Rules\RuleDefinition;
use LaravelAuditor\Audit\Rules\RuleRegistry;

function securityLoggingRule(): RuleDefinition
{
    return (new RuleRegistry(new Filesystem, [__DIR__.'/../../resources/auditor/rules']))->find('AUD-SEC-019')
        ?? throw new RuntimeException('AUD-SEC-019 is not registered.');
}

it('always applies as a security rule', function () {
    $rule = securityLoggingRule();

    expect($rule->domain)->toBe(AuditDomain::Security)
        ->and($rule->applies('12.0.0', []))->toBeTrue()
        ->and($rule->applies('13.0.0', []))->toBeTrue();
});

it('covers each logging and alerting failure', function (string $case) {
    expect(securityLoggingRule()->description)->toContain($case);
})->with([
    'authentication failures' => 'repeated authentication failures',
    'unauthorized access' => 'denied access leave no record',
    'sensitive actions' => 'sensitive or administrative action has no audit trail',
    'alerting' => 'critical event reaches no alert',
    'reconstruction' => 'records lack context',
    'integrity' => 'can be altered',
    'secrets' => 'contain secrets',
]);

it('requires tracing the event to its record instead of matching log calls', function (string $case) {
    expect(implode(' ', securityLoggingRule()->evidence))->toContain($case);
})->with([
    'record path' => 'The complete path of its record',
    'production level' => 'level, and handler effective in production',
    'unreported exceptions' => 'Laravel does not report `AuthorizationException`, `AuthenticationException`, or `HttpException`',
    'lockout origin' => 'not by the `throttle` middleware',
    'recorded fields' => 'who, what, which target, when, from where, and with what outcome',
    'submitted password' => '`$event->credentials` from the `Failed` event',
]);

it('guards against unsupported conclusions', function (string $case) {
    expect(implode(' ', securityLoggingRule()->falsePositiveConsiderations))->toContain($case);
})->with([
    'log call is not proof' => 'A `Log::warning()` call, a configured channel, or an installed audit package is not proof of compliance',
    'no log call is not a finding' => 'the absence of `Log::` calls is not a finding when',
    'external controls' => 'list them as unverified and ask; do not report them as missing',
    'ordinary actions' => 'ordinary CRUD',
    'platform collection' => 'not a finding when the platform collects it',
]);

it('assigns each root cause to a single rule', function (string $id) {
    $registry = new RuleRegistry(new Filesystem, [__DIR__.'/../../resources/auditor/rules']);

    expect(implode(' ', securityLoggingRule()->falsePositiveConsiderations))->toContain($id)
        ->and($registry->find($id))->not->toBeNull();
})->with(['AUD-SEC-001', 'AUD-SEC-003', 'AUD-SEC-010']);

it('teaches the same boundary in both skill copies', function (string $path) {
    $skill = (string) file_get_contents(dirname(__DIR__, 2).'/resources/'.$path);

    preg_match('/^- .*\(AUD-SEC-019\).*$/m', $skill, $guidance);

    expect($guidance[0] ?? '')
        ->toContain('`Log::warning()` call or an installed audit package proves nothing by itself')
        ->toContain('as unverified, not missing')
        ->toContain('belong to AUD-SEC-003');
})->with([
    'auditor' => 'auditor/skills/laravel-audit-security/SKILL.md',
    'boost' => 'boost/skills/laravel-audit-security/SKILL.md',
]);
