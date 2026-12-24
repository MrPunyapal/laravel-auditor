<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

it('exposes the rule to agents through the command, the skills, and the reference', function (string $id) {
    $root = dirname(__DIR__, 2).'/resources';

    Artisan::call('auditor:rules', ['--json' => true, '--domain' => 'security', '--applicable' => true]);

    expect(Artisan::output())->toContain($id)
        ->and((string) file_get_contents($root.'/auditor/skills/laravel-audit-security/SKILL.md'))->toContain($id)
        ->and((string) file_get_contents($root.'/boost/skills/laravel-audit-security/SKILL.md'))->toContain($id)
        ->and((string) file_get_contents($root.'/auditor/rules/RULES.md'))->toContain("| {$id} |");
})->with(['AUD-SEC-017', 'AUD-SEC-018']);
