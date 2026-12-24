<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use LaravelAuditor\Audit\Enums\AuditDomain;
use LaravelAuditor\Audit\Rules\RuleDefinition;
use LaravelAuditor\Audit\Rules\RuleRegistry;

function compromisedPasswordRule(): RuleDefinition
{
    return (new RuleRegistry(new Filesystem, [__DIR__.'/../../resources/auditor/rules']))->find('AUD-SEC-018')
        ?? throw new RuntimeException('AUD-SEC-018 is not registered.');
}

it('always applies as a security rule', function () {
    $rule = compromisedPasswordRule();

    expect($rule->domain)->toBe(AuditDomain::Security)
        ->and($rule->applies('12.0.0', []))->toBeTrue()
        ->and($rule->applies('13.0.0', []))->toBeTrue();
});

it('targets flows that set a new password without a breach check', function (string $case) {
    expect(compromisedPasswordRule()->description)->toContain($case);
})->with([
    'registration' => 'registration',
    'change' => 'password change',
    'reset' => 'password reset',
    'missing check' => 'without `Password::uncompromised()` or an equivalent',
]);

it('requires resolving password defaults before reporting', function () {
    expect(implode(' ', compromisedPasswordRule()->evidence))
        ->toContain('`Password::defaults()`')
        ->toContain('configured defaults callback')
        ->toContain('only `min(8)`');
});

it('excludes flows that do not set a password or already check it', function (string $case) {
    expect(implode(' ', compromisedPasswordRule()->falsePositiveConsiderations))->toContain($case);
})->with([
    'login' => 'Login, `current_password` checks',
    'reset link request' => 'reset-link requests',
    'configured defaults' => '`Password::defaults()` is sufficient when its configured callback includes `uncompromised()`',
    'equivalent check' => 'local blocklist that checks new passwords against known breached passwords is equivalent',
    'generated passwords' => 'Randomly generated passwords',
    'external identity provider' => 'external identity provider',
    'breach service availability' => 'Availability is a policy concern outside this rule',
]);

it('strengthens the existing password policy instead of replacing it', function () {
    expect(compromisedPasswordRule()->recommendation)
        ->toContain('existing `Illuminate\Validation\Rules\Password` policy without reducing its configured length or other requirements')
        ->not->toContain('min(8)');
});

it('teaches the same boundary in both skill copies', function (string $path) {
    $skill = (string) file_get_contents(dirname(__DIR__, 2).'/resources/'.$path);

    preg_match('/^- .*\(AUD-SEC-018\).*$/m', $skill, $guidance);

    expect($guidance[0] ?? '')
        ->toContain('without reducing its length or other requirements')
        ->toContain('local blocklist is valid')
        ->toContain('availability of the external service is a policy concern, not a finding');
})->with([
    'auditor' => 'auditor/skills/laravel-audit-security/SKILL.md',
    'boost' => 'boost/skills/laravel-audit-security/SKILL.md',
]);
