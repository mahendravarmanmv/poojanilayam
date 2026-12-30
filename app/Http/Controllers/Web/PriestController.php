<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PriestPageLink;
use App\Models\PriestWishlistItem;
use App\Models\PujariProfile;
use App\Models\PujariService;
use App\Models\Review;
use App\Models\Tax;
use App\Services\Priests\PriestOffers;
use App\Services\Priests\PriestProfilePage;
use App\Services\Priests\PriestReviewEligibility;
use App\Services\Priests\PriestSlotService;
use App\Services\Priests\PriestsPageContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PriestController extends Controller
{
    /**
     * Location filter on /priests is switched off for now (owner, 2026-12-12).
     * Set to true to bring the dropdown back; while false a ?location= param is ignored.
     */
    private const LOCATION_FILTER_ENABLED = false;

    /** Published review rules, shared by the rating average, the count and the review list. */
    private static function publishedReviews($query)
    {
        return $query
            ->where('customer_visible', true)
            ->whereNotNull('published_at')
            ->whereNull('hidden_at')
            ->whereIn('status', ['approved', 'published']);
    }

    private function baseQuery()
    {
        return PujariProfile::query()
            ->withAvg(['reviews as published_rating' => fn ($query) => self::publishedReviews($query)], 'rating')
            ->withCount(['reviews as published_reviews_count' => fn ($query) => self::publishedReviews($query)])
            ->where('is_active', true)
            ->where('profile_status', '!=', 'incomplete')
            ->where('verification_status', 'approved')
            ->with([
                'user.profile',
                'languages.language',
                'experiences',
                'templeAssignments' => fn ($query) => $query
                    ->where('status', 'active')
                    ->with([
                        'temple.profile.address.city',
                        'temple.profile.address.state',
                        'temple.profile.address.country',
                    ]),
                'availabilities' => fn ($query) => $query
                    ->orderBy('availability_date')
                    ->orderBy('day_of_week')
                    ->orderBy('start_time'),
            ]);
    }

    public function index(Request $request): View
    {
        // Fetch public profiles using the existing visibility rules.
        $allPriests = $this->baseQuery()
            ->orderByDesc('experience_years')
            ->orderBy('display_name')
            ->get()
            ->map(fn (PujariProfile $priest) => $this->mapCard($priest))
            ->values();

        // Build filter options from all available public profiles.
        $locations = $allPriests
            ->pluck('location')
            ->filter(fn ($value) => filled($value))
            ->unique()
            ->sort()
            ->values();

        $specializations = $allPriests
            ->flatMap(fn ($priest) => $priest['specializations'])
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $languages = $allPriests
            ->flatMap(fn ($priest) => $priest['languages'])
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // Apply search and filters.
        $filteredPriests = $allPriests
            ->filter(function ($priest) use ($request) {
                $search = mb_strtolower(trim((string) $request->input('search', '')));
                $location = self::LOCATION_FILTER_ENABLED ? trim((string) $request->input('location', '')) : '';
                $specialization = trim((string) $request->input('specialization', ''));
                $language = trim((string) $request->input('language', ''));

                if ($search !== '' && ! str_contains(mb_strtolower($priest['search_text'] ?? $priest['name']), $search)) {
                    return false;
                }

                if ($location !== '' && mb_strtolower($priest['location']) !== mb_strtolower($location)) {
                    return false;
                }

                if ($specialization !== '' && ! in_array(mb_strtolower($specialization), array_map('mb_strtolower', $priest['specializations']), true)) {
                    return false;
                }

                if ($language !== '' && ! in_array(mb_strtolower($language), array_map('mb_strtolower', $priest['languages']), true)) {
                    return false;
                }

                return true;
            })
            ->values();

        // Priests this customer saved with the heart; ?saved=1 lists only those.
        $savedIds = $this->savedIds($request);
        $showSaved = $request->boolean('saved') && $request->user();

        if ($showSaved) {
            $filteredPriests = $filteredPriests->filter(fn ($priest) => in_array($priest['id'], $savedIds, true))->values();
        }

        $totalPriests = $filteredPriests->count();

        // Paginate the filtered results while preserving query parameters (two rows of four cards).
        $perPage = 8;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $priests = new LengthAwarePaginator(
            $filteredPriests->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $totalPriests,
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        return view('frontend.priests.index', [
            'priests' => $priests,
            'totalPriests' => $totalPriests,
            'locations' => $locations,
            'locationFilter' => self::LOCATION_FILTER_ENABLED,
            'specializations' => $specializations,
            'languages' => $languages,
            'content' => app(PriestsPageContent::class),
            'savedIds' => $savedIds,
            'showSaved' => (bool) $showSaved,
        ]);
    }

    public function show(Request $request, string $slug, PriestSlotService $slotService, PriestReviewEligibility $eligibility): View|RedirectResponse
    {
        $priest = $this->findPublicPriest($slug);

        if ($redirect = $this->redirectToCanonical($priest, $slug, 'priest.show')) {
            return $redirect;
        }

        $data = $this->publicPageData($priest, $slotService, PriestPageLink::handleFor($priest));

        // Review form state for the signed-in customer.
        $customerProfile = $request->user()?->customerProfile;
        $alreadyReviewed = $customerProfile && Review::query()
            ->where('customer_profile_id', $customerProfile->id)
            ->where('reviewable_type', PujariProfile::class)
            ->where('reviewable_id', $priest->id)
            ->exists();

        return view('frontend.priests.show', $data + [
            'hasCustomerProfile' => (bool) $customerProfile,
            'alreadyReviewed' => $alreadyReviewed,
            // Only customers who booked this priest get the review form.
            'hasBooked' => $customerProfile && ! $alreadyReviewed && $eligibility->hasBooked($request->user(), $customerProfile, $priest),
            'isSaved' => in_array($priest->id, $this->savedIds($request), true),
            'related' => $this->relatedPriests($priest, $data['priest']['specializations'], $request),
        ]);
    }

    /**
     * The priest's personal page at a short address of their own, e.g. /karthiksharma.
     * An earlier address of the same priest, or other spelling (capitals, hyphens),
     * redirects to the current one. Priests who are not public give a normal 404.
     */
    public function page(Request $request, string $handle, PriestSlotService $slotService): View|RedirectResponse
    {
        // Priests approved since the last look get their address now, so a new page opens on the first try.
        $link = PriestPageLink::findByAddress($handle)
            ?? (PriestPageLink::createMissing() ? PriestPageLink::findByAddress($handle) : null);
        $priest = $link?->pujari_profile_id ? $this->baseQuery()->find($link->pujari_profile_id) : null;
        $current = $priest ? PriestPageLink::handleFor($priest) : null;

        if (!$current) {
            // Not a priest: show the same page as any other unknown address, also in Analytics.
            $request->setRouteResolver(fn () => null);
            abort(404);
        }

        if ($handle !== $current) {
            $query = $request->getQueryString();

            // 302: the admin can switch back to an earlier address, which browsers must not have cached.
            return redirect()->to(route('priest.page', ['handle' => $current]) . ($query ? '?' . $query : ''));
        }

        return view('frontend.priests.page', $this->publicPageData($priest, $slotService, $current));
    }

    /** What both public pages of a priest show: details, services, open dates, reviews and SEO. */
    private function publicPageData(PujariProfile $priest, PriestSlotService $slotService, ?string $handle): array
    {
        $profile = $this->mapProfile($priest);
        $services = $this->mapServices($priest);

        // Open dates for the shortest service: what a visitor can book soonest.
        $slots = $services->isNotEmpty()
            ? $slotService->slots($priest, (int) $services->min('duration'))
            : collect();
        $openDates = $slots->groupBy('date_value')->map->count();

        $upcoming = collect(range(0, 13))->map(function ($i) use ($openDates) {
            $day = PriestSlotService::today()->addDays($i);
            $iso = $day->toDateString();

            return [
                'date' => $iso,
                'dow' => $i === 0 ? 'Today' : $day->format('D'),
                'day' => $day->format('d'),
                'month' => $day->format('M'),
                'label' => $day->format('l, d F'),
                'slots' => (int) ($openDates[$iso] ?? 0),
            ];
        });

        $reviewModels = self::publishedReviews($priest->reviews())
            ->with('customerProfile.user')
            ->latest('published_at')
            ->get();

        $reviews = $reviewModels->map(function (Review $review) {
            $name = trim((string) ($review->customerProfile?->user?->name ?: 'Devotee'));

            return [
                'name' => $name,
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'date' => $review->published_at?->timezone('Asia/Kolkata')->format('d M Y'),
                'date_iso' => $review->published_at?->timezone('Asia/Kolkata')->toDateString(),
                'rating' => (int) $review->rating,
                'title' => $review->title,
                'text' => $review->review_text,
                'verified' => (bool) $review->is_verified,
            ];
        })->all();

        $ratingCounts = $reviewModels->countBy(fn ($review) => (int) $review->rating)->all();

        return [
            'priest' => $profile,
            'services' => $services,
            'nextSlot' => $slots->first(),
            'upcoming' => $upcoming,
            'weeklyHours' => $slotService->weeklyHours($priest),
            'reviews' => $reviews,
            'ratingCounts' => $ratingCounts,
            'taxNote' => $this->taxNote(),
        ] + PriestProfilePage::viewData($profile, $services, $slots->first(), $handle);
    }

    public function book(Request $request, string $slug, PriestSlotService $slotService): View|RedirectResponse
    {
        $priest = $this->findPublicPriest($slug);

        if ($redirect = $this->redirectToCanonical($priest, $slug, 'priest.book')) {
            return $redirect;
        }

        $profile = $this->mapProfile($priest);
        $services = $this->mapServices($priest);

        // One booked-range lookup, then free slots per service length, kept compact for the page:
        // { serviceId: { "2026-12-15": [[availabilityId, "06:00", "07:30"], ...] } }
        $booked = $slotService->bookedRanges($priest, null, (int) $request->session()->get(PriestBookingController::HOLD_SESSION_KEY) ?: null);
        $serviceSlots = $services->mapWithKeys(fn ($service) => [
            $service['id'] => $slotService->slots($priest, $service['duration'], $booked)
                ->groupBy('date_value')
                ->map(fn ($day) => $day->map(fn ($slot) => [$slot['availability_id'], substr($slot['start_time'], 0, 5), substr($slot['end_time'], 0, 5)])->values())
                ->all(),
        ])->all();

        $requested = (int) old('service_choice', $request->query('service'));
        $selectedService = $services->firstWhere('id', $requested) ?? $services->first();

        return view('frontend.priests.book', [
            'priest' => $profile,
            'services' => $services,
            'selectedService' => $selectedService,
            'selectedPackage' => (int) $request->query('package'),
            // Sent here from a pooja page without choosing a priest.
            'assigned' => $request->boolean('assigned'),
            'poojaUrl' => $selectedService && $selectedService['pooja_slug'] ? route('pooja.show', ['slug' => $selectedService['pooja_slug'], 'date' => $request->query('date')]) : null,
            'serviceSlots' => $serviceSlots,
            'taxes' => $this->priestTaxes(),
            'today' => PriestSlotService::today(),
            'daysAhead' => PriestSlotService::DAYS_AHEAD,
            'prefill' => $this->prefill($request),
            'paymentStatus' => session('priest_booking_payment_status'),
        ]);
    }

    public function poojas(string $slug): View|RedirectResponse
    {
        $priest = $this->findPublicPriest($slug);

        if ($redirect = $this->redirectToCanonical($priest, $slug, 'priest.poojas')) {
            return $redirect;
        }

        // The current schema has no direct priest-to-pooja relationship.
        // Do not infer or fabricate Poojas as being performed by this priest.
        return view('frontend.priests.poojas', [
            'priest' => [
                'name' => $priest->display_name,
                'slug' => $priest->public_slug,
                'specialization' => $priest->experiences->pluck('title')->filter()->first() ?? 'Not specified',
                'rating' => '—',
                'reviews' => '—',
                'experience' => $this->formatExperience($priest->experience_years),
            ],
            'poojas' => collect(),
        ]);
    }

    private function findPublicPriest(string $slug): PujariProfile
    {
        return PujariProfile::findBySlugOrLegacy($this->baseQuery(), $slug) ?? abort(404);
    }

    /**
     * Old addresses (name with spaces, priest number, other letter case) get a
     * permanent redirect to the slug address, keeping any query string.
     */
    private function redirectToCanonical(PujariProfile $priest, string $slug, string $route): ?RedirectResponse
    {
        if (blank($priest->slug) || $priest->slug === $slug) {
            return null;
        }

        $url = route($route, ['slug' => $priest->slug]);
        $query = request()->getQueryString();

        return redirect()->to($query ? $url . '?' . $query : $url, 301);
    }

    private function savedIds(Request $request): array
    {
        return $request->user()
            ? PriestWishlistItem::query()->where('user_id', $request->user()->id)->pluck('pujari_profile_id')->map(fn ($id) => (int) $id)->all()
            : [];
    }

    private function mapCard(PujariProfile $priest): array
    {
        $profile = $priest->user?->profile;
        $address = $priest->templeAssignments->first()?->temple?->profile?->address;

        $languages = $priest->languages
            ->map(fn ($item) => $item->language?->name)
            ->filter()
            ->values()
            ->all();

        $specializations = $priest->experiences
            ->pluck('title')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $templeNames = $priest->templeAssignments
            ->map(fn ($item) => $item->temple?->name)
            ->filter()
            ->implode(' ');

        // Empty when unknown: the pages never print a "not specified" placeholder.
        $location = filled($priest->location) ? trim($priest->location) : $this->formatLocation($address);

        $searchText = implode(' ', array_filter([
            $priest->display_name,
            $priest->bio,
            $priest->experience_details,
            $priest->experiences->pluck('title')->implode(' '),
            $priest->experiences->pluck('description')->implode(' '),
            $priest->experiences->pluck('temple_or_organization')->implode(' '),
            implode(' ', $languages),
            implode(' ', $specializations),
            $templeNames,
            $location,
        ]));

        $today = PriestSlotService::today()->toDateString();

        return [
            'name' => $priest->display_name,
            'title' => $specializations[0] ?? 'Vedic Priest',
            'location' => $location,
            'experience' => $this->formatExperience($priest->experience_years),
            'experience_years' => $priest->experience_years,
            'languages' => $languages,
            'specializations' => $specializations,
            'rating' => $priest->published_rating !== null ? number_format((float) $priest->published_rating, 1) : '—',
            'rating_value' => (float) ($priest->published_rating ?? 0),
            'reviews' => (int) ($priest->published_reviews_count ?? 0),
            'image' => $profile?->profile_photo,
            'verified' => $priest->verification_status === 'approved',
            // Available = a weekly schedule, or a one-off open date that is still ahead.
            'available' => $priest->availabilities->contains(fn ($item) => $item->status === 'available'
                && ($item->availability_type === 'recurring' || $item->availability_date?->toDateString() >= $today)),
            'id' => $priest->id,
            'slug' => $priest->public_slug,
            'search_text' => mb_strtolower($searchText),
        ];
    }

    private function mapProfile(PujariProfile $priest): array
    {
        $temple = $priest->templeAssignments->first()?->temple;

        return array_merge($this->mapCard($priest), [
            'bio' => trim((string) $priest->bio),
            'experience_details' => trim((string) $priest->experience_details),
            'temple' => $temple?->name,
            'temple_slug' => $temple?->slug,
            'member_since' => $priest->created_at?->timezone('Asia/Kolkata')->format('Y'),
        ]);
    }

    /** Active services with price and length, cheapest-first order kept from admin sort order. */
    private function mapServices(PujariProfile $priest): Collection
    {
        return $priest->services()
            ->onWebsite()
            ->with(['packages', 'pooja:id,slug'])
            ->orderBy('sort_order')
            ->orderBy('service_name')
            ->get()
            ->map(fn (PujariService $service) => [
                'id' => $service->id,
                'name' => $service->service_name,
                'pooja_slug' => $service->pooja?->slug,
                'description' => trim((string) $service->description),
                'price' => round((float) $service->offers()->min(fn ($package) => $package->payable()), 2),
                'packages' => PriestOffers::packages($service)->all(),
                'duration' => max(5, (int) ($service->duration_minutes ?: 60)),
                'duration_label' => $this->formatDuration(max(5, (int) ($service->duration_minutes ?: 60))),
            ])
            ->values();
    }

    private function relatedPriests(PujariProfile $priest, array $specializations, Request $request): array
    {
        $saved = $this->savedIds($request);
        $wanted = array_map('mb_strtolower', $specializations);

        return $this->baseQuery()
            ->whereKeyNot($priest->id)
            ->orderByDesc('experience_years')
            ->limit(24)
            ->get()
            ->map(fn (PujariProfile $other) => $this->mapCard($other))
            ->sortByDesc(fn ($card) => count(array_intersect($wanted, array_map('mb_strtolower', $card['specializations']))))
            ->take(4)
            ->map(fn ($card) => $card + ['saved' => in_array($card['id'], $saved, true)])
            ->values()
            ->all();
    }

    private function priestTaxes(): Collection
    {
        return Tax::query()
            ->where('is_active', true)
            ->whereHas('modules', fn ($query) => $query->where('module', 'priests')->where('is_enabled', true))
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'percentage']);
    }

    private function taxNote(): string
    {
        $taxes = $this->priestTaxes();

        return $taxes->isEmpty()
            ? 'No extra taxes or hidden charges'
            : '+ ' . $taxes->map(fn ($tax) => $tax->name . ' ' . rtrim(rtrim(number_format((float) $tax->percentage, 2), '0'), '.') . '%')->implode(', ');
    }

    /** Devotee details already on the account: name, email, mobile and the default address. */
    private function prefill(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return [];
        }

        $profile = $user->profile;
        $address = $user->addresses()->with(['city', 'state'])->orderByDesc('is_default')->latest('id')->first();
        $nameParts = preg_split('/\s+/', trim((string) $user->name), 2);

        return array_filter([
            'first_name' => $profile?->first_name ?: ($nameParts[0] ?? null),
            'last_name' => $profile?->last_name ?: ($nameParts[1] ?? null),
            'email' => $user->email,
            'mobile' => preg_replace('/\D+/', '', (string) ($user->mobile ?? $address?->phone)) ? substr(preg_replace('/\D+/', '', (string) ($user->mobile ?? $address?->phone)), -10) : null,
            'address' => $address ? trim(implode(', ', array_filter([$address->address_line_1, $address->address_line_2, $address->landmark]))) : null,
            'city' => $address?->city?->name,
            'state' => $address?->state?->name,
            'pincode' => $address?->postal_code,
        ]);
    }

    private function formatLocation($address): string
    {
        if (! $address) {
            return '';
        }

        return collect([$address->city?->name, $address->state?->name])->filter()->implode(', ');
    }

    private function formatExperience(?int $years): string
    {
        return $years !== null ? $years . '+ Years' : '';
    }

    private function formatDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes . ' mins';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $hours . ' ' . ($hours === 1 ? 'hr' : 'hrs') . ($rest ? ' ' . $rest . ' mins' : '');
    }
}
