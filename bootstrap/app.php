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
    $middleware->web(append: [
        \App\Http\Middleware\ComingSoonMiddleware::class,
    ]);

    $middleware->alias([
        'customer.profile.complete' => \App\Http\Middleware\EnsureCustomerProfileComplete::class,
    ]);

    // PayU posts the payment result (browser return) and its webhook from payu.in, so these two
    // cannot carry our CSRF token. Both check PayU's hash and then re-verify with PayU's API.
    $middleware->validateCsrfTokens(
        except: [
            'payments/payu/return',
            'payments/payu/webhook',
        ]
    );
	})


    ->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) =>
            $request->expectsJson() || $request->is('api/*'),
    );
	})->create();