<?php

namespace App\Services\Priests;

use App\Models\Pooja;
use App\Models\PujariProfile;
use App\Models\PujariService;
use App\Models\PujariServicePackage;
use App\Models\Review;
use App\Http\Controllers\Web\PoojaController;
use App\Support\PoojaTime;
use Illuminate\Support\Collection;

/** The priests who perform a pooja of the central list, each with their own packages and prices. */
class PriestOffers
{
    /** Load these with poojas before asking for tiers(), so a list of poojas needs no query per pooja. */
    public const WITH = ['priestServices.packages', 'priestServices.pujariProfile'];

    /**
     * Every package of every priest, cheapest first, in the shape the pooja pages use for prices.
     * Empty when no public priest offers this pooja: then the pooja's own packages apply.
     */
    public static function tiers(Pooja $pooja): array
    {
        return $pooja->priestServices
            ->flatMap(fn (PujariService $service) => self::packages($service)->map(fn ($package) => $package + [
                'priest' => $service->pujariProfile->display_name,
                'url' => self::bookUrl($service, $package['id']),
            ]))
            ->sortBy('final')->values()->all();
    }

    /** One priest's packages of a service, in the priest's own order. */
    public static function packages(PujariService $service): Collection
    {
        return $service->offers()->map(function (PujariServicePackage $package) {
            $amount = (float) $package->price;
            $final = $package->payable();

            return [
                'id' => $package->id,
                'title' => $package->title,
                'description' => trim((string) $package->description),
                'includes_samagri' => (bool) $package->includes_samagri,
                'amount' => $amount,
                'final' => $final,
                'has_discount' => $final < $amount,
                'saving' => max(0.0, $amount - $final),
                'percent' => $final < $amount ? (int) round(($amount - $final) / $amount * 100) : 0,
                'currency_symbol' => '₹',
            ];
        })->values();
    }

    /** Cards for the pooja page: the most experienced priest first. */
    public static function priests(Pooja $pooja): array
    {
        $pooja->priestServices->loadMissing(['pujariProfile.user.profile', 'pujariProfile.languages.language']);

        $ratings = $pooja->priestServices->isEmpty() ? collect() : Review::query()
            ->where('reviewable_type', PujariProfile::class)->whereIn('reviewable_id', $pooja->priestServices->pluck('pujari_profile_id'))
            ->where(PoojaController::publishedReviewScope())
            ->groupBy('reviewable_id')->selectRaw('reviewable_id, AVG(rating) as average, COUNT(*) as total')->get()->keyBy('reviewable_id');

        return $pooja->priestServices
            ->sortByDesc(fn (PujariService $service) => (int) $service->pujariProfile->experience_years)
            ->map(fn (PujariService $service) => [
                'service_id' => $service->id,
                'name' => $service->pujariProfile->display_name,
                'rating' => round((float) ($ratings[$service->pujari_profile_id]->average ?? 0), 1),
                'reviews' => (int) ($ratings[$service->pujari_profile_id]->total ?? 0),
                'url' => route('priest.show', ['slug' => $service->pujariProfile->public_slug]),
                'photo' => PriestProfilePage::imageUrl($service->pujariProfile->user?->profile?->profile_photo),
                'initials' => PriestProfilePage::initials($service->pujariProfile->display_name),
                'experience' => $service->pujariProfile->experience_years,
                'location' => trim((string) $service->pujariProfile->location),
                'languages' => $service->pujariProfile->languages->map(fn ($item) => $item->language?->name)->filter()->implode(', '),
                'time' => PoojaTime::label(PoojaTime::service($service)),
                'packages' => self::packages($service)->map(fn ($package) => $package + ['url' => self::bookUrl($service, $package['id'])])->all(),
            ])->values()->all();
    }

    private static function bookUrl(PujariService $service, ?int $packageId): string
    {
        return route('priest.book', array_filter(['slug' => $service->pujariProfile->public_slug, 'service' => $service->id, 'package' => $packageId]));
    }
}
