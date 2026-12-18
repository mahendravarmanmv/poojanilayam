<?php

namespace App\Support;

/**
 * Business details for the policy pages (Terms, Privacy, Refund, Shipping, Disclaimer).
 *
 * Values come from config/legal.php. These defaults are merged underneath, so the
 * pages still render (with placeholders) when that file is missing on a server or
 * the server's cached config (bootstrap/cache/config.php) was built before it existed.
 */
class LegalDetails
{
    public const DEFAULTS = [
        'last_updated' => '2026-12-14',
        'brand' => 'Pooja Go',
        'website' => 'poojago.com',
        'entity_name' => '[Legal Entity Name]',
        'registered_address' => '[Registered Address]',
        'gstin' => '[GSTIN, if registered]',
        'jurisdiction_city' => '[City, State]',
        'grievance_officer' => [
            'name' => '[Grievance Officer Name]',
            'designation' => '[Designation]',
            'email' => SupportContact::DEFAULT_SUPPORT_ADDRESS,
            'phone' => '[Grievance Officer Phone]',
        ],
        'privacy_email' => SupportContact::DEFAULT_SUPPORT_ADDRESS,
    ];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $configured = config('legal');

        if (! is_array($configured)) {
            return self::DEFAULTS;
        }

        // Blank values fall back too, so a half-filled config never shows an empty line.
        $clean = static fn (array $values): array => array_filter($values, static fn ($v) => $v !== null && $v !== '');
        $merged = array_replace(self::DEFAULTS, $clean($configured));
        $merged['grievance_officer'] = array_replace(
            self::DEFAULTS['grievance_officer'],
            is_array($configured['grievance_officer'] ?? null) ? $clean($configured['grievance_officer']) : [],
        );

        return $merged;
    }
}
