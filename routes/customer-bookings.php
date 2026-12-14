<?php

use App\Http\Controllers\Web\Customer\CustomerBookingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('dashboard')
    ->name('dashboard.')
    ->group(function () {
        Route::get('/bookings', [CustomerBookingController::class, 'index'])
            ->name('bookings');

        Route::get('/bookings/{type}/{reference}', [CustomerBookingController::class, 'show'])
            ->whereIn('type', ['pooja', 'priest', 'astrology'])
            ->where('reference', '[A-Za-z0-9\-_]{1,64}')
            ->name('bookings.show');
    });
