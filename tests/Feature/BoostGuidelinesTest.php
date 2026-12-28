<?php

declare(strict_types=1);

it('keeps the always-loaded Boost guidelines compact and actionable', function () {
    $files = glob(dirname(__DIR__, 2).'/resources/boost/guidelines/*.blade.php');
    $rendered = [];

    foreach ($files as $file) {
        $rendered[] = view()->file($file)->render();
    }

    $guidance = implode("\n", $rendered);
    expect(strlen($guidance))->toBeLessThanOrEqual(3072);
    expect($guidance)->toContain(
        'invoke `laravel-audit` first', 'read-only', 'review_scope', 'changed and related',
        'disclose that you could not use it', 'auditor:status', 'interactively in `boost:install`',
        'Never install it yourself', 'evidence-based',
        'available: false', 'truncated: true', 'no in-scope changes', 'Ignored edits',
        'false-positive', 'Verify high-severity', 'exploitability', 'unavailable Composer audit',
        'finding.schema.json', 'stable', 'rule_id', 'severity and confidence', 'auditor:report',
        'laravel-audit-performance', 'semantic equivalence', 'impact', 'real measurements',
        'laravel-audit-dsa', 'ownership boundaries', 'at most two findings per subsystem',
    );
});

it('retains detailed verification and reporting guidance in the on-demand skills', function () {
    $skills = dirname(__DIR__, 2).'/resources/boost/skills/';

    expect(file_get_contents($skills.'laravel-audit/SKILL.md'))->toContain(
        'false-positive considerations', 'dead code or duplication', 'verification_notes',
        'why_it_matters', 'affected_resources', 'auditor:baseline', 'same full audit scope',
    );
    expect(file_get_contents($skills.'laravel-audit-performance/SKILL.md'))->toContain(
        'model events', 'metadata.impact', 'amplification', 'Do not invent measurements',
    );
    expect(file_get_contents($skills.'laravel-audit-dsa/SKILL.md'))->toContain(
        'non-overlapping ownership boundary', 'at most two opportunities', 'metadata.priority',
    );
});
