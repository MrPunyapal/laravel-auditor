<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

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

it('requires model-supplied tool arguments to be traced to record authorization', function () {
    $root = dirname(__DIR__, 2).'/resources';

    expect(Artisan::call('auditor:rules', ['--json' => true, '--domain' => 'security', '--applicable' => true]))->toBe(0);
    $rules = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    $rule = array_column($rules, null, 'id')['AUD-SEC-001'];

    expect(implode(' ', $rule['evidence']))->toContain('AI SDK', 'MCP', 'model-supplied record ID', 'authenticated principal')
        ->and($rule['recommendation'])->toContain('trusted server-side authentication')
        ->and(implode(' ', $rule['false_positive_considerations']))->toContain('principal-scoped query', 'public resource');

    foreach (['auditor', 'boost'] as $pack) {
        expect(file_get_contents($root."/{$pack}/skills/laravel-audit-security/SKILL.md"))
            ->toContain('model-supplied record ID', 'not record authorization', 'cross-owner');
    }
});

it('distinguishes validated MCP record IDs from an enforced owner scope without a model', function () {
    Schema::create('auditor_tool_records', static function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('owner_id');
        $table->string('body');
    });

    try {
        DB::table('auditor_tool_records')->insert([
            ['id' => 1, 'owner_id' => 1, 'body' => 'owner one fixture'],
            ['id' => 2, 'owner_id' => 2, 'body' => 'owner two fixture'],
        ]);

        // These are synthetic handler bodies, not Auditor tools or model calls.
        $unscoped = static function (Request $request): Response {
            $args = $request->validate(['record_id' => 'required|integer']);
            $body = DB::table('auditor_tool_records')->where('id', $args['record_id'])->value('body');

            return is_string($body) ? Response::text($body) : Response::error('Record unavailable.');
        };

        $scoped = static function (Request $request): Response {
            $args = $request->validate(['record_id' => 'required|integer']);
            $principal = $request->user();

            if ($principal === null) {
                return Response::error('Record unavailable.');
            }

            $body = DB::table('auditor_tool_records')
                ->where('id', $args['record_id'])
                ->where('owner_id', $principal->getAuthIdentifier())
                ->value('body');

            return is_string($body) ? Response::text($body) : Response::error('Record unavailable.');
        };

        $request = new Request(['record_id' => 2, 'owner_id' => 2]);

        expect($scoped($request)->isError())->toBeTrue();

        $this->actingAs(new GenericUser(['id' => 1]));

        $leaked = $unscoped($request);
        $denied = $scoped($request);
        $own = $scoped(new Request(['record_id' => 1]));

        expect($leaked->isError())->toBeFalse()
            ->and((string) $leaked->content())->toContain('owner two fixture')
            ->and($denied->isError())->toBeTrue()
            ->and((string) $denied->content())->not->toContain('owner two fixture')
            ->and($own->isError())->toBeFalse()
            ->and((string) $own->content())->toContain('owner one fixture');

        $this->actingAs(new GenericUser(['id' => 2]));

        $allowed = $scoped($request);
        expect($allowed->isError())->toBeFalse()
            ->and((string) $allowed->content())->toContain('owner two fixture')
            ->and($scoped(new Request(['record_id' => 999]))->isError())->toBeTrue();
    } finally {
        Schema::dropIfExists('auditor_tool_records');
    }
});
