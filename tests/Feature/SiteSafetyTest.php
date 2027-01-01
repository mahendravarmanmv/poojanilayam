<?php

use App\Database\RetryingMySqlConnector;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

uses(DatabaseTransactions::class);

function safetyUser(array $attributes = []): User
{
    $user = User::create(array_merge([
        'name' => 'Safety Tester',
        'email' => 'safety-' . uniqid() . '@example.test',
        'password' => 'Secret#12345',
        'status' => 'active',
    ], $attributes));
    $user->forceFill(['email_verified_at' => now()])->save();

    return $user;
}

function safetySession(User $user, string $id): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
}

it('sends the security headers on pages and on error pages', function (string $path) {
    $response = $this->get('https://localhost' . $path);

    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'");
})->with(['/login', '/this-page-does-not-exist']);

it('sends the www address to the one real address', function () {
    config(['app.url' => 'https://poojago.test']);

    $this->get('https://www.poojago.test/poojas?page=2')->assertStatus(301)->assertRedirect('https://poojago.test/poojas?page=2');
    $this->get('https://poojago.test/poojas')->assertOk();
    $this->get('https://other.test/poojas')->assertOk();
});

it('sends the copy under /public to the real address', function () {
    config(['app.url' => 'https://poojago.test']);
    $request = Illuminate\Http\Request::create('https://poojago.test/public/poojas', 'GET', [], [], [], [
        'SCRIPT_NAME' => '/public/index.php', 'SCRIPT_FILENAME' => '/site/public/index.php', 'PHP_SELF' => '/public/index.php',
    ]);
    $middleware = new App\Http\Middleware\OneSiteAddress();

    expect($middleware->handle($request, fn () => response('page'))->headers->get('Location'))->toBe('https://poojago.test/poojas');

    $clean = Illuminate\Http\Request::create('https://poojago.test/poojas', 'GET', [], [], [], [
        'SCRIPT_NAME' => '/public/index.php', 'SCRIPT_FILENAME' => '/site/public/index.php', 'PHP_SELF' => '/public/index.php',
    ]);
    expect($middleware->handle($clean, fn () => response('page'))->getContent())->toBe('page');
});

it('signs out an account that was switched off', function () {
    $user = safetyUser();
    $this->actingAs($user)->get(route('dashboard.index'))->assertOk();

    $user->forceFill(['status' => 'inactive'])->save();
    $this->actingAs($user->fresh())->get(route('dashboard.index'))->assertRedirect();
    $this->assertGuest();
});

it('signs out the other devices when the password is changed', function () {
    config(['session.driver' => 'database']);
    $user = safetyUser();
    $user->forceFill(['remember_token' => 'old-token'])->save();
    safetySession($user, 'other-device-' . $user->id);

    $this->actingAs($user)->put(route('dashboard.change-password.update'), [
        'current_password' => 'Secret#12345',
        'new_password' => 'NewSecret#678',
        'new_password_confirmation' => 'NewSecret#678',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard.change-password'));

    expect(Hash::check('NewSecret#678', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->remember_token)->not->toBe('old-token')
        ->and(DB::table('sessions')->where('id', 'other-device-' . $user->id)->exists())->toBeFalse();
    $this->assertAuthenticatedAs($user);
});

it('makes an account wait after too many wrong passwords', function () {
    $user = safetyUser();
    $key = 'login-failures:' . sha1($user->email);
    foreach (range(1, 20) as $ignored) {
        RateLimiter::hit($key, 900);
    }

    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'Secret#12345'])
        ->assertSessionHasErrors('identifier');
    $this->assertGuest();

    RateLimiter::clear($key);
    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'Secret#12345'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

it('tries a database connection again only when the problem is temporary', function (string $message, bool $expected) {
    expect(RetryingMySqlConnector::isTemporary(new PDOException($message)))->toBe($expected);
})->with([
    ['SQLSTATE[HY000] [2002] Connection refused', true],
    ['SQLSTATE[08004] [1040] Too many connections', true],
    ['SQLSTATE[HY000] [1045] Access denied', false],
]);

it('gives every limited form its own count', function () {
    $shared = collect(Route::getRoutes())->filter(fn ($route) => collect($route->gatherMiddleware())
        ->contains(fn ($name) => is_string($name) && preg_match('/^throttle:\d+,\d+$/', $name)));

    expect($shared->map->uri()->values()->all())->toBe([]);
});

it('adds search tags to pages without their own, once', function () {
    $html = $this->get(route('home') . '/?utm_source=x')->assertOk()->getContent();
    expect(substr_count($html, 'rel="canonical"'))->toBe(1)
        ->and($html)->toContain('<link rel="canonical" href="' . route('home') . '">')
        ->toContain('"@type":"WebSite"')
        ->not->toContain('noindex');

    foreach ([route('pooja.index'), route('about')] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        expect(substr_count($html, 'rel="canonical"'))->toBe(1)
            ->and(substr_count($html, 'property="og:title"'))->toBe(1);
    }
});

it('keeps status, search and not offered pages out of search results', function (string $route) {
    $html = $this->get(route($route))->getContent();

    expect(substr_count($html, 'name="robots"'))->toBe(1)
        ->and($html)->toContain('noindex')
        ->not->toContain('rel="canonical"');
})->with(['system.404', 'search', 'store.track-order', 'temple.index', 'blog.index', 'festival.index']);
