<?php

use App\Models\User;
use App\Models\UserAuthentication;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
        'services.google.client_secret' => 'test-secret',
        'services.google.redirect' => '/auth/google/callback',
    ]);
});

/** Make Socialite return this Google profile (or throw) on the callback. */
function fakeGoogle(array|Throwable $profile): void
{
    $provider = Mockery::mock(GoogleProvider::class);
    $provider->shouldReceive('enablePKCE')->andReturnSelf();

    if ($profile instanceof Throwable) {
        $provider->shouldReceive('user')->andThrow($profile);
    } else {
        $raw = array_merge(['sub' => 'g-' . uniqid(), 'email' => 'devotee-' . uniqid() . '@gmail.test', 'email_verified' => true, 'name' => 'Lakshmi Devi'], $profile);
        $provider->shouldReceive('user')->andReturn(
            (new SocialiteUser)->setRaw($raw)->map(['id' => $raw['sub'], 'name' => $raw['name'], 'email' => $raw['email']])
        );
    }

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
}

function googleTestUser(array $attributes = [], bool $verified = true): User
{
    $user = User::create(array_merge([
        'name' => 'Existing Devotee',
        'email' => 'existing-' . uniqid() . '@example.test',
        'password' => 'Secret#12345',
        'status' => 'active',
    ], $attributes));

    if ($verified) {
        $user->forceFill(['email_verified_at' => now()])->save();
    }

    return $user;
}

it('shows the Google button on login and register only when keys are set', function () {
    $this->get(route('auth.login'))->assertOk()
        ->assertSee('Continue with Google')
        ->assertSee(route('auth.google.redirect', ['from' => 'login']), false);
    $this->get(route('auth.register'))->assertOk()
        ->assertSee('Sign up with Google')
        ->assertSee(route('auth.google.redirect', ['from' => 'register']), false);

    config(['services.google.client_id' => null]);

    $this->get(route('auth.login'))->assertOk()->assertDontSee('Continue with Google');
    $this->get(route('auth.register'))->assertOk()->assertDontSee('Sign up with Google');
});

it('keeps the sign-in pages free of inline styles with the button', function () {
    foreach (['auth.login', 'auth.register'] as $route) {
        expect($this->get(route($route))->getContent())->not->toContain('style="');
    }
});

it('sends the person to Google with state, PKCE and the absolute callback URL', function () {
    $response = $this->get(route('auth.google.redirect'));

    $location = $response->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith('https://accounts.google.com/o/oauth2/auth')
        ->and($query['client_id'])->toBe('test-client-id.apps.googleusercontent.com')
        ->and($query['redirect_uri'])->toBe(url('/auth/google/callback'))
        ->and($query['state'])->toHaveLength(40)
        ->and($query['code_challenge_method'])->toBe('S256')
        ->and($query['prompt'])->toBe('select_account')
        ->and($query['scope'])->toContain('email');

    $response->assertSessionHas('state', $query['state']);
});

it('explains when Google sign-in is not configured', function () {
    config(['services.google.client_secret' => '']);

    $this->get(route('auth.google.redirect', ['from' => 'register']))
        ->assertRedirect(route('auth.register'))
        ->assertSessionHasErrors('google');
});

it('returns to the page the person came from when they cancel on Google', function () {
    $this->get(route('auth.google.redirect', ['from' => 'register']));

    $this->get(route('auth.google.callback', ['error' => 'access_denied', 'state' => 'x']))
        ->assertRedirect(route('auth.register'))
        ->assertSessionHas('warning');

    $this->assertGuest();
});

it('rejects a callback whose state does not match', function () {
    fakeGoogle(new InvalidStateException);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'forged']))
        ->assertRedirect(route('auth.login'))
        ->assertSessionHasErrors(['google' => 'Your Google sign-in session expired. Please try again.']);

    $this->assertGuest();
});

it('handles a Google outage without an error page', function () {
    fakeGoogle(new RuntimeException('Google is down'));

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('auth.login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
});

it('creates a verified customer account for a new Google user', function () {
    fakeGoogle(['sub' => 'google-new-1', 'email' => 'New.Devotee@Gmail.test', 'name' => 'New Devotee']);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('dashboard.index'));

    $user = User::where('email', 'new.devotee@gmail.test')->firstOrFail();
    $this->assertAuthenticatedAs($user);

    expect($user->name)->toBe('New Devotee')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->status)->toBe('active')
        ->and($user->roles()->where('slug', 'customer')->exists())->toBeTrue()
        ->and($user->customerProfile)->not->toBeNull()
        ->and($user->profile->display_name)->toBe('New Devotee')
        ->and(UserAuthentication::where('provider', 'google')->where('provider_user_id', 'google-new-1')->value('user_id'))->toBe($user->id);
});

it('links Google to an existing verified account without touching its password', function () {
    $user = googleTestUser();
    fakeGoogle(['sub' => 'google-link-1', 'email' => strtoupper($user->email)]);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('dashboard.index'));

    $this->assertAuthenticatedAs($user);
    expect(Hash::check('Secret#12345', $user->fresh()->password))->toBeTrue()
        ->and(User::where('email', $user->email)->count())->toBe(1)
        ->and($user->authentications()->where('provider', 'google')->value('provider_user_id'))->toBe('google-link-1');
});

it('locks out whoever registered an unverified email before its Google owner arrived', function () {
    $user = googleTestUser(verified: false);
    UserSession::create(['user_id' => $user->id, 'session_token' => 'attacker-' . uniqid(), 'expires_at' => now()->addDay()]);
    fakeGoogle(['sub' => 'google-owner-1', 'email' => $user->email]);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('dashboard.index'));

    $fresh = $user->fresh();
    $this->assertAuthenticatedAs($user);
    expect($fresh->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Secret#12345', $fresh->password))->toBeFalse()
        ->and(UserSession::where('user_id', $user->id)->count())->toBe(0);
});

it('finds a returning Google user by Google id even after their email changes', function () {
    $user = googleTestUser();
    UserAuthentication::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'google-stable-1']);
    fakeGoogle(['sub' => 'google-stable-1', 'email' => 'renamed-' . uniqid() . '@gmail.test']);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('dashboard.index'));

    $this->assertAuthenticatedAs($user);
    expect(UserAuthentication::where('provider_user_id', 'google-stable-1')->first()->last_login_at)->not->toBeNull();
});

it('refuses a Google account whose email Google has not verified', function () {
    $user = googleTestUser();
    fakeGoogle(['email' => $user->email, 'email_verified' => false]);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('auth.login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
    expect($user->authentications()->count())->toBe(0);
});

it('refuses inactive and closed accounts', function () {
    $inactive = googleTestUser(['status' => 'suspended']);
    fakeGoogle(['email' => $inactive->email]);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertSessionHasErrors(['google' => 'Your account is not active.']);
    $this->assertGuest();

    $closed = googleTestUser();
    $closed->delete();
    fakeGoogle(['email' => $closed->email]);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertSessionHasErrors('google');
    $this->assertGuest();
    expect(User::withTrashed()->where('email', $closed->email)->count())->toBe(1);
});

it('sends the person back to the page they wanted before signing in', function () {
    $this->get(route('dashboard.orders'))->assertRedirect();
    fakeGoogle([]);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('dashboard.orders'));
});
