<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

it('requires a sensitive decision and a valid request for signed URL evidence', function () {
    $exit = Artisan::call('auditor:rules', ['--domain' => 'security', '--applicable' => true, '--json' => true]);
    $rules = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    $rule = array_column($rules, null, 'id')['AUD-SEC-008'];

    expect($exit)->toBe(0)
        ->and($rule['severity'])->toBe('medium')
        ->and($rule['confidence'])->toBe('medium')
        ->and(implode(' ', $rule['evidence']))->toContain('ignored', 'sensitive decision', 'independent authorization')
        ->and(implode(' ', $rule['false_positive_considerations']))->toContain('pagination', 'tracking', 'rejected');

    foreach (['auditor', 'boost'] as $pack) {
        $skill = dirname(__DIR__, 2)."/resources/{$pack}/skills/laravel-audit-security/SKILL.md";

        expect(file_get_contents($skill))->toContain('AUD-SEC-008', 'hasValidSignatureWhileIgnoring');
    }
});

it('keeps signed invitation data fixed while excluded query parameters remain editable', function () {
    config(['app.key' => bin2hex(random_bytes(32)), 'app.previous_keys' => []]);
    Route::get('/teams/{team}/invite', static fn (): string => 'fixture')->name('fixture.invite');
    Route::getRoutes()->refreshNameLookups();

    $url = URL::signedRoute('fixture.invite', ['team' => 7, 'invite' => 42]);
    $ignored = ['role', 'page', 'utm_source'];
    $member = Request::create($url.'&role=member&page=1');
    $owner = Request::create($url.'&role=owner&page=2&utm_source=fixture');

    // The stored invitation permits only the member role.
    $accepts = static fn (Request $request): bool => $request->hasValidSignatureWhileIgnoring($ignored)
        && $request->query('role') === 'member';

    expect(Request::create($url)->hasValidSignature())->toBeTrue()
        ->and($member->hasValidSignatureWhileIgnoring($ignored))->toBeTrue()
        ->and($owner->hasValidSignatureWhileIgnoring($ignored))->toBeTrue()
        ->and($owner->query('role'))->toBe('owner')
        ->and($owner->hasValidSignatureWhileIgnoring(['page', 'utm_source']))->toBeFalse()
        ->and($accepts($member))->toBeTrue()
        ->and($accepts($owner))->toBeFalse()
        ->and($accepts(Request::create($url.'&role=member&page=2&utm_source=fixture')))->toBeTrue();

    $otherTeam = str_replace('/teams/7/', '/teams/8/', $url);
    $otherInvite = str_replace('invite=42', 'invite=43', $url);

    expect(Request::create($otherTeam)->hasValidSignatureWhileIgnoring($ignored))->toBeFalse()
        ->and(Request::create($otherInvite)->hasValidSignatureWhileIgnoring($ignored))->toBeFalse();
});
