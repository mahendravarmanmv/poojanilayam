<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    

	->withMiddleware(function (Middleware $middleware): void {
    // Also on error pages and on addresses that do not exist.
    $middleware->prepend(\App\Http\Middleware\SecurityHeaders::class);

    $middleware->web(prepend: [
        \App\Http\Middleware\OneSiteAddress::class,
    ], append: [
        \App\Http\Middleware\EnsureAccountIsActive::class,
        \App\Http\Middleware\ComingSoonMiddleware::class,
    ]);

    $middleware->alias([
        'customer.profile.complete' => \App\Http\Middleware\EnsureCustomerProfileComplete::class,
    ]);

    // PayU posts the payment result (browser return) and its webhook from payu.in, and Razorpay posts its
    // webhook, so these cannot carry our CSRF token. Each checks the signature, then asks the gateway's API.
    $middleware->validateCsrfTokens(
        except: [
            'payments/payu/return',
            'payments/payu/webhook',
            'payments/razorpay/webhook',
        ]
    );
	})


    ->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) =>
            $request->expectsJson() || $request->is('api/*'),
    );
	})->create();