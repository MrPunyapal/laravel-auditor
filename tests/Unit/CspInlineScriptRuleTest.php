<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use LaravelAuditor\Audit\Enums\AuditDomain;
use LaravelAuditor\Audit\Rules\RuleDefinition;
use LaravelAuditor\Audit\Rules\RuleRegistry;

function cspInlineScriptRule(): RuleDefinition
{
    return (new RuleRegistry(new Filesystem, [__DIR__.'/../../resources/auditor/rules']))->find('AUD-SEC-017')
        ?? throw new RuntimeException('AUD-SEC-017 is not registered.');
}

it('always applies as a security rule', function () {
    $rule = cspInlineScriptRule();

    expect($rule->domain)->toBe(AuditDomain::Security)
        ->and($rule->applies('12.0.0', []))->toBeTrue()
        ->and($rule->applies('13.0.0', []))->toBeTrue();
});

it('targets policies that effectively permit unprotected inline scripts', function (string $case) {
    expect(cspInlineScriptRule()->description)->toContain($case);
})->with([
    'every enforced policy' => 'Every enforced Content Security Policy',
    'unsafe-inline for scripts' => '`unsafe-inline` is effective for scripts',
    'default-src fallback' => '`default-src` fallback',
    'nothing suppressing it' => 'no nonce, hash, or `strict-dynamic` source',
]);

it('does not define a missing nonce as a finding', function () {
    $rule = cspInlineScriptRule();

    expect($rule->description)->not->toContain('without the matching nonce')
        ->and(implode(' ', $rule->evidence))->toContain('as remediation context rather than as separate findings');
});

it('requires all applicable enforced policies as evidence', function () {
    expect(implode(' ', cspInlineScriptRule()->evidence))
        ->toContain('enforced or report-only')
        ->toContain('after fallback')
        ->toContain('all applicable enforced policies permit that inline behavior, not merely one permissive header');
});

it('excludes contexts where inline scripts are not exposed', function (string $case) {
    expect(implode(' ', cspInlineScriptRule()->falsePositiveConsiderations))->toContain($case);
})->with([
    'missing nonce under a strict policy' => 'without a nonce under a strict enforced policy is blocked',
    'missing nonce alone' => 'a missing nonce alone is never a finding, with or without a CSP',
    'suppressed by a nonce, hash, or strict-dynamic' => 'A nonce, a hash, or `strict-dynamic` in the same source list suppresses `unsafe-inline`',
    'another enforced policy blocks it' => 'One permissive header is not a finding when another enforced policy blocks it',
    'styles only' => 'only appears in `style-src`',
    'external scripts' => 'Scripts with a `src` attribute are not inline',
    'data blocks' => '`application/ld+json` are not executed',
    'report-only policy' => 'report-only policy does not enforce anything',
]);

it('does not present a nonce as universal protection', function () {
    $rule = cspInlineScriptRule();

    expect(implode(' ', $rule->falsePositiveConsiderations))
        ->toContain('does not cover event handler attributes or `javascript:` URLs')
        ->and($rule->recommendation)->toContain('a nonce cannot authorize them');
});

it('teaches the same boundary in both skill copies', function (string $path, string $case) {
    $skill = (string) file_get_contents(dirname(__DIR__, 2).'/resources/'.$path);

    preg_match('/^- .*\(AUD-SEC-017\).*$/m', $skill, $guidance);

    expect($guidance[0] ?? '')->toContain($case);
})->with([
    'auditor' => 'auditor/skills/laravel-audit-security/SKILL.md',
    'boost' => 'boost/skills/laravel-audit-security/SKILL.md',
])->with([
    'all enforced policies' => 'only when all applicable enforced policies permit',
    'nonce, hash, or strict-dynamic' => 'suppressed by a nonce, a hash, or `strict-dynamic`',
    'missing nonce under a strict policy' => 'is blocked, which is a functionality issue',
    'missing nonce as context' => 'only as remediation context',
]);
