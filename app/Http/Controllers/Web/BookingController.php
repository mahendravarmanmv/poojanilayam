<?php

namespace App\Http\Controllers\Web;

use App\Models\Tax;
use App\Models\BookingPayment;
use App\Models\BookingStatusHistory;
use App\Services\CashfreePaymentService;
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
		private readonly CashfreePaymentService $cashfreePaymentService,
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
            ->firstOrFail();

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
        $today = BookingAvailabilityService::today();
        $dateInput = (string) $request->query('date', '');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateInput)
            && checkdate((int) substr($dateInput, 5, 2), (int) substr($dateInput, 8, 2), (int) substr($dateInput, 0, 4))
            ? Carbon::createFromFormat('Y-m-d', $dateInput, BookingAvailabilityService::TIMEZONE)->startOfDay()
            : $today->copy();
        if ($date->lt($today)) {
            $date = $today->copy();
        }

        // Days with open slots for the date strip (next 60 days, one query).
        $availableDates = $this->availability->datesWithSlots($pooja->id, $today, $today->copy()->addDays(59));

        $slots = $this->availability->slotsForDate($pooja->id, $date);

        // Nothing left on the asked/first day: open the first day that still has slots.
        if ($slots->isEmpty()) {
            foreach (array_slice(array_values(array_filter($availableDates, fn ($d) => $d > $date->toDateString())), 0, 6) as $candidate) {
                $candidateDate = Carbon::createFromFormat('Y-m-d', $candidate, BookingAvailabilityService::TIMEZONE)->startOfDay();
                $candidateSlots = $this->availability->slotsForDate($pooja->id, $candidateDate);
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

        $pooja = Pooja::query()->where('slug', $slug)->where('is_active', true)->firstOrFail(['id']);
        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], BookingAvailabilityService::TIMEZONE)->startOfDay();

        $slots = $this->availability->slotsForDate($pooja->id, $date);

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

    public function store(Request $request, string $slug): RedirectResponse
    {
        $pooja = Pooja::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $validated = $request->validate([
            'booking_slot_id' => ['required', 'integer'],
            'pooja_pricing_id' => ['required', 'integer'],
            'currency_code' => ['nullable', 'string', 'size:3'],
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
		
		$paymentCustomerDetails = [
		'customer_id' => 'POOJA_' . $request->user()->id,
		'customer_name' => $validated['devotee_name'],
		'customer_email' => $validated['devotee_email'],
		'customer_phone' => $validated['devotee_phone'],
		];

        unset($validated['booking_date']);

        try {
            $booking = $this->bookingService->createPendingBooking(
                $request->user()->id,
                $validated
            );
        } catch (\DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

		// Create Cashfree payment order
$gatewayOrderId = 'POOJA_' . $booking->id . '_' . strtoupper(bin2hex(random_bytes(4)));

$payment = null;

try {

    $payment = BookingPayment::create([
        'booking_id' => $booking->id,
        'gateway' => 'cashfree',
        'gateway_order_id' => $gatewayOrderId,
        'amount' => $booking->total_amount,
        'currency' => 'INR',
        'payment_status' => 'pending',
    ]);

    $returnUrl = route('pooja.booking.payment.return', [
        'order_id' => $gatewayOrderId,
    ]);

    $notifyUrl = route('pooja.booking.cashfree.webhook');

    $cashfreeResponse = $this->cashfreePaymentService->createOrder(
        $gatewayOrderId,
        (float) $booking->total_amount,
        $paymentCustomerDetails,
        $returnUrl,
        $notifyUrl
    );

    $payment->update([
        'payment_session_id' => $cashfreeResponse['payment_session_id'],
        'gateway_response' => $cashfreeResponse,
    ]);

    return redirect()->route('pooja.booking.payment.checkout', [
        'payment' => $payment->id,
    ]);

} catch (\Throwable $exception) {

    report($exception);

    \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $booking, $exception, $request) {

        if ($payment) {
            $payment->update([
                'payment_status' => 'failed',
                'gateway_response' => [
                    'error' => $exception->getMessage(),
                ],
            ]);
        }

        $oldStatus = $booking->status;

        $booking->update([
            'status' => 'payment_failed',
        ]);

        \App\Models\BookingSlotLock::query()
            ->where('booking_id', $booking->id)
            ->whereNull('released_at')
            ->update([
                'released_at' => now(),
            ]);

        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => $oldStatus,
            'to_status' => 'payment_failed',
            'changed_by_user_id' => $request->user()->id,
            'remarks' => 'Cashfree payment order creation failed. Booking slot lock released.',
            'changed_at' => now(),
        ]);
    });

    return redirect()
        ->route('dashboard.bookings')
        ->with('error', 'Unable to initiate payment. Please try again.');
	}
    }
	
	public function checkout(BookingPayment $payment): View|RedirectResponse
	{
    $payment->load('booking');

    // Verify this payment belongs to the logged-in customer
    if (
        $payment->booking->customer_profile_id !==
        auth()->user()->customerProfile?->id
    ) {
        abort(403);
    }

    // Only pending payments can proceed
    if ($payment->payment_status !== 'pending') {
        return redirect()
            ->route('dashboard.bookings')
            ->with('error', 'This payment is no longer pending.');
    }

    // Verify Cashfree payment session exists
    if (empty($payment->payment_session_id)) {
        return redirect()
            ->route('dashboard.bookings')
            ->with('error', 'Payment session is unavailable. Please try again.');
    }

    return view('frontend.poojas.payment-checkout', [
        'payment' => $payment,
        'cashfreeMode' => config('services.cashfree.environment', 'sandbox'),
    ]);
	}
	
	public function paymentReturn(Request $request): RedirectResponse
	{
    $gatewayOrderId = $request->query('order_id');

    if (!$gatewayOrderId) {
        return redirect()
            ->route('dashboard.bookings')
            ->with('error', 'Invalid payment response.');
    }

    $payment = BookingPayment::query()
    ->where('gateway_order_id', $gatewayOrderId)
    ->where('gateway', 'cashfree')
    ->with('booking')
    ->first();

    if (!$payment) {
        return redirect()
            ->route('dashboard.bookings')
            ->with('error', 'Payment record not found.');
    }

    // Already processed successfully
    if ($payment->payment_status === 'paid') {
    if ($payment->booking?->status === 'payment_received_pending_resolution') {
        return redirect()
            ->route('dashboard.bookings')
            ->with('error', 'Payment was received, but your booking requires resolution by our team.');
    }

    return redirect()
        ->route('dashboard.bookings')
        ->with('success', 'Your booking payment has already been confirmed.');
	}

    try {

        // Verify payment directly with Cashfree
$cashfreeOrder = $this->cashfreePaymentService->fetchOrder(
    $gatewayOrderId
);

// Verify order ID, amount and currency
if (
    ($cashfreeOrder['order_id'] ?? null) !== $payment->gateway_order_id ||
    abs(
        (float) ($cashfreeOrder['order_amount'] ?? 0) -
        (float) $payment->amount
    ) > 0.001 ||
    ($cashfreeOrder['order_currency'] ?? '') !== $payment->currency
) {
    throw new \RuntimeException('Cashfree order details mismatch.');
}

if (($cashfreeOrder['order_status'] ?? '') === 'PAID') {

    // Verify successful payment attempt
    $payments = $this->cashfreePaymentService->fetchPayments(
        $gatewayOrderId
    );

    $successfulPayment = collect($payments)->first(
        function ($item) use ($payment, $gatewayOrderId) {
            return ($item['order_id'] ?? null) === $gatewayOrderId
                && ($item['payment_status'] ?? null) === 'SUCCESS'
                && ($item['payment_currency'] ?? '') === $payment->currency
                && abs(
                    (float) ($item['payment_amount'] ?? 0) -
                    (float) $payment->amount
                ) <= 0.001;
        }
    );

    if (!$successfulPayment) {
        throw new \RuntimeException(
            'No matching successful Cashfree payment found.'
        );
    }
	
	$gatewayPaymentId = (string) ($successfulPayment['cf_payment_id'] ?? '');

	if ($gatewayPaymentId === '') {
	throw new \RuntimeException('Cashfree payment ID is missing.');
	}

           $confirmationResult = $this->confirmCashfreePayment($payment->id,$cashfreeOrder,$successfulPayment,$gatewayPaymentId);

		if ($confirmationResult === 'resolution_required') {
		return redirect()->route('dashboard.bookings')->with('error', 'Payment received, but the selected slot is no longer available. Our team will contact you to resolve your booking.');
		}

		return redirect()->route('dashboard.bookings')->with('success', 'Payment successful! Your pooja booking is confirmed.');
	
        }

        // Payment is not yet confirmed
        $payment->update([
            'gateway_response' => $cashfreeOrder,
        ]);

        return redirect()
            ->route('dashboard.bookings')
            ->with('error', 'Your payment is not yet confirmed. Please check your booking status.');

    } catch (\Throwable $exception) {

        report($exception);

        return redirect()
            ->route('dashboard.bookings')
            ->with('error', 'Unable to verify your payment right now. Please check your booking status.');
    }
	}
	
	public function webhook(Request $request): JsonResponse
	{
    $rawBody = $request->getContent();

    $signature = (string) $request->header('x-webhook-signature');
    $timestamp = (string) $request->header('x-webhook-timestamp');

    // Verify Cashfree webhook signature
    if (!$this->cashfreePaymentService->verifyWebhookSignature(
        $rawBody,
        $timestamp,
        $signature
    )) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid webhook signature.',
        ], 401);
    }

    $payload = json_decode($rawBody, true);

    if (!is_array($payload)) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid webhook payload.',
        ], 400);
    }

    $gatewayOrderId = data_get($payload, 'data.order.order_id');

    if (!$gatewayOrderId) {
        return response()->json([
            'success' => false,
            'message' => 'Missing order ID.',
        ], 400);
    }

    $payment = BookingPayment::query()
        ->where('gateway_order_id', $gatewayOrderId)
        ->where('gateway', 'cashfree')
        ->first();

    if (!$payment) {
        return response()->json([
            'success' => false,
            'message' => 'Payment record not found.',
        ], 404);
    }

    try {
        // Verify the order directly with Cashfree
        $cashfreeOrder = $this->cashfreePaymentService->fetchOrder(
            $gatewayOrderId
        );

        // Verify order ID, amount and currency
        if (
            ($cashfreeOrder['order_id'] ?? null) !== $payment->gateway_order_id ||
            abs(
                (float) ($cashfreeOrder['order_amount'] ?? 0) -
                (float) $payment->amount
            ) > 0.001 ||
            ($cashfreeOrder['order_currency'] ?? '') !== $payment->currency
        ) {
            throw new \RuntimeException(
                'Cashfree order details mismatch.'
            );
        }

        // Process only successfully paid orders
        if (($cashfreeOrder['order_status'] ?? '') !== 'PAID') {
            return response()->json([
                'success' => true,
                'message' => 'Webhook received. Payment is not yet confirmed.',
            ]);
        }

        // Verify the successful payment attempt
        $payments = $this->cashfreePaymentService->fetchPayments(
            $gatewayOrderId
        );

        $successfulPayment = collect($payments)->first(
            function ($item) use ($payment, $gatewayOrderId) {
                return ($item['order_id'] ?? null) === $gatewayOrderId
                    && ($item['payment_status'] ?? null) === 'SUCCESS'
                    && ($item['payment_currency'] ?? '') === $payment->currency
                    && abs(
                        (float) ($item['payment_amount'] ?? 0) -
                        (float) $payment->amount
                    ) <= 0.001;
            }
        );

        if (!$successfulPayment) {
            throw new \RuntimeException(
                'No matching successful Cashfree payment found.'
            );
        }

		$gatewayPaymentId = (string) (
		$successfulPayment['cf_payment_id'] ?? ''
		);

		if ($gatewayPaymentId === '') {
		throw new \RuntimeException('Cashfree payment ID is missing.');
		}

		$confirmationResult = $this->confirmCashfreePayment(
		$payment->id,
		$cashfreeOrder,
		$successfulPayment,
		$gatewayPaymentId
		);

		return response()->json([
		'success' => true,
		'message' => $confirmationResult === 'resolution_required'
		? 'Payment received. Booking requires manual resolution.'
		: 'Webhook processed successfully.',
		]);

    } catch (\Throwable $exception) {
        report($exception);

        return response()->json([
            'success' => false,
            'message' => 'Webhook processing failed.',
        ], 500);
    }
	}
	
	private function confirmCashfreePayment(int $paymentId, array $cashfreeOrder,array $successfulPayment,string $gatewayPaymentId): string {
    // Set only by the one request that moves the payment to "paid", so the browser return and
    // Cashfree's webhook (and any retries or refreshes) send the confirmation email once.
    $justPaidBookingId = null;

    $result = \Illuminate\Support\Facades\DB::transaction(function () use (
        $paymentId,
        $cashfreeOrder,
        $successfulPayment,
        $gatewayPaymentId,
        &$justPaidBookingId
    ) {
        $payment = BookingPayment::query()
            ->lockForUpdate()
            ->findOrFail($paymentId);

        $booking = \App\Models\Booking::query()
            ->lockForUpdate()
            ->findOrFail($payment->booking_id);

        // Prevent duplicate payment confirmation.
        if ($payment->payment_status === 'paid') {
            return $booking->status === 'payment_received_pending_resolution'
                ? 'resolution_required'
                : 'confirmed';
        }

        $slot = \App\Models\BookingSlot::query()
            ->lockForUpdate()
            ->findOrFail($booking->booking_slot_id);

        // Find this booking's own slot lock.
        $slotLock = \App\Models\BookingSlotLock::query()
            ->where('booking_id', $booking->id)
            ->where('booking_slot_id', $slot->id)
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();

        // Count other active locks for this slot.
        $otherActiveLocks = \App\Models\BookingSlotLock::query()
            ->where('booking_slot_id', $slot->id)
            ->where('booking_id', '!=', $booking->id)
            ->whereNull('released_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();

        $occupiedCapacity = (int) $slot->booked_count
            + $otherActiveLocks;

        $capacityAvailable = $occupiedCapacity < (int) $slot->capacity;

        $oldStatus = $booking->status;

        // Record the successful payment in either case.
        $payment->update([
            'payment_status' => 'paid',
            'gateway_payment_id' => $gatewayPaymentId,
            'gateway_response' => [
                'order' => $cashfreeOrder,
                'payment' => $successfulPayment,
            ],
            'paid_at' => now(),
        ]);

        $justPaidBookingId = $booking->id;

        if (!$capacityAvailable) {
            // Payment received, but the slot cannot be confirmed.
            $booking->update([
                'status' => 'payment_received_pending_resolution',
            ]);

            if ($slotLock) {
                $slotLock->update([
                    'released_at' => now(),
                ]);
            }

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->id,
                'from_status' => $oldStatus,
                'to_status' => 'payment_received_pending_resolution',
                'changed_by_user_id' => null,
                'remarks' => 'Cashfree payment received successfully, but slot capacity was no longer available. Manual resolution is required.',
                'changed_at' => now(),
            ]);

            return 'resolution_required';
        }

        // Confirm the booking when capacity is available.
        $slot->booked_count = (int) $slot->booked_count + 1;
        $slot->save();

        if ($slotLock) {
            $slotLock->update([
                'released_at' => now(),
            ]);
        }

        $booking->update([
            'status' => 'confirmed',
            'payment_confirmed_at' => now(),
            'confirmed_at' => now(),
        ]);

        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => $oldStatus,
            'to_status' => 'confirmed',
            'changed_by_user_id' => null,
            'remarks' => 'Payment confirmed successfully through Cashfree.',
            'changed_at' => now(),
        ]);

        return 'confirmed';
    });

    if ($justPaidBookingId) {
        $booking = \App\Models\Booking::query()->find($justPaidBookingId);
        if ($booking) {
            \App\Services\Email\TransactionalEmails::poojaBookingConfirmed($booking, $result === 'resolution_required');
        }
    }

    return $result;
	}
}