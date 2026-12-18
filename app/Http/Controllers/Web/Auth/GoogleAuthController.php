<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserAuthentication;
use App\Services\Auth\CustomerRegistrar;
use App\Services\Email\TransactionalEmails;
use App\Support\GoogleSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * "Continue with Google" for customers.
 *
 * Safety rules:
 * - Socialite checks the OAuth `state` against the session (CSRF) and PKCE protects the code exchange.
 * - Only a Google account whose email Google has verified can sign in or be linked.
 * - A Google account is found by its stable Google id first; the email is only used the first time, to link.
 * - Linking to an existing account whose email was never verified (someone may have registered it with a
 *   password they know) replaces that password and signs out its other sessions, so nobody else keeps access.
 */
class GoogleAuthController extends Controller
{
    public const PROVIDER = 'google';

    private const FROM_SESSION_KEY = 'auth_google_from';

    /** Set when this sign-in created a brand new account (for the welcome email). */
    private bool $createdAccount = false;

    public function __construct(private readonly CustomerRegistrar $registrar)
    {
    }

    public function redirect(Request $request): RedirectResponse|SymfonyRedirect
    {
        $from = $request->query('from') === 'register' ? 'register' : 'login';

        if (!GoogleSignIn::enabled()) {
            return $this->fail($from, 'Google sign-in is not available right now. Please use your email or mobile number.');
        }

        $request->session()->put(self::FROM_SESSION_KEY, $from);

        return Socialite::driver(self::PROVIDER)
            ->scopes(['openid', 'profile', 'email'])
            ->enablePKCE()
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $this->createdAccount = false; // the controller instance can be reused between requests

        $from = $request->session()->pull(self::FROM_SESSION_KEY, 'login') === 'register' ? 'register' : 'login';

        if (!GoogleSignIn::enabled()) {
            return $this->fail($from, 'Google sign-in is not available right now. Please use your email or mobile number.');
        }

        // The person pressed Cancel on Google's screen (or Google refused the request).
        if ($request->filled('error')) {
            if ($request->query('error') !== 'access_denied') {
                Log::warning('Google sign-in returned an error.', ['error' => Str::limit((string) $request->query('error'), 100)]);
            }

            return redirect()->route("auth.{$from}")
                ->with('warning', 'Google sign-in was cancelled. You can try again or use your email or mobile number.');
        }

        try {
            $googleUser = Socialite::driver(self::PROVIDER)->enablePKCE()->user();
        } catch (InvalidStateException) {
            return $this->fail($from, 'Your Google sign-in session expired. Please try again.');
        } catch (\Throwable $e) {
            Log::error('Google sign-in failed.', ['error' => $e->getMessage()]);

            return $this->fail($from, 'We could not sign you in with Google. Please try again or use your email or mobile number.');
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $emailVerified = filter_var($googleUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($googleId === '' || $email === '' || !$emailVerified || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail($from, 'Your Google account has no verified email address, so we cannot use it to sign in. Please use your email or mobile number.');
        }

        $result = $this->resolveUser($googleUser, $googleId, $email);

        if (is_string($result)) {
            return $this->fail($from, $result);
        }

        [$user, $notice] = $result;

        UserAuthentication::where('provider', self::PROVIDER)
            ->where('provider_user_id', $googleId)
            ->update(['last_login_at' => now(), 'last_login_ip' => $request->ip()]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget([
            'auth_pending_user_id',
            'auth_pending_destination',
            'auth_pending_purpose',
            'auth_pending_channel',
        ]);

        if ($this->createdAccount) {
            TransactionalEmails::welcome($user);
        }

        return redirect()->intended(route('dashboard.index'))->with('success', $notice);
    }

    /**
     * Find, link or create the account for this Google identity.
     *
     * @return array{0: User, 1: string}|string the user and a welcome note, or an error message
     */
    private function resolveUser(SocialiteUser $googleUser, string $googleId, string $email): array|string
    {
        return DB::transaction(function () use ($googleUser, $googleId, $email) {
            // 1. Seen this Google account before.
            $link = UserAuthentication::where('provider', self::PROVIDER)
                ->where('provider_user_id', $googleId)
                ->lockForUpdate()
                ->first();

            if ($link) {
                $user = User::withTrashed()->find($link->user_id);

                return $this->blockedReason($user) ?? [$user, 'Welcome back, ' . $user->name . '.'];
            }

            // 2. An account with the same email: link it.
            $user = User::withTrashed()->where('email', $email)->lockForUpdate()->first();

            if ($user) {
                if ($reason = $this->blockedReason($user)) {
                    return $reason;
                }

                $notice = 'Your Google account is now linked. You can sign in with Google from now on.';

                if (!$user->email_verified_at) {
                    // Google has proved this person owns the email. Anyone who registered it earlier with a
                    // password must not keep access: replace the password and end every other session.
                    $user->forceFill([
                        'email_verified_at' => now(),
                        'password' => Str::random(64),
                        'remember_token' => Str::random(60),
                    ])->save();
                    $user->sessions()->delete(); // app/API tokens
                    if (config('session.driver') === 'database') { // website sessions
                        DB::connection(config('session.connection'))
                            ->table(config('session.table', 'sessions'))
                            ->where('user_id', $user->id)
                            ->delete();
                    }

                    $notice = 'Your Google account is now linked and your email is verified. To also sign in with a password, use "Forgot password?" to set a new one.';
                }

                $this->link($user, $googleId);

                return [$user, $notice];
            }

            // 3. New to Pooja Go: create a customer account. The random password is never shown;
            //    the person can set their own later with "Forgot password?".
            $user = $this->registrar->create([
                'name' => $this->displayName($googleUser, $email),
                'email' => $email,
                'password' => Str::random(64),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $this->link($user, $googleId);
            $this->createdAccount = true;

            return [$user, 'Welcome to Pooja Go, ' . $user->name . '! Your account is ready.'];
        });
    }

    private function blockedReason(?User $user): ?string
    {
        if (!$user || $user->trashed()) {
            return 'This account has been closed. Please contact support if you need help.';
        }

        if ($user->status !== 'active') {
            return 'Your account is not active.';
        }

        return null;
    }

    private function link(User $user, string $googleId): void
    {
        UserAuthentication::create([
            'user_id' => $user->id,
            'provider' => self::PROVIDER,
            'provider_user_id' => $googleId,
        ]);
    }

    private function displayName(SocialiteUser $googleUser, string $email): string
    {
        $name = trim(strip_tags((string) $googleUser->getName()));

        return Str::limit($name !== '' ? $name : Str::before($email, '@'), 150, '');
    }

    private function fail(string $from, string $message): RedirectResponse
    {
        return redirect()->route("auth.{$from}")->withErrors(['google' => $message]);
    }
}
