<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpVerification;
use App\Models\User;
use App\Notifications\EmailOneTimeCode;
use App\Notifications\PasswordResetLink;
use App\Services\Auth\CustomerRegistrar;
use App\Services\Auth\OtherSessions;
use App\Services\Email\TransactionalEmails;
use App\Support\SafeMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticationController extends Controller
{
    private const MAX_OTP_ATTEMPTS = 5;

    /** Wrong passwords for one account, from anywhere, before it has to wait (each address is also limited by the route). */
    private const MAX_LOGIN_FAILURES = 20;

    private const LOGIN_WAIT_SECONDS = 900;

    public function __construct(private readonly CustomerRegistrar $registrar)
    {
    }

    public function showLogin(): View
    {
        return view('frontend.auth.login');
    }

    
public function login(Request $request): RedirectResponse
{
    $data = $request->validate([
        'identifier' => ['required', 'string', 'max:191'],
        'password' => ['required', 'string'],
        'remember' => ['nullable', 'boolean'],
    ], [
        'identifier.required' => 'Enter your email or mobile number.',
        'password.required' => 'Enter your password.',
    ]);

    $identifier = trim($data['identifier']);

    $failures = 'login-failures:' . sha1(Str::lower($identifier));
    if (RateLimiter::tooManyAttempts($failures, self::MAX_LOGIN_FAILURES)) {
        return back()
            ->withInput($request->except('password'))
            ->withErrors([
                'identifier' => 'Too many wrong passwords. Please try again in 15 minutes, or use "Forgot password?" to set a new one.',
            ]);
    }

    $user = User::query()
        ->where(function ($query) use ($identifier) {
            $query->where('email', $identifier)
                ->orWhere('mobile', $identifier);
        })
        ->first();

    if (!$user || !Hash::check($data['password'], $user->password)) {
        RateLimiter::hit($failures, self::LOGIN_WAIT_SECONDS);

        return back()
            ->withInput($request->except('password'))
            ->withErrors([
                'identifier' => 'Invalid email/mobile or password.',
            ]);
    }

    RateLimiter::clear($failures);

    if ($user->status !== 'active') {
        return back()
            ->withInput($request->except('password'))
            ->withErrors([
                'identifier' => 'Your account is not active.',
            ]);
    }

    // Generate an email OTP if the user logs in with an unverified email.
    if (
        $user->email &&
        strcasecmp($identifier, $user->email) === 0 &&
        !$user->email_verified_at
    ) {
        $otp = (string) random_int(100000, 999999);

        OtpVerification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'destination' => $user->email,
            'purpose' => 'registration',
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

        $redirect = redirect()
            ->route('auth.otp-verification', [
                'destination' => $user->email,
                'purpose' => 'registration',
            ])
            ->with(
                'warning',
                'Please verify your email with the OTP before logging in.'
            );

        $this->sendEmailOtp($user, $otp);

        // Show the OTP only in local development.
        if (app()->environment('local')) {
            $redirect->with('dev_otp', $otp);
        }

        return $redirect;
    }

    // Preserve the existing mobile verification flow.
    if (
        $user->mobile &&
        $identifier === $user->mobile &&
        !$user->mobile_verified_at
    ) {
        return redirect()->route('auth.otp-verification', [
            'destination' => $user->mobile,
            'purpose' => 'registration',
        ])->with(
            'warning',
            'Please verify your mobile number with the OTP before logging in.'
        );
    }

    Auth::login($user, (bool) ($data['remember'] ?? false));
    $request->session()->regenerate();

    return redirect()->intended(route('dashboard.index'));
}


    public function showRegister(): View
    {
        return view('frontend.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:191', 'unique:users,email'],
            'mobile' => ['nullable', 'regex:/^[6-9][0-9]{9}$/', 'unique:users,mobile'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'This email is already registered. Please login instead.',
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'mobile.unique' => 'This mobile number is already registered. Please login instead.',
        ]);

        if (empty($data['email']) && empty($data['mobile'])) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors([
                'email' => 'Email or mobile number is required.',
            ]);
        }

        [$user, $destination, $channel, $otp] = DB::transaction(function () use ($data) {
            $user = $this->registrar->create($data);

            $channel = !empty($user->mobile) ? 'mobile' : 'email';
            $destination = !empty($user->mobile) ? $user->mobile : $user->email;
            $otp = (string) random_int(100000, 999999);

            OtpVerification::create([
                'user_id' => $user->id,
                'channel' => $channel,
                'destination' => $destination,
                'purpose' => 'registration',
                'otp_hash' => Hash::make($otp),
                'expires_at' => now()->addMinutes(10),
            ]);

            return [$user, $destination, $channel, $otp];
        });

        $request->session()->put([
            'auth_pending_user_id' => $user->id,
            'auth_pending_destination' => $destination,
            'auth_pending_purpose' => 'registration',
            'auth_pending_channel' => $channel,
        ]);

        if ($channel === 'email') {
            $this->sendEmailOtp($user, $otp);
        }

        $redirect = redirect()->route('auth.otp-verification')
            ->with('success', 'Registration successful. Please verify the OTP sent to your registered contact.');

        // Development-only OTP visibility. Never expose OTPs outside local development.
        if (app()->environment('local')) {
            $redirect->with('dev_otp', $otp);
        }

        return $redirect;
    }

    public function showOtpVerification(Request $request): View
    {
        $destination = $request->query('destination', session('auth_pending_destination'));
        $purpose = $request->query('purpose', session('auth_pending_purpose', 'registration'));

        return view('frontend.auth.otp-verification', compact('destination', 'purpose'));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'destination' => ['required', 'string', 'max:191'],
            'purpose' => ['required', 'string', 'max:50'],
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Enter the 6-digit code.',
            'otp.digits' => 'The code must be exactly 6 digits.',
        ]);

        $verification = OtpVerification::query()
            ->where('destination', $data['destination'])
            ->where('purpose', $data['purpose'])
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (!$verification || !$verification->expires_at || $verification->expires_at->isPast()) {
            return back()->withInput()->withErrors(['otp' => 'OTP is invalid or expired.']);
        }

        // Stop guessing: after 5 wrong tries the code is dead and a new one is needed.
        if ($verification->attempts >= self::MAX_OTP_ATTEMPTS) {
            return back()->withInput()->withErrors(['otp' => 'Too many wrong attempts. Please login again to get a new OTP.']);
        }

        if (!Hash::check($data['otp'], $verification->otp_hash)) {
            $verification->increment('attempts');
            return back()->withInput()->withErrors(['otp' => 'Invalid OTP.']);
        }

        $verification->update(['verified_at' => now()]);

        $user = $verification->user_id ? User::find($verification->user_id) : null;
        if ($user && $user->status !== 'active') {
            return redirect()->route('auth.login')->withErrors(['identifier' => 'Your account is not active.']);
        }

        if ($user) {
            // First ever verification of a new account: send the welcome email once.
            $isNewAccount = $data['purpose'] === 'registration' && !$user->email_verified_at && !$user->mobile_verified_at;

            if ($verification->channel === 'mobile') {
                $user->forceFill(['mobile_verified_at' => now()])->save();
            } elseif ($verification->channel === 'email') {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->forget([
                'auth_pending_user_id',
                'auth_pending_destination',
                'auth_pending_purpose',
                'auth_pending_channel',
            ]);

            if ($isNewAccount) {
                TransactionalEmails::welcome($user);
            }

            return redirect()->intended(route('dashboard.index'))
                ->with('success', 'OTP verified successfully.');
        }

        return redirect()->route('auth.login')->with('success', 'OTP verified successfully. Please login.');
    }

    public function showForgotPassword(): View
    {
        return view('frontend.auth.forgot-password');
    }

    
public function forgotPassword(Request $request): RedirectResponse
{
    $data = $request->validate([
        'email' => ['required', 'email', 'max:191'],
    ]);

    $devResetToken = null;

    $user = User::where('email', $data['email'])->first();

    if ($user) {
        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        // Mail trouble must not reveal whether the email exists or break the page (SafeMail logs it).
        SafeMail::notify($user, new PasswordResetLink(
            route('auth.reset-password', ['token' => $token, 'email' => $user->email])
        ), ['user_id' => $user->id]);

        if (config('app.dev_password_reset_token', false) && app()->environment(['local', 'testing'])) {
            $devResetToken = $token;
        }
    }

    $redirect = redirect()
        ->route('auth.reset-password', ['email' => $data['email']])
        ->with(
            'success',
            'If an account exists for this email, we have sent a password reset link. Please check your inbox and spam folder.'
        );

    if ($devResetToken !== null) {
        $redirect->with('dev_reset_token', $devResetToken);
    }

    return $redirect;
}


    public function showResetPassword(Request $request): View
    {
        return view('frontend.auth.reset-password', [
            'email' => (string) $request->query('email', ''),
            'token' => (string) $request->query('token', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $data['email'])->first();

        // Links expire 60 minutes after they are issued.
        if (!$record || !$record->created_at || Carbon::parse($record->created_at)->addMinutes(60)->isPast() || !Hash::check($data['token'], $record->token)) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors([
                'token' => 'This reset link is invalid or has expired. Please request a new one.',
            ]);
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Invalid or expired reset token.']);
        }

        DB::transaction(function () use ($user, $data) {
            $user->update(['password' => $data['password']]);
            // Whoever was signed in with the old password is signed out everywhere.
            OtherSessions::end($user);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        });

        RateLimiter::clear('login-failures:' . sha1(Str::lower($user->email)));

        TransactionalEmails::passwordChanged($user, 'reset');

        return redirect()->route('auth.login')->with('success', 'Password reset successful. You can now login.');
    }

    public function showVerifyEmail(): View
    {
        return view('frontend.auth.verify-email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out successfully.');
    }

    /**
     * Email the verification code. A mail failure is logged and never breaks sign-up or login.
     */
    private function sendEmailOtp(User $user, string $otp): void
    {
        SafeMail::notify($user, new EmailOneTimeCode($otp), ['user_id' => $user->id]);
    }
}
