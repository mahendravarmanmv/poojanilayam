<?php

namespace App\Support;

/**
 * "Continue with Google" is switched on only when GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set in .env,
 * so a site without Google credentials never shows a button that cannot work.
 */
class GoogleSignIn
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }
}
