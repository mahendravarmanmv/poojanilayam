<?php

namespace App\Support;

use App\Models\Pooja;
use App\Models\PujariService;

/** How long a pooja takes. Only its priests know: each one sets their own time. */
class PoojaTime
{
    /** 45 -> "45 mins", 90 -> "1 hr 30 mins", 120 -> "2 hrs". */
    public static function label(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? $hours . ($hours === 1 ? ' hr' : ' hrs') : '') . ($rest || ! $hours ? ' ' . $rest . ' mins' : ''));
    }

    /** "2 hrs", or "1 hr 30 mins to 2 hrs" when its priests differ. Null while no priest on the website offers it. */
    public static function of(?Pooja $pooja): ?string
    {
        $times = self::minutes($pooja);

        return $times ? implode(' to ', array_map([self::class, 'label'], array_unique([min($times), max($times)]))) : null;
    }

    /** Whether the time depends on the priest. */
    public static function varies(Pooja $pooja): bool
    {
        return count(array_unique(self::minutes($pooja))) > 1;
    }

    /** What a booking with this priest takes. */
    public static function service(PujariService $service): int
    {
        return max(5, (int) ($service->duration_minutes ?: 60));
    }

    /** @return array<int, int> */
    private static function minutes(?Pooja $pooja): array
    {
        return $pooja ? $pooja->priestServices->map(fn (PujariService $service) => self::service($service))->all() : [];
    }
}
