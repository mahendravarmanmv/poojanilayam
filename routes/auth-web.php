<?php

use App\Http\Controllers\Web\Auth\AuthenticationController;
use App\Http\Controllers\Web\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Compatibility login route
|--------------------------------------------------------------------------
|
| Laravel's default Authenticate middleware redirects guests to the route
| named `login`. The application uses `auth.login` as the canonical login
| route, so keep this named alias to avoid RouteNotFoundException on any
| authenticated page.
|
*/
Route::get('/login', fn () => redirect()->route('auth.login'))
    ->name('login');

Route::prefix('auth')->name('auth.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthenticationController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthenticationController::class, 'login'])->middleware('throttle:10,1,auth-login')->name('login.store');

        Route::get('/register', [AuthenticationController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthenticationController::class, 'register'])->middleware('throttle:10,1,auth-register')->name('register.store');

        Route::get('/forgot-password', [AuthenticationController::class, 'showForgotPassword'])->name('forgot-password');
        Route::post('/forgot-password', [AuthenticationController::class, 'forgotPassword'])->middleware('throttle:5,1,auth-forgot')->name('forgot-password.store');

        Route::get('/reset-password', [AuthenticationController::class, 'showResetPassword'])->name('reset-password');
        Route::post('/reset-password', [AuthenticationController::class, 'resetPassword'])->middleware('throttle:10,1,auth-reset')->name('reset-password.store');

        Route::get('/otp-verification', [AuthenticationController::class, 'showOtpVerification'])->name('otp-verification');
        Route::post('/otp-verification', [AuthenticationController::class, 'verifyOtp'])->middleware('throttle:10,1,auth-otp')->name('otp-verification.store');

        Route::get('/verify-email', [AuthenticationController::class, 'showVerifyEmail'])->name('verify-email');

        // Continue with Google. Redirect URI to register in Google Cloud: {APP_URL}/auth/google/callback
        Route::get('/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1,auth-google')->name('google.redirect');
        Route::get('/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:10,1,auth-google-callback')->name('google.callback');
    });

    Route::post('/logout', [AuthenticationController::class, 'logout'])
        ->middleware('auth')
        ->name('logout');
});
