<?php

namespace App\Services\Priests;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Wording, labels and SEO data shared by a priest's two public pages: the profile
 * in the priest directory (/priests/{slug}) and the personal page (/karthiksharma).
 *
 * Both show the same priest, so search engines are pointed at one address: the
 * personal page when there is one, otherwise the profile.
 */
class PriestProfilePage
{
    /** Titles in front of a name, left out of initials and "Book ..." buttons. */
    private const HONORIFICS = ['sri', 'shri', 'sree', 'pandit', 'pt', 'acharya'];

    /** View data built from the mapped priest, the services and the next open slot. */
    public static function viewData(array $priest, Collection $services, ?array $nextSlot, ?string $handle): array
    {
        $fromPrice = $services->min('price');
        $profileUrl = route('priest.show', ['slug' => $priest['slug']]);
        $personalUrl = $handle ? route('priest.page', ['handle' => $handle]) : null;
        $photo = self::imageUrl($priest['image']);

        return [
            'fromPrice' => $fromPrice,
            'photo' => $photo,
            'profileUrl' => $profileUrl,
            'personalUrl' => $personalUrl,
            'bookUrl' => route('priest.book', ['slug' => $priest['slug']]),
            'firstName' => trim(preg_replace('/^(sri|shri|sree|pandit|pt\.?|acharya)\s+/i', '', $priest['name'])) ?: $priest['name'],
            'initials' => self::initials($priest['name']),
            'nextLabel' => $nextSlot ? self::slotLabel($nextSlot) : null,
            'lead' => self::lead($priest),
            'stats' => self::stats($priest, $services),
        ] + self::seo($priest, $services, $fromPrice, $photo, $personalUrl ?? $profileUrl);
    }

    public static function money($value): string
    {
        return '₹' . number_format((float) $value, (float) $value == floor((float) $value) ? 0 : 2);
    }

    public static function starClass(float $value, int $i): string
    {
        return $value >= $i ? 'bi-star-fill' : ($value >= $i - 0.5 ? 'bi-star-half' : 'bi-star');
    }

    public static function imageUrl(?string $path): ?string
    {
        return $path ? (filter_var($path, FILTER_VALIDATE_URL) ? $path : asset($path)) : null;
    }

    /** Neighbouring days with the same hours become one line: [['Monday – Saturday', '6:00 AM - 12:00 PM'], ...]. */
    public static function groupHours(array $weeklyHours): array
    {
        $week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $groups = [];

        foreach ($weeklyHours as [$day, $hours]) {
            $last = array_key_last($groups);
            $follows = $last !== null
                && $groups[$last]['hours'] === $hours
                && array_search($day, $week, true) === array_search($groups[$last]['to'], $week, true) + 1;

            if ($follows) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'hours' => $hours];
            }
        }

        return array_map(fn ($g) => [
            match (true) {
                $g['from'] === 'Monday' && $g['to'] === 'Sunday' => 'Every day',
                $g['from'] === $g['to'] => $g['from'],
                default => $g['from'] . ' – ' . $g['to'],
            },
            $g['hours'],
        ], $groups);
    }

    /** Initials for priests without a photo ("Sri Narasimha Shastry" -> "NS"), same rule as the listing. */
    private static function initials(string $name): string
    {
        $words = array_values(array_filter(
            preg_split('/\s+/', trim($name)),
            fn ($w) => $w !== '' && !in_array(mb_strtolower(rtrim($w, '.')), self::HONORIFICS, true)
        ));

        return implode('', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 2)))
            ?: mb_strtoupper(mb_substr($name, 0, 1));
    }

    private static function slotLabel(array $slot): string
    {
        $date = Carbon::parse($slot['date_value']);
        $today = PriestSlotService::today();

        $day = match (true) {
            $date->isSameDay($today) => 'Today',
            $date->isSameDay($today->copy()->addDay()) => 'Tomorrow',
            default => $date->format('D, d M'),
        };

        return $day . ' · ' . $slot['start_label'];
    }

    private static function lead(array $priest): string
    {
        return $priest['bio'] !== ''
            ? Str::limit(preg_replace('/\s+/', ' ', $priest['bio']), 170)
            : 'A verified Vedic priest on Pooja Go' . ($priest['specializations'] ? ', performing ' . implode(', ', array_slice($priest['specializations'], 0, 2)) : '') . ' with the full sankalpam in your name and gotram.';
    }

    private static function stats(array $priest, Collection $services): array
    {
        return array_values(array_filter([
            $priest['experience_years'] !== null ? ['bi-award', $priest['experience_years'] . '+', 'Years of practice'] : null,
            ['bi-flower1', (string) $services->count(), Str::plural('Service', $services->count()) . ' offered'],
            $priest['languages'] ? ['bi-translate', (string) count($priest['languages']), Str::plural('Language', count($priest['languages']))] : null,
            $priest['reviews'] > 0
                ? ['bi-star-fill', number_format($priest['rating_value'], 1), $priest['reviews'] . ' ' . Str::plural('review', $priest['reviews'])]
                : ['bi-patch-check', 'Verified', 'Background checked'],
        ]));
    }

    /** Unique title and description, the one address for search engines, and ProfilePage JSON-LD. */
    private static function seo(array $priest, Collection $services, $fromPrice, ?string $photo, string $url): array
    {
        $location = $priest['location'] !== '' ? $priest['location'] : null;

        $title = $priest['name'] . ($priest['specializations'] ? ' – ' . $priest['specializations'][0] . ' Priest' : ' – Vedic Priest') . ($location ? ' in ' . $location : '') . ' | Pooja Go';

        $description = Str::limit(trim(implode(' ', array_filter([
            'Book ' . $priest['name'] . ', a verified Vedic priest on Pooja Go.',
            $priest['experience'] ? $priest['experience'] . ' of experience.' : null,
            $priest['specializations'] ? 'Performs ' . implode(', ', array_slice($priest['specializations'], 0, 3)) . '.' : null,
            $priest['languages'] ? 'Speaks ' . implode(', ', array_slice($priest['languages'], 0, 4)) . '.' : null,
            $fromPrice ? 'Services from ' . self::money($fromPrice) . '.' : null,
            'See reviews and open dates.',
        ]))), 158, '…');

        $person = array_filter([
            '@type' => 'Person',
            '@id' => $url . '#priest',
            'name' => $priest['name'],
            'url' => $url,
            'image' => $photo,
            'description' => $priest['bio'] !== '' ? Str::limit(strip_tags($priest['bio']), 500) : $description,
            'jobTitle' => 'Hindu Priest',
            'knowsAbout' => $priest['specializations'] ?: null,
            'knowsLanguage' => $priest['languages'] ?: null,
            'homeLocation' => $location ? ['@type' => 'Place', 'name' => $location] : null,
            'makesOffer' => $services->isNotEmpty() ? $services->map(fn ($s) => [
                '@type' => 'Offer',
                'name' => $s['name'],
                'price' => number_format($s['price'], 2, '.', ''),
                'priceCurrency' => 'INR',
                'url' => route('priest.book', ['slug' => $priest['slug'], 'service' => $s['id']]),
            ])->all() : null,
            'aggregateRating' => $priest['reviews'] > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format($priest['rating_value'], 1),
                'reviewCount' => $priest['reviews'],
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
        ]);

        return [
            'seoUrl' => $url,
            'seoTitle' => $title,
            'seoDescription' => $description,
            'seoImage' => $photo ?: asset('images/logo.png'),
            'structured' => [
                '@context' => 'https://schema.org',
                '@graph' => [[
                    '@type' => 'ProfilePage',
                    '@id' => $url,
                    'url' => $url,
                    'name' => $title,
                    'description' => $description,
                    'mainEntity' => $person,
                ]],
            ],
        ];
    }
}
