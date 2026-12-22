<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DailyHoroscope;
use App\Models\ZodiacSign;
use App\Services\Astrology\AstrologyPageContent;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AstrologyController extends Controller
{
    /**
     * Daily horoscope page. ?date= picks the day, ?from= the first day of the 7-day strip.
     */
    public function index(Request $request, AstrologyPageContent $content): View
    {
        [$selected, $from] = $this->dates($request);

        $days = collect(range(0, 6))->map(fn (int $i) => $from->copy()->addDays($i));

        $signs = $this->signs();
        $horoscopes = $this->horoscopesFor($selected, $signs);

        $publishedDays = $this->hasHoroscopeTables()
            ? DailyHoroscope::query()
                ->published()
                ->whereBetween('horoscope_date', [$from->toDateString(), $from->copy()->addDays(6)->toDateString()])
                ->distinct()
                ->pluck('horoscope_date')
                ->map(fn ($date) => Carbon::parse($date)->toDateString())
                ->all()
            : [];

        return view('frontend.astrology.index', [
            'content' => $content,
            'selected' => $selected,
            'from' => $from,
            'days' => $days,
            'signs' => $signs,
            'horoscopes' => $horoscopes,
            'publishedDays' => $publishedDays,
            'today' => AstrologyPageContent::today(),
        ]);
    }

    /**
     * One sign's full reading (?sign=aries&date=YYYY-MM-DD).
     * Without a known sign this keeps showing the original horoscope service page.
     */
    public function horoscope(Request $request, AstrologyPageContent $content): View
    {
        $signs = $this->signs();
        $sign = $signs->firstWhere('slug', strtolower((string) $request->query('sign')));

        if (! $sign) {
            return view('frontend.astrology.horoscope');
        }

        [$selected] = $this->dates($request);

        $horoscope = $this->hasHoroscopeTables()
            ? DailyHoroscope::query()
                ->published()
                ->where('zodiac_sign_id', $sign->id)
                ->whereDate('horoscope_date', $selected)
                ->first()
            : null;

        return view('frontend.astrology.sign', [
            'content' => $content,
            'sign' => $sign,
            'signs' => $signs,
            'selected' => $selected,
            'horoscope' => $horoscope,
            'areas' => DailyHoroscope::AREAS,
            'today' => AstrologyPageContent::today(),
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon} selected day and first day of the strip */
    private function dates(Request $request): array
    {
        $parse = function ($value): ?Carbon {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return null;
            }

            try {
                $date = Carbon::createFromFormat('!Y-m-d', $value);
            } catch (\Throwable) {
                return null;
            }

            // Reject dates that do not exist (2026-02-30 would otherwise roll over to 2 March)
            return $date->format('Y-m-d') === $value ? $date : null;
        };

        $today = AstrologyPageContent::today();
        $selected = $parse($request->query('date')) ?? $today;
        $from = $parse($request->query('from')) ?? $today->copy();

        // Keep the selected day visible inside the strip
        if ($selected->lt($from) || $selected->gt($from->copy()->addDays(6))) {
            $from = $selected->copy();
        }

        return [$selected, $from];
    }

    private function signs(): Collection
    {
        if (! Schema::hasTable('zodiac_signs')) {
            return collect();
        }

        return ZodiacSign::query()->active()->ordered()->get();
    }

    private function horoscopesFor(Carbon $date, Collection $signs): Collection
    {
        if ($signs->isEmpty() || ! $this->hasHoroscopeTables()) {
            return collect();
        }

        return DailyHoroscope::query()
            ->published()
            ->whereDate('horoscope_date', $date)
            ->whereIn('zodiac_sign_id', $signs->pluck('id'))
            ->get()
            ->keyBy('zodiac_sign_id');
    }

    private function hasHoroscopeTables(): bool
    {
        return Schema::hasTable('daily_horoscopes');
    }
}
