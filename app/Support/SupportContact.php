<?php

namespace App\Support;

use App\Http\Controllers\Web\SupportController;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Pooja Go support contact details, in one place.
 *
 * The admin's "contact" settings (system_settings, group "contact") stay the source; the
 * support inbox (config mail.support_address, MAIL_SUPPORT_ADDRESS) fills in a missing email.
 * Used by email footers and Reply-To, the Contact page, the site footer and the policy pages.
 */
class SupportContact
{
    public const DEFAULT_SUPPORT_ADDRESS = 'info@poojago.com';

    private const CACHE_KEY = 'support.contact';

    /**
     * The admin's public contact settings that are filled in (phone, email, hours, address).
     * Cached for 10 minutes so the footer doesn't add a query to every page.
     *
     * @return array<string, string>
     */
    public static function settings(): array
    {
        return Cache::remember(self::CACHE_KEY, 600, function () {
            try {
                return SystemSetting::query()
                    ->where('group', 'contact')
                    ->where('is_public', true)
                    ->where('is_active', true)
                    ->pluck('value', 'key')
                    ->only(['phone', 'email', 'hours', 'address'])
                    ->map(fn ($value) => is_string($value) ? trim($value) : $value)
                    ->filter()
                    ->all();
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * Contact settings with the support email always present (admin email, else the support inbox).
     *
     * @return array<string, string>
     */
    public static function withEmail(): array
    {
        $settings = self::settings();
        $settings['email'] = SafeMail::cleanAddress($settings['email'] ?? null) ?? self::supportAddress();

        return $settings;
    }

    /** @return array{phone: string, email: string} */
    public static function details(): array
    {
        $settings = self::withEmail();

        return [
            'phone' => (string) ($settings['phone'] ?? SupportController::SUPPORT_PHONE),
            'email' => $settings['email'],
        ];
    }

    /** The support inbox (MAIL_SUPPORT_ADDRESS, default info@poojago.com). */
    public static function supportAddress(): string
    {
        return SafeMail::cleanAddress(config('mail.support_address')) ?? self::DEFAULT_SUPPORT_ADDRESS;
    }

    /**
     * Reply-To for customer emails: MAIL_REPLY_TO_ADDRESS, else the support inbox.
     *
     * @return array{address: string, name: ?string}
     */
    public static function replyTo(): array
    {
        $name = config('mail.customer_reply_to.name');

        return [
            'address' => SafeMail::cleanAddress(config('mail.customer_reply_to.address')) ?? self::supportAddress(),
            'name' => is_string($name) && trim($name) !== '' ? trim($name) : null,
        ];
    }
}
