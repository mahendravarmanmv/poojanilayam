<?php

namespace App\Http\Controllers\Web;

use App\Models\Tax;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\BookingSlot;
use App\Models\BookingStatusHistory;
use App\Services\Booking\PoojaBookingPayments;
use App\Services\Payments\PayuPaymentService;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Currency;
use App\Models\FamilyMember;
use App\Models\Language;
use App\Models\Pooja;
use App\Models\PoojaPricing;
use App\Models\PoojaExtra;
use App\Services\Booking\BookingAvailabilityService;
use App\Services\Booking\BookingService;
use App\Services\Priests\PoojaPriests;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingAvailabilityService $availability,
        private readonly BookingService $bookingService,
        private readonly PoojaBookingPayments $payments,
    ) {
    }

    public function create(Request $request, string $slug): View|RedirectResponse
    {
        $user = $request->user();

        // Old link to a pooja whose address changed (admin added "-1" etc.): send it to the new one.
        if ($renamed = Pooja::renamedSlug($slug)) {
            return redirect()->route('pooja.book', array_merge($request->query(), ['slug' => $renamed]), 301);
        }

        $pooja = Pooja::query()
            ->with(['category', 'media'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('status', 'active')
            ->firstOrFail();

        // Priests set the prices of this pooja: the customer books with the priest they choose, or one who is free.
        if ($pooja->priestServices()->exists()) {
            return redirect()->to(route('pooja.show', $pooja->slug) . '#availability');
        }

        $inrCurrency = Currency::query()
            ->where('code', 'INR')
            ->where('is_active', true)
            ->first();

        $currencySymbol = $inrCurrency?->symbol ?? '₹';
        $currencyCode = 'INR';

        $pricingTiers = PoojaPricing::query()
            ->where('pooja_id', $pooja->id)
            ->where('is_active', true)
            ->when($inrCurrency, fn ($query) => $query->where('currency_id', $inrCurrency->id))
            ->where(function ($query) {
                $query->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', now());
            })
            ->orderByDesc('is_default')
            ->orderBy('amount')
            ->get();

        // Package picked on the details page (?pricing=ID), else the default one.
        $selectedPricing = ($request->filled('pricing') ? $pricingTiers->firstWhere('id', (int) $request->query('pricing')) : null)
            ?? $pricingTiers->firstWhere('is_default', true)
            ?? $pricingTiers->first();

        // Dates are Indian time. ?date=Y-m-d comes from the details page; a bad or past date falls back to today.
        // Back on the page after an error: keep the day the devotee had picked.
        $today = BookingAvailabilityService::today();
        $dateInput = $request->old('booking_date') ?? $request->query('date');
        $dateInput = is_string($dateInput) ? $dateInput : '';
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateInput)
            && checkdate((int) substr($dateInput, 5, 2), (int) substr($dateInput, 8, 2), (int) substr($dateInput, 0, 4))
            ? Carbon::createFromFormat('Y-m-d', $dateInput, BookingAvailabilityService::TIMEZONE)->startOfDay()
            : $today->copy();
        if ($date->lt($today) || $date->gt($today->copy()->addYear())) {
            $date = $today->copy();
        }

        // Days with open slots for the date strip (next 60 days, one query).
        $availableDates = $this->availability->datesWithSlots($pooja->id, $today, $today->copy()->addDays(59));

        $slots = $this->availability->slotsForDate($pooja->id, $date, $user->id);

        // Nothing left on the asked/first day: open the first day that still has slots.
        if ($slots->isEmpty()) {
            foreach (array_slice(array_values(array_filter($availableDates, fn ($d) => $d > $date->toDateString())), 0, 6) as $candidate) {
                $candidateDate = Carbon::createFromFormat('Y-m-d', $candidate, BookingAvailabilityService::TIMEZONE)->startOfDay();
                $candidateSlots = $this->availability->slotsForDate($pooja->id, $candidateDate, $user->id);
                if ($candidateSlots->isNotEmpty()) {
                    $date = $candidateDate;
                    $slots = $candidateSlots;
                    break;
                }
            }
        }

        $languages = Language::query()->where('is_active', true)->orderBy('name')->get();

        $familyMembers = FamilyMember::query()
            ->with('relation')
            ->where('customer_profile_id', $user->customerProfile?->id)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->get();

        $addresses = Address::query()
            ->with(['city', 'state', 'country'])
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();

        $extras = PoojaExtra::query()
            ->with(['options' => function ($query) use ($inrCurrency) {
                $query->where('is_active', true)
                    ->where(function ($currencyQuery) use ($inrCurrency) {
                        if ($inrCurrency) {
                            $currencyQuery->where('currency_id', $inrCurrency->id)
                                ->orWhereNull('currency_id');
                        } else {
                            $currencyQuery->whereNull('currency_id');
                        }
                    })
                    ->orderBy('sort_order');
            }])
            ->where('pooja_id', $pooja->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $poojaTaxes = Tax::query()
            ->where('is_active', true)
            ->whereHas('modules', function ($query) {
                $query->where('module', 'poojas')
                    ->where('is_enabled', true);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'percentage']);

        return view('frontend.poojas.book', [
            'pooja' => $pooja,
            'poojaImage' => app(PoojaController::class)->imagePath($pooja),
            'pricingTiers' => $pricingTiers,
            'selectedPricing' => $selectedPricing,
            'currencySymbol' => $currencySymbol,
            'currencyCode' => $currencyCode,
            'date' => $date,
            'today' => $today,
            'availableDates' => $availableDates,
            'slots' => $slots,
            'languages' => $languages,
            'familyMembers' => $familyMembers,
            'addresses' => $addresses,
            'extras' => $extras,
            'poojaTaxes' => $poojaTaxes,
        ]);
    }

    public function slots(Request $request, string $slug): JsonResponse
    {
        $today = BookingAvailabilityService::today();

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today->toDateString(), 'before_or_equal:' . $today->copy()->addYear()->toDateString()],
        ]);

        $pooja = Pooja::query()->where('slug', $slug)->where('is_active', true)->where('status', 'active')->firstOrFail(['id']);
        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], BookingAvailabilityService::TIMEZONE)->startOfDay();

        $slots = $this->availability->slotsForDate($pooja->id, $date, $request->user()->id);

        return response()->json([
            'date' => $validated['date'],
            'date_label' => $date->format('D, d M Y'),
            'slots' => $slots->map(fn ($slot) => [
                'id' => $slot->id,
                'start_time' => $slot->start_time,
                'end_time' => $slot->end_time,
                'time_label' => Carbon::parse($slot->start_time)->format('h:i A'),
                'end_label' => Carbon::parse($slot->end_time)->format('h:i A'),
                'remaining_capacity' => $this->availability->remainingCapacity($slot),
            ])->values(),
        ]);
    }

    /** The free priests for one slot, as ready-made choices for the booking page. */
    public function priests(Request $request, string $slug, PoojaPriests $priests): View
    {
        $validated = $request->validate(['slot' => ['required', 'integer'], 'picked' => ['nullable', 'integer']]);

        $pooja = Pooja::query()->where('slug', $slug)->where('is_active', true)->where('status', 'active')->firstOrFail();
        $slot = BookingSlot::query()
            ->whereKey($validated['slot'])
            ->whereHas('templePoojaSchedule', fn ($query) => $query->where('pooja_id', $pooja->id)->where('status', 'active'))
            ->firstOrFail();

        return view('frontend.poojas._priest-choices', [
            'pooja' => $pooja,
            'priests' => $priests->free($pooja, $slot->slot_date->toDateString(), (string) $slot->start_time, (string) $slot->end_time,
                null, $request->user()->customerProfile?->id),
            'picked' => (int) ($validated['picked'] ?? 0),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $pooja = Pooja::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('status', 'active')
            ->firstOrFail();

        if ($pooja->priestServices()->exists()) {
            return redirect()->to(route('pooja.show', $pooja->slug) . '#availability');
        }

        $validated = $request->validate([
            'booking_slot_id' => ['required', 'integer'],
            'pooja_pricing_id' => ['required', 'integer'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'priest_id' => ['nullable', 'integer'],
            'customer_notes' => ['nullable', 'string', 'max:5000'],
            'devotee_name' => ['required', 'string', 'max:200'],
            'devotee_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s-]{8,17}$/'],
            'devotee_email' => ['required', 'email', 'max:255'],
            'devotee_dob' => ['nullable', 'date', 'before_or_equal:today'],
            'address_id' => ['nullable', 'integer'],
            'sankalpam' => ['nullable', 'array'],
            'sankalpam.language_id' => ['nullable', 'integer'],
            'sankalpam.purpose_type' => ['nullable', 'string', 'max:50'],
            'sankalpam.purpose_details' => ['nullable', 'string', 'max:255'],
            'sankalpam.gotram' => ['nullable', 'string', 'max:150'],
            'sankalpam.nakshatram' => ['nullable', 'string', 'max:150'],
            'sankalpam.special_instructions' => ['nullable', 'string', 'max:5000'],
            'sankalpam.sankalpam_text' => ['nullable', 'string', 'max:10000'],
            'sankalpam.generated_text' => ['nullable', 'string', 'max:10000'],
            'sankalpam.members' => ['nullable', 'array'],
            'sankalpam.members.*.family_member_id' => ['nullable', 'integer'],
            'sankalpam.members.*.name' => ['required', 'string', 'max:200'],
            'sankalpam.members.*.relationship' => ['nullable', 'string', 'max:100'],
            'extras' => ['nullable', 'array'],
            'extras.*.pooja_extra_option_id' => ['required', 'integer'],
            'extras.*.quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'address.recipient_name' => ['nullable', 'string', 'max:200'],
            'address.phone' => ['nullable', 'string', 'max:30'],
            'address.address_line_1' => ['nullable', 'string', 'max:255'],
            'address.address_line_2' => ['nullable', 'string', 'max:255'],
            'address.landmark' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:150'],
            'address.state' => ['nullable', 'string', 'max:150'],
            'address.country' => ['nullable', 'string', 'max:150'],
            'address.postal_code' => ['nullable', 'string', 'max:30'],
            'address.latitude' => ['nullable', 'numeric'],
            'address.longitude' => ['nullable', 'numeric'],
			'booking_terms' => ['required', 'accepted'],
        ], [
            'booking_slot_id.required' => 'Please choose a time slot.',
            'pooja_pricing_id.required' => 'Please choose a package.',
            'devotee_phone.regex' => 'Please enter a valid mobile number.',
            'booking_terms.*' => 'Please accept the booking terms to continue.',
        ]);

        // Pass the current Pooja ID; the service verifies the selected package.
        $validated['pooja_id'] = $pooja->id;
        $validated['currency_code'] = 'INR';

        // Map primary devotee into Sankalpam Self entry
        $validated['sankalpam'] = $validated['sankalpam'] ?? [];
        $primaryName = trim($validated['devotee_name']);
        $members = $validated['sankalpam']['members'] ?? [];
        array_unshift($members, [
            'family_member_id' => null,
            'name' => $primaryName,
            'relationship' => 'Self',
        ]);
        $validated['sankalpam']['members'] = $members;
		
        unset($validated['booking_date']);

        // Back from the payment page and booking the same slot again: the first attempt must not
        // block it, unless its payment may still be going through.
        if (! $this->payments->releaseOwnHolds($request->user()->id, (int) $validated['booking_slot_id'])) {
            return back()->withInput()->with('error', 'Your earlier payment for this time is still being processed, so please do not pay again. Check My Bookings or try again in 20 minutes.');
        }

        try {
            $booking = $this->bookingService->createPendingBooking(
                $request->user()->id,
                $validated
            );
        } catch (\DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
        // One PayU transaction id per booking attempt (PayU allows 25 characters).
        $gatewayOrderId = 'POOJA_' . $booking->id . '_' . strtoupper(bin2hex(random_bytes(4)));

        $payment = BookingPayment::create([
            'booking_id' => $booking->id,
            'gateway' => 'payu',
            'gateway_order_id' => $gatewayOrderId,
            'amount' => $booking->total_amount,
            'currency' => 'INR',
            'payment_status' => 'pending',
        ]);

        return redirect()->route('pooja.booking.payment.checkout', [
            'payment' => $payment->id,
        ]);
    }

    /** The "Pay now" page: a signed form that takes the devotee to PayU's secure payment page. */
    public function checkout(BookingPayment $payment, PayuPaymentService $payu): View|RedirectResponse
    {
        $payment->load('booking.pooja');

        // Verify this payment belongs to the logged-in customer
        if ($payment->booking->customer_profile_id !== auth()->user()->customerProfile?->id) {
            abort(403);
        }

        if ($payment->payment_status !== 'pending' || $payment->gateway !== 'payu') {
            return redirect()
                ->route('dashboard.bookings')
                ->with('error', 'This payment is no longer pending.');
        }

        // The slot is kept for a short while only: never take money for a slot that may be gone.
        if (! $payment->booking->isHoldingSlot()) {
            return $this->bookAgain($payment->booking, 'The time to pay for this booking is over, so your slot was released. Please choose your slot again.');
        }

        try {
            $payuForm = $payu->checkoutForm(
                $payment->gateway_order_id,
                (float) $payment->amount,
                'Pooja booking ' . ($payment->booking->pooja?->name ?? $payment->booking->booking_id),
                [
                    'name' => $payment->booking->devotee_name ?: auth()->user()->name,
                    'email' => $payment->booking->devotee_email ?: auth()->user()->email,
                    'phone' => $payment->booking->devotee_phone ?: auth()->user()->mobile,
                ],
                'pooja'
            );
        } catch (\Throwable $exception) {
            report($exception);
            $this->releaseUnpaidBooking($payment, 'PayU payment could not be started. Booking slot lock released.');

            return $this->bookAgain($payment->booking, 'We could not open the payment page. No money was taken. Please try again.');
        }

        return view('frontend.poojas.payment-checkout', [
            'payment' => $payment,
            'payuForm' => $payuForm,
        ]);
    }

    /**
     * The devotee is back from PayU (via the shared PayU return URL). The result is always
     * re-checked with PayU here; nothing in the URL is trusted.
     */
    public function paymentReturn(Request $request): RedirectResponse
    {
        $gatewayOrderId = (string) $request->query('order_id', '');

        $payment = $gatewayOrderId === '' ? null : BookingPayment::query()
            ->where('gateway_order_id', $gatewayOrderId)
            ->first();

        if (!$payment) {
            return redirect()
                ->route('dashboard.bookings')
                ->with('error', 'Payment record not found.');
        }

        try {
            $outcome = $payment->gateway === 'payu'
                ? $this->payments->sync($payment)
                : ($payment->payment_status === 'paid' ? 'confirmed' : 'pending');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('dashboard.bookings')
                ->with('error', 'Unable to verify your payment right now. Please check your booking status.');
        }

        return match ($outcome) {
            'confirmed' => redirect()->route('dashboard.bookings')
                ->with('success', 'Payment successful! Your pooja booking is confirmed.'),
            'resolution_required' => redirect()->route('dashboard.bookings')
                ->with('error', 'Payment received, but the selected slot is no longer available. Our team will contact you to resolve your booking.'),
            'failed' => $this->bookAgain($payment->booking, 'Your payment was not completed, so the booking was not confirmed. Please check your slot and try again.'),
            default => redirect()->route('dashboard.bookings')
                ->with('error', 'Your payment is not yet confirmed. Please check your booking status in a few minutes.'),
        };
    }

    /**
     * After an unpaid attempt: the booking page again, with the same package and day (and, for the
     * devotee who made the booking, what they had typed).
     */
    private function bookAgain(?Booking $booking, string $message): RedirectResponse
    {
        $pooja = $booking?->pooja;

        if (! $pooja || $pooja->trashed() || ! $pooja->is_active || $pooja->status !== 'active') {
            return redirect()->route('dashboard.bookings')->with('error', $message);
        }

        $redirect = redirect()->route('pooja.book', array_filter([
            'slug' => $pooja->slug,
            'pricing' => $booking->pooja_pricing_id,
            'date' => $booking->booking_date?->toDateString(),
        ]))->with('error', $message);

        $profileId = auth()->user()?->customerProfile?->id;
        if (! $profileId || $profileId !== $booking->customer_profile_id) {
            return $redirect;
        }

        $sankalpam = $booking->sankalpam;

        return $redirect->withInput([
            'booking_date' => $booking->booking_date?->toDateString(),
            'booking_slot_id' => $booking->booking_slot_id,
            'pooja_pricing_id' => $booking->pooja_pricing_id,
            'priest_id' => $booking->requestedPriest()?->id,
            'devotee_name' => $booking->devotee_name,
            'devotee_phone' => $booking->devotee_phone,
            'devotee_email' => $booking->devotee_email,
            'devotee_dob' => $booking->devotee_dob?->toDateString(),
            'customer_notes' => $booking->customer_notes,
            'sankalpam' => [
                'language_id' => $sankalpam?->language_id,
                'purpose_type' => $sankalpam?->purpose_type,
                'purpose_details' => $sankalpam?->purpose_details,
                'gotram' => $sankalpam?->gotram,
                'nakshatram' => $sankalpam?->nakshatram,
                'special_instructions' => $sankalpam?->special_instructions,
                'members' => $sankalpam?->members->whereNotNull('family_member_id')->map->only(['family_member_id'])->values()->all() ?? [],
            ],
            'extras' => $booking->extras->map(fn ($extra) => [
                'pooja_extra_option_id' => $extra->pooja_extra_option_id,
                'quantity' => $extra->quantity,
            ])->all(),
        ]);
    }

    /** Payment could not even be started: close the attempt and free the held slot. */
    private function releaseUnpaidBooking(BookingPayment $payment, string $remarks): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $remarks) {
            $payment = BookingPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);

            if ($payment->payment_status !== 'pending') {
                return;
            }

            $payment->update(['payment_status' => 'failed']);

            if ($booking->status !== 'pending_payment') {
                return;
            }

            $booking->update(['status' => 'payment_failed']);

            \App\Models\BookingSlotLock::query()
                ->where('booking_id', $booking->id)
                ->whereNull('released_at')
                ->update(['released_at' => now()]);

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->id,
                'from_status' => 'pending_payment',
                'to_status' => 'payment_failed',
                'changed_by_user_id' => auth()->id(),
                'remarks' => $remarks,
                'changed_at' => now(),
            ]);
        });
    }
}
