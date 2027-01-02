<?php

use App\Models\OtpVerification;
use App\Models\User;
use App\Notifications\EmailOneTimeCode;
use App\Notifications\PasswordResetLink;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(DatabaseTransactions::class);

function authTestUser(array $attributes = []): User
{
    $user = User::create(array_merge([
        'name' => 'Auth Flow Tester',
        'email' => 'auth-flow-' . uniqid() . '@example.test',
        'password' => 'Secret#12345',
        'status' => 'active',
    ], $attributes));
    $user->forceFill(['email_verified_at' => now()])->save();

    return $user;
}

it('renders every sign-in page with its SEO tags and no inline styles', function (string $route, string $robots) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="' . $robots . '">')
        ->toContain('rel="canonical"')
        ->toContain('class="pg-auth ')
        ->not->toContain('style="');
})->with([
    ['auth.login', 'index, follow'],
    ['auth.register', 'index, follow'],
    ['auth.forgot-password', 'noindex, follow'],
    ['auth.reset-password', 'noindex, nofollow'],
    ['auth.otp-verification', 'noindex, nofollow'],
    ['auth.verify-email', 'noindex, nofollow'],
]);

it('rejects a wrong password with an inline error and keeps the identifier', function () {
    $user = authTestUser();

    $this->from(route('auth.login'))
        ->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'wrong-password'])
        ->assertRedirect(route('auth.login'))
        ->assertSessionHasErrors(['identifier' => 'Invalid email/mobile or password.'])
        ->assertSessionHasInput('identifier', $user->email)
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest();
});

it('requires both login fields', function () {
    $this->from(route('auth.login'))
        ->post(route('auth.login.store'), [])
        ->assertSessionHasErrors(['identifier', 'password']);
});

it('logs in with email or mobile, then logs out', function () {
    $user = authTestUser(['mobile' => '9' . random_int(100000000, 999999999)]);
    $user->forceFill(['mobile_verified_at' => now()])->save();

    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'Secret#12345'])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticatedAs($user);

    $this->post(route('auth.logout'))->assertRedirect(route('home'));
    $this->assertGuest();

    $this->post(route('auth.login.store'), ['identifier' => $user->mobile, 'password' => 'Secret#12345'])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticatedAs($user);
});

it('sends guests away from the dashboard to login and back after signing in', function () {
    $user = authTestUser();

    $this->get(route('dashboard.index'))->assertRedirect();
    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'Secret#12345'])
        ->assertRedirect(route('dashboard.index'));
});

it('validates registration fields with friendly messages', function () {
    $existing = authTestUser(['mobile' => '9' . random_int(100000000, 999999999)]);

    $this->from(route('auth.register'))
        ->post(route('auth.register.store'), [
            'name' => '',
            'email' => $existing->email,
            'mobile' => '12345',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
        ->assertSessionHasErrors([
            'name',
            'email' => 'This email is already registered. Please login instead.',
            'mobile' => 'Enter a valid 10-digit Indian mobile number.',
            'password',
        ]);

    $this->from(route('auth.register'))
        ->post(route('auth.register.store'), [
            'name' => 'No Contact',
            'password' => 'Secret#12345',
            'password_confirmation' => 'Secret#12345',
        ])
        ->assertSessionHasErrors(['email' => 'Enter your email. We send your code there.']);
});

it('registers with email, emails the OTP and signs in after verification', function () {
    Notification::fake();
    $email = 'auth-new-' . uniqid() . '@example.test';

    $this->post(route('auth.register.store'), [
        'name' => 'New Devotee',
        'email' => $email,
        'password' => 'Secret#12345',
        'password_confirmation' => 'Secret#12345',
    ])->assertRedirect(route('auth.otp-verification'));

    $user = User::where('email', $email)->firstOrFail();
    expect($user->roles()->where('slug', 'customer')->exists())->toBeTrue();

    $code = null;
    Notification::assertSentTo($user, EmailOneTimeCode::class, function ($n) use (&$code, $user) {
        preg_match('/\*\*(\d{6})\*\*/', implode(' ', $n->toMail($user)->introLines), $m);
        $code = $m[1] ?? null;
        return $code !== null;
    });

    $this->get(route('auth.otp-verification'))->assertOk()->assertSee($email);

    $this->post(route('auth.otp-verification.store'), ['destination' => $email, 'purpose' => 'registration', 'otp' => '000000'])
        ->assertSessionHasErrors('otp');
    $this->assertGuest();

    $this->post(route('auth.otp-verification.store'), ['destination' => $email, 'purpose' => 'registration', 'otp' => $code])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('locks an OTP after 5 wrong attempts', function () {
    $user = authTestUser();
    OtpVerification::create([
        'user_id' => $user->id, 'channel' => 'email', 'destination' => $user->email, 'purpose' => 'registration',
        'otp_hash' => Hash::make('123456'), 'expires_at' => now()->addMinutes(10), 'attempts' => 5,
    ]);

    $this->post(route('auth.otp-verification.store'), ['destination' => $user->email, 'purpose' => 'registration', 'otp' => '123456'])
        ->assertSessionHasErrors('otp');
    $this->assertGuest();
});

it('emails a reset link and resets the password with it', function () {
    Notification::fake();
    $user = authTestUser();

    $this->post(route('auth.forgot-password.store'), ['email' => $user->email])
        ->assertRedirect(route('auth.reset-password', ['email' => $user->email]))
        ->assertSessionHas('success');

    $url = null;
    Notification::assertSentTo($user, PasswordResetLink::class, function ($n) use (&$url, $user) {
        $url = $n->toMail($user)->actionUrl;
        return str_starts_with($url, route('auth.reset-password'));
    });
    parse_str(parse_url($url, PHP_URL_QUERY), $query);

    // The link pre-fills the email and hides the token field.
    $this->get($url)->assertOk()
        ->assertSee('type="hidden" id="token" name="token"', false)
        ->assertSee('value="' . e($user->email) . '"', false);

    $this->post(route('auth.reset-password.store'), [
        'email' => $user->email, 'token' => $query['token'],
        'password' => 'NewSecret#123', 'password_confirmation' => 'NewSecret#123',
    ])->assertRedirect(route('auth.login'));

    expect(Hash::check('NewSecret#123', $user->fresh()->password))->toBeTrue();

    // A used link cannot be used again.
    $this->post(route('auth.reset-password.store'), [
        'email' => $user->email, 'token' => $query['token'],
        'password' => 'Another#1234', 'password_confirmation' => 'Another#1234',
    ])->assertSessionHasErrors('token');

    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'NewSecret#123'])
        ->assertRedirect(route('dashboard.index'));
});

it('does not reveal unknown emails on forgot password', function () {
    Notification::fake();

    $this->post(route('auth.forgot-password.store'), ['email' => 'nobody-' . uniqid() . '@example.test'])
        ->assertSessionHas('success');

    Notification::assertNothingSent();
});

it('rejects a reset link older than 60 minutes', function () {
    $user = authTestUser();
    DB::table('password_reset_tokens')->updateOrInsert(
        ['email' => $user->email],
        ['token' => Hash::make('old-token'), 'created_at' => now()->subMinutes(61)]
    );

    $this->post(route('auth.reset-password.store'), [
        'email' => $user->email, 'token' => 'old-token',
        'password' => 'NewSecret#123', 'password_confirmation' => 'NewSecret#123',
    ])->assertSessionHasErrors('token');

    expect(Hash::check('Secret#12345', $user->fresh()->password))->toBeTrue();
});

it('rate limits repeated login attempts', function () {
    $user = authTestUser();

    foreach (range(1, 10) as $i) {
        $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'wrong']);
    }

    $this->post(route('auth.login.store'), ['identifier' => $user->email, 'password' => 'wrong'])
        ->assertStatus(429);
});
