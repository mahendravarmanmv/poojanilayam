<?php

use App\Http\Controllers\Web\BookingController;
use App\Http\Controllers\Web\PayuController;
use App\Http\Controllers\Web\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'customer.profile.complete'])
    ->group(function () {
        Route::get('/poojas/{slug}/book', [BookingController::class, 'create'])
            ->name('pooja.book');

        Route::get('/poojas/{slug}/book/slots', [BookingController::class, 'slots'])
            ->middleware('throttle:60,1,pooja-slots')
            ->name('pooja.book.slots');

        // Priests who are free at the chosen slot (the optional "Choose your priest" step).
        Route::get('/poojas/{slug}/book/priests', [BookingController::class, 'priests'])
            ->middleware('throttle:60,1,pooja-priests')
            ->name('pooja.book.priests');

        Route::post('/poojas/{slug}/book', [BookingController::class, 'store'])
            ->middleware('throttle:10,1,pooja-book')
            ->name('pooja.book.store');
		Route::get('/pooja-booking/payment/{payment}', [BookingController::class, 'checkout'])
			->name('pooja.booking.payment.checkout');
    });

// Pooja booking: back from PayU (reached through the shared PayU return URL below).
Route::get('/pooja-booking/payment-return', [BookingController::class, 'paymentReturn'])
    ->name('pooja.booking.payment.return');

/*
| PayU (all payments: poojas, priests, store, donations)
| PayU posts the result from payu.in, so both routes are CSRF-exempt (bootstrap/app.php) and run
| without the session: a cross-site POST carries no session cookie, and starting a new session here
| would replace the devotee's cookie and sign them out. Both check PayU's hash and re-verify with PayU.
*/
Route::post('/payments/payu/return', [PayuController::class, 'return'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->middleware('throttle:60,1,payu-return')
    ->name('payu.return');

Route::post('/payments/payu/webhook', [PayuController::class, 'webhook'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('payu.webhook');

// Razorpay (store orders): server-to-server notifications. Also without session and CSRF; the signature is checked instead.
Route::post('/payments/razorpay/webhook', RazorpayWebhookController::class)
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('razorpay.webhook');
