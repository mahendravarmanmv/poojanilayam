<?php

namespace App\Services\Astrology;

use App\Models\DailyHoroscope;
use App\Models\ZodiacSign;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fills daily_horoscopes from the AstroLogics API (https://developers.astrologics.in), so the
 * Astrology page has readings without typing them in the admin panel.
 *
 * - Runs from the scheduler, never during a page view: visitors only ever read our own table.
 * - Only adds readings that are missing. A row that already exists (written or edited in the
 *   admin panel, published or draft) is never changed, so the admin panel stays the override.
 * - One call per date returns all 12 signs (5 credits), and a date that is already complete
 *   is skipped without a call, so a normal day costs 5 of the 3,000 free monthly credits.
 * - Switched off until ASTROLOGICS_API_KEY is set.
 */
class AstrologicsHoroscopeImporter
{
    /** API life-area keys mapped to our columns. AstroLogics has no "family" area. */
    private const AREA_MAP = [
        'love' => 'love',
        'career' => 'career',
        'money' => 'finance',
        'finance' => 'finance',
        'health' => 'health',
        'family' => 'family',
    ];

    public static function configured(): bool
    {
        return filled(config('services.astrologics.key'));
    }

    /**
     * Import today and the following days. Returns how many readings were added.
     */
    public function importUpcoming(?int $days = null): int
    {
        $days = max(1, min(14, $days ?? (int) config('services.astrologics.days', 7)));

        $added = 0;
        for ($i = 0; $i < $days; $i++) {
            $added += $this->importDate(AstrologyPageContent::today()->addDays($i));
        }

        return $added;
    }

    /**
     * Import the 12 readings for one date. Returns how many readings were added.
     */
    public function importDate(CarbonInterface $date): int
    {
        if (! self::configured() || ! Schema::hasTable('daily_horoscopes')) {
            return 0;
        }

        $signs = ZodiacSign::query()->get(['id', 'slug'])->keyBy(fn (ZodiacSign $sign) => strtolower($sign->slug));
        if ($signs->isEmpty()) {
            return 0;
        }

        $existing = DailyHoroscope::query()
            ->whereDate('horoscope_date', $date)
            ->pluck('zodiac_sign_id')
            ->all();

        // Every sign already has a reading for this date: nothing to fetch.
        if ($signs->pluck('id')->diff($existing)->isEmpty()) {
            return 0;
        }

        $readings = $this->fetch($date);
        $added = 0;

        foreach ($readings as $reading) {
            $sign = $signs->get(strtolower((string) Arr::get($reading, 'sign')));
            if (! $sign || in_array($sign->id, $existing, true)) {
                continue;
            }

            $row = $this->toRow($reading);
            if ($row === null) {
                continue;
            }

            // firstOrCreate on the unique (sign, date) key: an admin save that lands
            // between our check and this insert still wins.
            $horoscope = DailyHoroscope::query()->firstOrCreate(
                ['zodiac_sign_id' => $sign->id, 'horoscope_date' => $date->toDateString()],
                $row + ['status' => 'published'],
            );

            if ($horoscope->wasRecentlyCreated) {
                $existing[] = $sign->id;
                $added++;
            }
        }

        return $added;
    }

    /**
     * All 12 sign readings for a date, or [] when the API cannot be reached.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetch(CarbonInterface $date): array
    {
        try {
            $response = Http::baseUrl(rtrim((string) config('services.astrologics.base_url'), '/'))
                ->withToken(trim((string) config('services.astrologics.key')))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(20)
                ->retry(2, 1000, throw: false)
                ->get('/v1/horoscope', [
                    'period' => 'daily',
                    'date' => $date->toDateString(),
                    'lang' => config('services.astrologics.lang', 'en'),
                ]);
        } catch (Throwable $e) {
            Log::warning('AstroLogics horoscope request failed.', ['date' => $date->toDateString(), 'error' => $e->getMessage()]);

            return [];
        }

        if (! $response->successful()) {
            // Never log the key; the body holds only the API's error message.
            Log::warning('AstroLogics horoscope request was refused.', [
                'date' => $date->toDateString(),
                'status' => $response->status(),
                'error' => Str::limit((string) $response->body(), 300),
            ]);

            return [];
        }

        $signs = $response->json('data.signs');

        return is_array($signs) ? array_values(array_filter($signs, 'is_array')) : [];
    }

    /**
     * Map one API reading to daily_horoscopes columns, or null when it has no text.
     *
     * @param  array<string, mixed>  $reading
     * @return array<string, mixed>|null
     */
    private function toRow(array $reading): ?array
    {
        $text = $this->text(Arr::get($reading, 'reading'));
        if ($text === '') {
            return null;
        }

        // The first sentence is the card line and the reading page's headline, so the
        // overview below it starts from the second sentence instead of repeating it.
        [$first, $rest] = array_pad(preg_split('/(?<=[.!?\x{0964}])\s+/u', $text, 2), 2, '');
        $summary = Str::limit($first, 290, '…', preserveWords: true);

        $row = [
            'summary' => $summary,
            'overview' => $summary === $first ? (trim($rest) ?: null) : $text,
            'rating' => $this->rating(Arr::get($reading, 'scores')),
            'lucky_number' => $this->short(Arr::get($reading, 'lucky.number'), 30),
            'lucky_color' => $this->short(Arr::get($reading, 'lucky.color'), 60),
            'lucky_time' => $this->short(Arr::get($reading, 'lucky.time'), 60),
        ];

        $notes = Arr::get($reading, 'score_notes');
        if (is_array($notes)) {
            foreach ($notes as $area => $note) {
                $column = self::AREA_MAP[strtolower((string) $area)] ?? null;
                $note = $this->text(is_array($note) ? ($note['note'] ?? $note['text'] ?? null) : $note);
                if ($column && $note !== '' && empty($row[$column])) {
                    $row[$column] = $this->areaLine($column, $note);
                }
            }
        }

        return $row;
    }

    /**
     * The API rates each area with a one or two word label ("Strong", "Favourable", "Steady",
     * "Mixed", "Take care"). Turn the label into a short line for the life-area card.
     * Longer notes are already sentences and are kept as they are.
     */
    private function areaLine(string $column, string $note): string
    {
        if (str_word_count($note) > 3) {
            return $note;
        }

        $area = ['finance' => 'money matters', 'family' => 'family'][$column] ?? $column;

        return match (strtolower($note)) {
            'strong' => "A strong day for {$area}. Make the most of it.",
            'favourable', 'favorable' => "Favourable for {$area} today. A good time to move ahead.",
            'steady' => "Steady for {$area} today. Keep a calm, even pace.",
            'mixed' => "Mixed signs for {$area} today. Go gently and avoid rushing.",
            'take care' => "Take care with {$area} today. Be patient and avoid big decisions.",
            default => Str::ucfirst($note)." for {$area} today.",
        };
    }

    /**
     * Average of the 0 to 100 life-area scores as a star rating in half steps.
     * The API's scores sit around 35 to 70 (its "Take care" to "Strong" bands), so they are
     * spread over 2 to 5 stars: 35 = 2, 45 = 3, 55 = 4, 65 and above = 5.
     */
    private function rating(mixed $scores): ?float
    {
        if (! is_array($scores)) {
            return null;
        }

        $values = array_filter($scores, fn ($value) => is_numeric($value));
        if ($values === []) {
            return null;
        }

        $average = array_sum($values) / count($values);

        $stars = 2 + ($average - 35) / 10;

        return max(2.0, min(5.0, round($stars * 2) / 2));
    }

    private function short(mixed $value, int $max): ?string
    {
        if (is_array($value)) {
            $value = implode(', ', array_filter(array_map(fn ($item) => is_scalar($item) ? (string) $item : '', $value)));
        }

        $value = $this->text($value);

        return $value === '' ? null : Str::limit($value, $max - 1, '…');
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? trim(strip_tags((string) $value)) : '';
    }
}
