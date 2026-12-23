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

it('targets inline scripts allowed by the policy or missing its nonce', function (string $case) {
    expect(cspInlineScriptRule()->description)->toContain($case);
})->with([
    'unsafe-inline for scripts' => '`unsafe-inline` for scripts',
    'script-src' => '`script-src`',
    'default-src fallback' => '`default-src` fallback',
    'script without the nonce' => 'inline `<script>` elements are rendered without the matching nonce',
]);

it('requires the effective enforced policy as evidence', function () {
    expect(implode(' ', cspInlineScriptRule()->evidence))
        ->toContain('enforced or report-only')
        ->toContain('after fallback')
        ->toContain('changes for every response');
});

it('excludes contexts where inline scripts are not exposed', function (string $case) {
    expect(implode(' ', cspInlineScriptRule()->falsePositiveConsiderations))->toContain($case);
})->with([
    'styles only' => 'only appears in `style-src`',
    'neutralized by a nonce or hash' => 'ignore `unsafe-inline` when the same directive contains a nonce or hash',
    'no CSP in use' => 'not a finding when no CSP is in use',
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
