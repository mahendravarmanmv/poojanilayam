<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
	
    // PayU India (hosted checkout). PAYU_ENV=test uses test.payu.in, PAYU_ENV=production uses secure.payu.in.
    // Online payment stays switched off until both the key and the salt are set.
    'payu' => [
        'key' => env('PAYU_MERCHANT_KEY'),
        'salt' => env('PAYU_MERCHANT_SALT'),
        'environment' => env('PAYU_ENV', 'test'),
    ],

    // Razorpay (store orders). Keys starting rzp_test_ take no real money and are ignored when APP_ENV=production.
    // Razorpay stays switched off until the key id and secret are set. The webhook has its own secret.
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    // "Continue with Google" (Laravel Socialite). The button only shows when both keys are set.
    // A redirect starting with "/" is joined to APP_URL, so local and live need no separate value.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    // AstroLogics daily horoscopes for the Astrology page (https://developers.astrologics.in).
    // A nightly job saves them into daily_horoscopes; nothing is fetched while a visitor waits.
    // Switched off until the key is set. Use a secret (server-side) key, never a publishable one.
    'astrologics' => [
        'key' => env('ASTROLOGICS_API_KEY'),
        'base_url' => env('ASTROLOGICS_BASE_URL', 'https://api.astrologics.in'),
        'lang' => env('ASTROLOGICS_LANG', 'en'),
        'days' => (int) env('ASTROLOGICS_DAYS_AHEAD', 7),
    ],

    // Google Analytics 4 visitor statistics. The tag is only added when the Measurement ID (G-XXXXXXXXXX) is set.
    // Leave it empty on local computers so test visits are not counted.
    'google_analytics' => [
        'measurement_id' => env('GA4_MEASUREMENT_ID'),
    ],

    // Google Meet links for paid bookings. The same two values on the website and the admin: the saved
    // permission is encrypted with a key made from the secret. Separate from any Google sign-in keys.
    // The account is connected in the admin (Settings, Google Meet). Empty: no links are made.
    'google_meet' => [
        'client_id' => env('GOOGLE_MEET_CLIENT_ID'),
        'client_secret' => env('GOOGLE_MEET_CLIENT_SECRET'),
    ],

];
