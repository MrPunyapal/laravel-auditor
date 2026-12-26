<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

it('requires a sensitive client-controlled write before reporting AUD-SEC-002', function () {
    $exit = Artisan::call('auditor:rules', ['--domain' => 'security', '--applicable' => true, '--json' => true]);
    $rules = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    $rule = array_column($rules, null, 'id')['AUD-SEC-002'];

    expect($exit)->toBe(0)
        ->and($rule['severity'])->toBe('high')
        ->and($rule['confidence'])->toBe('medium')
        ->and(implode(' ', $rule['evidence']))->toContain('builder', 'sensitive column', 'client')
        ->and(implode(' ', $rule['false_positive_considerations']))->toContain('allowlist', 'server', 'unresolved');

    foreach (['auditor', 'boost'] as $pack) {
        $skill = dirname(__DIR__, 2)."/resources/{$pack}/skills/laravel-audit-security/SKILL.md";

        expect(file_get_contents($skill))->toContain('AUD-SEC-002', 'builder', '$fillable');
    }
});

it('applies model guards on an instance update but writes all supplied builder columns', function () {
    config(['database.connections.auditor_guards' => ['driver' => 'sqlite', 'database' => ':memory:']]);

    try {
        DB::connection('auditor_guards')->getSchemaBuilder()->create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('display_name');
            $table->string('role')->default('member');
        });

        $profile = new class extends Model
        {
            protected $connection = 'auditor_guards';

            protected $table = 'profiles';

            protected $fillable = ['display_name'];

            public $timestamps = false;
        };
        $profile->display_name = 'Original';
        $profile->save();

        $input = ['display_name' => 'Edited', 'role' => 'owner'];
        $profile->update($input);
        expect($profile->refresh()->display_name)->toBe('Edited')
            ->and($profile->role)->toBe('member');

        $profile->newQuery()->whereKey($profile->getKey())->update($input);
        expect($profile->refresh()->role)->toBe('owner');

        $profile->newQuery()->whereKey($profile->getKey())->update(['role' => 'member']);
        expect($profile->refresh()->role)->toBe('member');

        $input['display_name'] = 'Allowed';
        $profile->newQuery()->whereKey($profile->getKey())->update(Arr::only($input, ['display_name']));
        expect($profile->refresh()->display_name)->toBe('Allowed')
            ->and($profile->role)->toBe('member');
    } finally {
        DB::purge('auditor_guards');
    }
});
