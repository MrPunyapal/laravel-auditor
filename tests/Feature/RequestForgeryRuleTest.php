<?php

declare(strict_types=1);

use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Exceptions\OriginMismatchException;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Artisan;

it('requires evidence of a browser-reachable state change for AUD-SEC-011', function () {
    $exit = Artisan::call('auditor:rules', ['--domain' => 'security', '--applicable' => true, '--json' => true]);
    $rules = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    $rule = array_column($rules, null, 'id')['AUD-SEC-011'];

    expect($exit)->toBe(0)
        ->and($rule['severity'])->toBe('high')
        ->and($rule['confidence'])->toBe('medium')
        ->and(implode(' ', $rule['evidence']))->toContain('browser', 'Sec-Fetch-Site', 'originOnly', 'allowSameSite')
        ->and(implode(' ', $rule['false_positive_considerations']))->toContain('same-origin', 'token-only', 'tests');

    foreach (['auditor', 'boost'] as $pack) {
        $skill = dirname(__DIR__, 2)."/resources/{$pack}/skills/laravel-audit-security/SKILL.md";

        expect(file_get_contents($skill))->toContain('AUD-SEC-011', 'Sec-Fetch-Site', 'same-origin');
    }
});

it('distinguishes token fallback, trusted origins and exclusions on a session POST', function () {
    // Laravel 13 retains the Laravel 12 middleware name as a subclass.
    $guard = new class(app(), new Encrypter(Encrypter::generateKey('aes-128-cbc'))) extends VerifyCsrfToken
    {
        protected $addHttpCookie = false;

        protected $except = ['fixture/excluded'];

        // Keep static middleware options private to the fixture subclass.
        protected static $neverVerify = [];

        protected static $originOnly = false;

        protected static $allowSameSite = false;

        protected function runningUnitTests(): bool
        {
            return false;
        }
    };

    $post = static function (?string $site, bool $validToken = false, string $path = 'protected') use ($guard): string {
        $session = new Store('fixture', new ArraySessionHandler(1));
        $session->put('_token', 'synthetic-token');
        $request = Request::create('https://example.test/fixture/'.$path, 'POST');
        $request->setLaravelSession($session);

        if ($site !== null) {
            $request->headers->set('Sec-Fetch-Site', $site);
        }

        if ($validToken) {
            $request->headers->set('X-CSRF-TOKEN', $session->token());
        }

        return $guard->handle($request, static fn (): string => 'reached');
    };

    expect(fn () => $post(null))->toThrow(TokenMismatchException::class)
        ->and(fn () => $post('cross-site'))->toThrow(TokenMismatchException::class)
        ->and($post(null, true))->toBe('reached')
        ->and($post('cross-site', path: 'excluded'))->toBe('reached');

    if (! method_exists($guard, 'useOriginOnly')) {
        expect(fn () => $post('same-origin'))->toThrow(TokenMismatchException::class);

        return;
    }

    try {
        expect($post('same-origin'))->toBe('reached')
            ->and(fn () => $post('same-site'))->toThrow(TokenMismatchException::class);

        $guard::allowSameSite();
        expect($post('same-site'))->toBe('reached');

        $guard::useOriginOnly();
        expect(fn () => $post(null, true))->toThrow(OriginMismatchException::class)
            ->and($post('same-origin'))->toBe('reached');
    } finally {
        $guard::flushState();
    }
});
