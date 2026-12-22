<?php

namespace App\Services\Astrology;

use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Texts and hero image of the Astrology page, edited in the admin panel
 * (system_settings, group "astrology"). Every value has a default, so the page
 * reads as before until an admin saves something.
 */
class AstrologyPageContent
{
    public const GROUP = 'astrology';

    /** Horoscope days follow the Indian calendar day, whatever the server's timezone is. */
    public const TIMEZONE = 'Asia/Kolkata';

    public const DEFAULTS = [
        'astrology.hero_eyebrow' => 'Indian Horoscope',
        'astrology.hero_title' => 'Daily Horoscope',
        'astrology.hero_subtitle' => 'Get your daily predictions based on Vedic astrology. Explore insights for love, career, finance, health, family and more.',
        'astrology.hero_button_text' => "View Today's Horoscope",
        'astrology.hero_image' => 'images/astrology-hero.webp',
        'astrology.section_title' => "Today's Horoscope",
        'astrology.empty_message' => 'The horoscope for this date will be published soon. Please check back later or choose another date.',
        'astrology.cta_eyebrow' => 'Get Deeper Guidance',
        'astrology.cta_title' => 'Connect with Expert Astrologers',
        'astrology.cta_text' => "Get personalized solutions for your life's questions through video, audio or chat consultations.",
        'astrology.cta_button_text' => 'Find an Astrologer',
    ];

    private ?array $values = null;

    /**
     * Today's date in India, as a midnight date in the app timezone, so it compares
     * cleanly with the ?date= values parsed from the URL.
     */
    public static function today(): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', now(self::TIMEZONE)->toDateString());
    }

    /** Value for a short key such as "hero_title". */
    public function get(string $key): string
    {
        return (string) ($this->all()['astrology.' . $key] ?? '');
    }

    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $values = self::DEFAULTS;

        if (Schema::hasTable('system_settings')) {
            $rows = SystemSetting::query()
                ->where('group', self::GROUP)
                ->where('is_active', true)
                ->whereIn('key', array_keys(self::DEFAULTS))
                ->pluck('value', 'key');

            foreach ($rows as $key => $value) {
                if (trim((string) $value) !== '') {
                    $values[$key] = $value;
                }
            }
        }

        return $this->values = $values;
    }
}
