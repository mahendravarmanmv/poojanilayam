<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PriestBooking;
use App\Models\PriestBookingPayment;
use App\Models\PujariProfile;
use App\Models\PujariService;
use App\Models\PujariAvailability;
use App\Models\Tax;
use App\Services\Booking\ServiceMode;
use App\Services\Meetings\BookingMeetings;
use App\Services\Payments\PayuPaymentService;
use App\Services\Priests\PriestBookingPayments;
use App\Services\Priests\PriestSlotService;
use App\Support\PoojaTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PriestBookingController extends Controller
{
    /** Session key: the visitor's own booking that is waiting for payment. */
    public const HOLD_SESSION_KEY = 'priest_booking_hold';

    /**
     * Store an independent priest booking and return the signed PayU payment form.
     */
    public function store(
        Request $request,
        string $slug,
        PayuPaymentService $payu,
        PriestBookingPayments $payments
    ) {
        $validated = $request->validate([
            'service_choice' => ['required', 'integer'],
            'package_choice' => ['nullable', 'integer'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'availability_id' => ['required', 'integer'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s'],

            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'address' => ['required', 'string', 'max:2000'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'sankalpam' => ['nullable', 'string', 'max:500'],
            'terms_accepted' => ['required', 'accepted'],
        ], [
            'service_choice.required' => 'Please choose a service.',
            'availability_id.required' => 'Please choose a time slot.',
            'start_time.required' => 'Please choose a time slot.',
            'end_time.required' => 'Please choose a time slot.',
            'mobile.regex' => 'Please enter a valid 10-digit mobile number.',
            'pincode.regex' => 'Please enter a valid 6-digit PIN code.',
            'terms_accepted.accepted' => 'Please accept the booking terms to continue.',
            'terms_accepted.required' => 'Please accept the booking terms to continue.',
        ]);

        // Plain text only in the stored customer details.
        foreach (['first_name', 'last_name', 'address', 'city', 'state', 'sankalpam'] as $field) {
            $validated[$field] = trim(strip_tags($validated[$field] ?? ''));
        }

        // Use the same public visibility rules as PriestController.
        $priest = PujariProfile::findBySlugOrLegacy(
            PujariProfile::query()
                ->where('is_active', true)
                ->where('profile_status', '!=', 'incomplete')
                ->where('verification_status', 'approved'),
            $slug
        ) ?? abort(404);

        // Always read service price and duration from the database.
        $service = PujariService::query()
            ->where('id', $validated['service_choice'])
            ->where('pujari_profile_id', $priest->id)
            ->onWebsite()
            ->with('packages')
            ->first();

        if (! $service) {
            throw ValidationException::withMessages([
                'service_choice' => 'This service is no longer offered. Please choose another service.',
            ]);
        }

        // The price always comes from the chosen package; one package needs no choice.
        $offers = $service->offers();
        $package = filled($validated['package_choice'] ?? null)
            ? $offers->firstWhere('id', (int) $validated['package_choice'])
            : ($offers->count() === 1 ? $offers->first() : null);

        if (! $package) {
            throw ValidationException::withMessages([
                'package_choice' => filled($validated['package_choice'] ?? null)
                    ? 'This package is no longer offered. Please refresh the page and choose again.'
                    : 'Please choose a package.',
            ]);
        }

        // Slot times are India time (admin enters availability in IST).
        $tz = PriestSlotService::TIMEZONE;
        $bookingDate = Carbon::createFromFormat('Y-m-d', $validated['booking_date'], $tz)->startOfDay();
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $validated['booking_date'] . ' ' . $validated['start_time'], $tz);
        $end = Carbon::createFromFormat('Y-m-d H:i:s', $validated['booking_date'] . ' ' . $validated['end_time'], $tz);

        if ($bookingDate->lt(PriestSlotService::today()) || $bookingDate->gt(PriestSlotService::today()->addDays(PriestSlotService::DAYS_AHEAD))) {
            throw ValidationException::withMessages([
                'booking_date' => 'Please choose a date within the next ' . PriestSlotService::DAYS_AHEAD . ' days.',
            ]);
        }

        $duration = PoojaTime::service($service);

        if (!$end->equalTo($start->copy()->addMinutes($duration))) {
            throw ValidationException::withMessages([
                'start_time' => 'The selected time slot does not match the service duration. Please choose the slot again.',
            ]);
        }

        if ($start->lte(PriestSlotService::now())) {
            throw ValidationException::withMessages([
                'start_time' => 'This time has already passed. Please select a later slot.',
            ]);
        }

        $serviceAmount = $package->payable();

        if ($serviceAmount <= 0) {
            throw ValidationException::withMessages([
                'service_choice' => 'This service currently has an invalid price.',
            ]);
        }

        // Back from PayU without paying and booking again: their first attempt must not block them.
        $ownHold = PriestBooking::query()
            ->whereKey((int) $request->session()->get(self::HOLD_SESSION_KEY))
            ->where('pujari_profile_id', $priest->id)
            ->where('booking_status', 'pending_payment')
            ->where('payment_expires_at', '>', now())
            ->first();

        $ownPaymentRunning = $ownHold && ! $payments->releaseHold($ownHold);

        /*
         * Lock the priest row while checking availability and creating
         * the booking, preventing simultaneous requests from taking
         * the same slot.
         */
        $booking = DB::transaction(function () use (
            $priest,
            $service,
            $package,
            $validated,
            $bookingDate,
            $start,
            $end,
            $duration,
            $serviceAmount,
            $ownHold,
            $ownPaymentRunning
        ) {
            PujariProfile::query()
                ->whereKey($priest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $availability = PujariAvailability::query()
                ->whereKey($validated['availability_id'])
                ->where('pujari_profile_id', $priest->id)
                ->where('status', 'available')
                ->first();

            if (!$availability) {
                throw ValidationException::withMessages([
                    'start_time' => 'This availability is no longer valid. Please select another slot.',
                ]);
            }

            // Verify that the availability record applies to this date.
            $dateMatches = false;

            if ($availability->availability_type === 'specific') {
                $dateMatches = $availability->availability_date
                    && $availability->availability_date->format('Y-m-d')
                        === $bookingDate->format('Y-m-d');
            } elseif ($availability->availability_type === 'recurring') {
                $dateMatches = (int) $availability->day_of_week
                    === (int) $bookingDate->dayOfWeek;
            }

            if (!$dateMatches) {
                throw ValidationException::withMessages([
                    'booking_date' => 'The selected availability does not apply to this date.',
                ]);
            }

            $windowStart = Carbon::parse($bookingDate->format('Y-m-d') . ' ' . $availability->start_time, PriestSlotService::TIMEZONE);

            $windowEnd = Carbon::parse($bookingDate->format('Y-m-d') . ' ' . $availability->end_time, PriestSlotService::TIMEZONE);

			if (
			$start->lt($windowStart) ||
			$end->gt($windowEnd) ||
			$windowEnd->lte($windowStart) ||
			$duration < 1 ||
			((int) round($windowStart->diffInMinutes($start, true)) % $duration) !== 0
			) {
			throw ValidationException::withMessages([
			'start_time' => 'The selected slot is invalid. Please select an available time slot.',
			]);
			}

            // Check unavailable windows for this date.
            $unavailableWindows = PujariAvailability::query()
                ->where('pujari_profile_id', $priest->id)
                ->where('status', 'unavailable')
                ->where(function ($query) use ($bookingDate) {
                    $query->where(function ($specific) use ($bookingDate) {
                        $specific->where('availability_type', 'specific')
                            ->whereDate(
                                'availability_date',
                                $bookingDate->format('Y-m-d')
                            );
                    })->orWhere(function ($recurring) use ($bookingDate) {
                        $recurring->where('availability_type', 'recurring')
                            ->where('day_of_week', $bookingDate->dayOfWeek);
                    });
                })
                ->get();

            foreach ($unavailableWindows as $blocked) {
                if (!$blocked->start_time || !$blocked->end_time) {
                    continue;
                }

                $blockedStart = Carbon::parse($bookingDate->format('Y-m-d') . ' ' . $blocked->start_time, PriestSlotService::TIMEZONE);

                $blockedEnd = Carbon::parse($bookingDate->format('Y-m-d') . ' ' . $blocked->end_time, PriestSlotService::TIMEZONE);

                if ($start->lt($blockedEnd) && $end->gt($blockedStart)) {
                    throw ValidationException::withMessages([
                        'start_time' => 'This slot is blocked. Please select another time.',
                    ]);
                }
            }

            // Check existing confirmed bookings and unexpired payment holds.
            $overlappingBooking = PriestBooking::query()
                ->where('pujari_profile_id', $priest->id)
                ->whereDate('booking_date', $bookingDate->format('Y-m-d'))
                ->where('start_time', '<', $end->format('H:i:s'))
                ->where('end_time', '>', $start->format('H:i:s'))
                ->where(function ($query) {
                    $query->whereIn('booking_status', PriestSlotService::HOLDING_STATUSES)
                        ->orWhere(function ($pending) {
                            $pending->where('booking_status', 'pending_payment')
                                ->where('payment_expires_at', '>', now());
                        });
                })
                ->lockForUpdate()
                ->first(['id']);

            if ($overlappingBooking) {
                throw ValidationException::withMessages([
                    'start_time' => $ownPaymentRunning && $overlappingBooking->id === $ownHold->id
                        ? 'Your earlier payment for this time is still being processed, so please do not pay again. Check your email or try again in 15 minutes.'
                        : 'Sorry, this slot has just been booked. Please select another slot.',
                ]);
            }

            // The priest may be performing a pooja booked from the Poojas pages at this time.
            if (app(PriestSlotService::class)->hasPooja($priest->id, $bookingDate->toDateString(), $start->format('H:i:s'), $end->format('H:i:s'))) {
                throw ValidationException::withMessages([
                    'start_time' => 'Sorry, this slot has just been booked. Please select another slot.',
                ]);
            }

            // Calculate only taxes enabled for the Priest module.
            $taxes = Tax::query()
                ->where('is_active', true)
                ->whereHas('modules', function ($query) {
                    $query->where('module', 'priests')
                        ->where('is_enabled', true);
                })
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'percentage']);

            $taxDetails = [];
            $taxAmount = 0;

            foreach ($taxes as $tax) {
                $percentage = (float) $tax->percentage;
                $amount = round($serviceAmount * $percentage / 100, 2);

                $taxAmount += $amount;

                $taxDetails[] = [
                    'tax_id' => $tax->id,
                    'name' => $tax->name,
                    'code' => $tax->code,
                    'percentage' => $percentage,
                    'amount' => $amount,
                ];
            }

            $taxAmount = round($taxAmount, 2);
            $totalAmount = round($serviceAmount + $taxAmount, 2);

            $bookingNumber = 'PRB-' . now()->format('Ymd') . '-'
                . strtoupper(Str::random(8));

            return PriestBooking::create([
                'booking_number' => $bookingNumber,
                'pujari_profile_id' => $priest->id,
                'pujari_service_id' => $service->id,
                'pujari_service_package_id' => $package->id,
                'pujari_availability_id' => $availability->id,

                'booking_date' => $bookingDate->format('Y-m-d'),
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
                'duration_minutes' => $duration,

                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'] ?? null,
                'mobile' => $validated['mobile'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'sankalpam' => $validated['sankalpam'] ?: null,

                // Kept as text, so the booking reads the same after the priest changes the packages.
                'service_name' => $package->exists
                    ? Str::limit($service->service_name, 75, '') . ' – ' . $package->title . ($package->includes_samagri ? ' (samagri)' : '')
                    : $service->service_name,
                'service_amount' => $serviceAmount,
                'tax_details' => $taxDetails,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,

                'booking_status' => 'pending_payment',
                'payment_status' => 'pending',
                'payment_expires_at' => now()->addMinutes(15),
                'terms_accepted_at' => now(),
            ] + (PriestBooking::supportsServiceMode() ? ['service_mode' => ServiceMode::forNewBooking()] : []));
        });

        // Link the booking to the signed-in devotee so it shows in their account.
        if ($request->user() && PriestBooking::supportsUserLink()) {
            $booking->forceFill(['user_id' => $request->user()->id])->save();
        }

        $request->session()->put(self::HOLD_SESSION_KEY, $booking->id);

        // One PayU transaction id per booking (PayU allows 25 characters).
        $gatewayOrderId = 'PRIEST_' . $booking->id . '_' . strtoupper(Str::random(8));

        $payment = null;

        try {
            $payment = PriestBookingPayment::create([
                'priest_booking_id' => $booking->id,
                'gateway' => 'payu',
                'gateway_order_id' => $gatewayOrderId,
                'amount' => $booking->total_amount,
                'currency' => 'INR',
                'payment_status' => 'pending',
            ]);

            $payuForm = $payu->checkoutForm(
                $gatewayOrderId,
                (float) $booking->total_amount,
                'Priest booking ' . $booking->booking_number,
                [
                    'name' => trim($booking->first_name . ' ' . $booking->last_name),
                    'email' => $booking->email ?: $request->user()?->email,
                    'phone' => $booking->mobile,
                ],
                'priest'
            );

            return response()->json([
                'success' => true,
                'message' => 'Booking created. Please proceed with payment.',
                'booking_number' => $booking->booking_number,
                'order_id' => $gatewayOrderId,
                'amount' => (float) $booking->total_amount,
                'payu' => $payuForm,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            DB::transaction(function () use ($booking, $payment, $exception) {
                if ($payment) {
                    $payment->update([
                        'payment_status' => 'failed',
                        'gateway_response' => ['error' => $exception->getMessage()],
                    ]);
                }

                $booking->update([
                    'booking_status' => 'payment_failed',
                    'payment_status' => 'failed',
                    'payment_expires_at' => now(),
                ]);
            });

            return response()->json([
                'success' => false,
                'message' => 'Unable to initiate payment. Please try booking again.',
            ], 422);
        }
    }

    /**
     * The devotee is back from PayU (via the shared PayU return URL). The result is always
     * re-checked with PayU here; nothing in the URL is trusted.
     */
    public function paymentReturn(Request $request, PriestBookingPayments $payments)
    {
        $orderId = (string) $request->query('order_id', '');

        if ($orderId === '') {
            abort(400, 'Missing payment order ID.');
        }

        $payment = PriestBookingPayment::with('priestBooking.pujariProfile')
            ->where('gateway_order_id', $orderId)
            ->firstOrFail();

        try {
            $status = $payments->sync($payment);
        } catch (Throwable $exception) {
            report($exception);
            $status = 'pending';
        }

        return $this->paymentResultRedirect(
            $payment->priestBooking,
            match ($status) {
                'success' => 'success',
                'failed' => 'failed',
                default => 'pending',
            }
        );
    }

	/**
 * Display the successfully paid Priest Booking.
 */
public function success(string $slug)
{
    // Kept in the session (not flashed), so a refresh of the confirmation page still works.
    $bookingNumber = session('priest_booking_paid_number');

    if (!$bookingNumber) {
        return redirect()->route('priest.book', [
            'slug' => $slug,
        ]);
    }

    $booking = PriestBooking::with([
        'pujariProfile',
        'pujariService',
        'pujariAvailability',
        'payments',
    ])
        ->where('booking_number', $bookingNumber)
        ->where('payment_status', 'paid')
        ->first();

    if (!$booking) {
        abort(404);
    }

    // Pages opened before the slug change used the priest number; accept both.
    if (! in_array($slug, array_filter([$booking->pujariProfile->slug, $booking->pujariProfile->pujari_number]), true)) {
        abort(404);
    }

    // The payment address can be shared and opens this page too, so the customer's details and the Google Meet
    // link are shown only to the signed-in customer of the booking, or for a guest in the browser it was made in.
    // Anyone else, also a customer whose session was lost at PayU, sees only that the booking is confirmed.
    $isOwner = $booking->user_id
        ? auth()->id() === (int) $booking->user_id
        : (int) session(self::HOLD_SESSION_KEY) === $booking->id;
    return view('frontend.priests.booking-success', [
        'booking' => $booking,
        'isOwner' => $isOwner,
        'meet' => $isOwner ? BookingMeetings::details($booking) : null,
    ]);
}

    /**
     * Redirect the customer to the relevant Priest Booking page.
     */
    private function paymentResultRedirect(
        PriestBooking $booking,
        string $status
    ) {
        // The unique slug, so the redirect lands on the priest's clean address.
        $slug = $booking->pujariProfile->public_slug;

        $route = $status === 'success'
            ? 'priest.booking.success'
            : 'priest.book';

        if ($status === 'success') {
            session()->put('priest_booking_paid_number', $booking->booking_number);
        }

        // Trying again: open the same service and date.
        $again = $status === 'success' ? [] : array_filter([
            'service' => $booking->pujari_service_id,
            'package' => $booking->pujari_service_package_id,
            'date' => $booking->booking_date->toDateString(),
        ]);

        return redirect()->route($route, ['slug' => $slug] + $again)->with([
            'priest_booking_payment_status' => $status,
            'priest_booking_number' => $booking->booking_number,
        ]);
    }

}
