<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pooja;
use App\Models\PujariService;
use App\Services\Priests\PriestSlotService;
use App\Support\PoojaTime;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Booking a pooja that priests offer at their own prices. The customer may choose a priest first, or leave it:
 * then the lowest-priced priest who is free at the chosen time is picked. Either way the priest's own
 * booking page follows, so the customer sees the name, the packages and the exact price before paying.
 */
class PoojaPriestController extends Controller
{
    public function __construct(private readonly PriestSlotService $slots)
    {
    }

    /** Open start times on one date, of the chosen priest or of all priests together, each with the lowest price at that time. */
    public function times(Request $request, string $slug): JsonResponse
    {
        [$pooja, $date, $serviceId] = $this->asked($request, $slug, true);
        $services = $this->services($pooja, $serviceId);

        $times = $this->open($services, $date)
            ->flatMap(fn ($entry) => $entry['slots']->map(fn ($slot) => $slot + ['price' => $this->lowestPrice($entry['service'])]))
            ->sortBy([['start_time', 'asc'], ['price', 'asc']])->unique('start_time')->values()
            ->map(fn ($slot) => ['value' => substr($slot['start_time'], 0, 5), 'label' => $slot['start_label'], 'price' => $slot['price']]);

        // Nothing on that day: the first later day (else the first day at all) with a free priest.
        $next = null;
        if ($times->isEmpty()) {
            $dates = $services->flatMap(fn ($service) => $this->slotsOf($service)->pluck('date_value'))->unique()->sort()->values();
            $next = $dates->first(fn ($day) => $day > $date) ?? $dates->first();
        }
        $label = fn (string $day) => Carbon::parse($day, PriestSlotService::TIMEZONE)->format('D, d M');

        return response()->json([
            'date' => $date, 'date_label' => $label($date), 'times' => $times,
            'next_date' => $next, 'next_date_label' => $next ? $label($next) : null,
        ]);
    }

    /** On to the priest's booking page: the chosen priest, or the lowest-priced one who is free. */
    public function choose(Request $request, string $slug): RedirectResponse
    {
        [$pooja, $date, $serviceId] = $this->asked($request, $slug);
        $time = (string) $request->query('time', '');
        $services = $this->services($pooja, $serviceId);

        if ($serviceId && $services->isNotEmpty()) {
            return $this->toPriest($services->first(), $date, $time);
        }

        $free = $this->open($services, $date, $time !== '' ? $time . ':00' : null);
        if ($free->isEmpty()) {
            return redirect()->to(route('pooja.show', ['slug' => $pooja->slug, 'date' => $date]) . '#availability')
                ->with('pooja_plan_error', $time !== '' ? 'No priest is free at that time any more. Please choose another time.' : 'No priest is free on that day. Please choose another day.');
        }

        // Lowest price first; between equal prices any of them, so bookings are shared.
        $entry = $free->shuffle()->sortBy(fn ($entry) => $this->lowestPrice($entry['service']))->first();

        return $this->toPriest($entry['service'], $date, $time !== '' ? $time : substr($entry['slots']->first()['start_time'], 0, 5), true);
    }

    /** @return array{0: Pooja, 1: string, 2: int} */
    private function asked(Request $request, string $slug, bool $json = false): array
    {
        $today = PriestSlotService::today();
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today->toDateString(), 'before:' . $today->copy()->addDays(PriestSlotService::DAYS_AHEAD)->toDateString()],
            'time' => ['nullable', 'date_format:H:i'],
            'service' => ['nullable', 'integer'],
        ], ['date.*' => 'Please choose a day within the next ' . PriestSlotService::DAYS_AHEAD . ' days.']);

        $pooja = Pooja::query()->where('slug', $slug)->where('is_active', true)->where('status', 'active')->firstOrFail();

        return [$pooja, $data['date'], (int) ($data['service'] ?? 0)];
    }

    /** Priests on the website who offer this pooja, or only the chosen one. */
    private function services(Pooja $pooja, int $serviceId): Collection
    {
        return $pooja->priestServices()->with(['pujariProfile.availabilities', 'packages'])
            ->when($serviceId, fn ($query) => $query->whereKey($serviceId))->get();
    }

    /** Services with at least one open slot on the date (starting at $start, when given). */
    private function open(Collection $services, string $date, ?string $start = null): Collection
    {
        return $services
            ->map(fn (PujariService $service) => ['service' => $service, 'slots' => $this->slotsOf($service, $date)
                ->when($start, fn ($slots) => $slots->where('start_time', $start)->values())])
            ->filter(fn ($entry) => $entry['slots']->isNotEmpty())->values();
    }

    /** What the priest's cheapest package costs. */
    private function lowestPrice(PujariService $service): float
    {
        return (float) $service->offers()->min(fn ($package) => $package->payable());
    }

    private function slotsOf(PujariService $service, ?string $date = null): Collection
    {
        // The visitor's own unpaid attempt does not count, so they can pick that time again.
        $booked = $this->slots->bookedRanges($service->pujariProfile, null, (int) session(PriestBookingController::HOLD_SESSION_KEY) ?: null);

        return $this->slots->slots($service->pujariProfile, PoojaTime::service($service), $booked, null, $date);
    }

    private function toPriest(PujariService $service, string $date, string $time, bool $assigned = false): RedirectResponse
    {
        return redirect()->route('priest.book', array_filter([
            'slug' => $service->pujariProfile->public_slug, 'service' => $service->id, 'date' => $date, 'time' => $time, 'assigned' => $assigned ? 1 : null,
        ]));
    }
}
