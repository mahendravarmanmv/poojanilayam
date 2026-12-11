<?php

namespace App\Services\Priests;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;

/**
 * Texts and hero image of the Priests listing page, edited in the admin panel
 * (system_settings, group "priests_page"). Every value has a default, so the page
 * reads well until an admin saves something. Keep the defaults in step with
 * AdminPriestsPageController::FIELDS in the admin app.
 */
class PriestsPageContent
{
    public const GROUP = 'priests_page';

    public const DEFAULTS = [
        'priests_page.hero_eyebrow' => 'Verified Priests',
        'priests_page.hero_title' => 'Find the right priest for',
        'priests_page.hero_highlight' => 'every sacred ritual',
        'priests_page.hero_subtitle' => 'Experienced pandits for poojas, homams and life ceremonies, in the language your family prays in.',
        'priests_page.hero_image' => 'images/home/priests/priest-4.webp',
        'priests_page.trust_1' => 'Verified profiles',
        'priests_page.trust_2' => 'Your language',
        'priests_page.trust_3' => 'Secure booking',
        'priests_page.list_eyebrow' => 'Our Pandits',
        'priests_page.list_title' => 'Book a trusted priest',
        'priests_page.empty_message' => "We couldn't find a priest matching your search. Try another language, location or specialization.",
        'priests_page.steps_eyebrow' => 'Simple Process',
        'priests_page.steps_title' => 'Book a priest with confidence',
        'priests_page.step_1_title' => 'Find your priest',
        'priests_page.step_1_text' => 'Search by language, location or specialization to find a suitable priest.',
        'priests_page.step_2_title' => 'Check availability',
        'priests_page.step_2_text' => 'Review the priest profile and choose an available booking option.',
        'priests_page.step_3_title' => 'Book your priest',
        'priests_page.step_3_text' => 'Share the ritual details and confirm your booking with secure payment.',
        'priests_page.cta_eyebrow' => 'Need guidance?',
        'priests_page.cta_title' => 'Not sure which priest suits your ritual?',
        'priests_page.cta_text' => 'Tell us the occasion, date and language, and our team will help you choose.',
        'priests_page.cta_button_text' => 'Talk to us',
    ];

    /** Keys an admin may leave empty on purpose (everything else falls back to its default). */
    public const OPTIONAL = ['priests_page.hero_highlight'];

    private ?array $values = null;

    /** Value for a short key such as "hero_title". */
    public function get(string $key): string
    {
        return (string) ($this->all()['priests_page.' . $key] ?? '');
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
                $value = trim((string) $value);
                if ($value !== '' || in_array($key, self::OPTIONAL, true)) {
                    $values[$key] = $value;
                }
            }
        }

        return $this->values = $values;
    }
}
