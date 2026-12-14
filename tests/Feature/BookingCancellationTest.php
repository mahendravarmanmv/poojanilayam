<?php

use App\Models\AstrologyBooking;
use App\Models\Booking;
use App\Models\CustomerBookingCancellation;
use App\Models\Notification;
use App\Models\PriestBooking;
use App\Services\Account\BookingCancellation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

/** A paid pooja booking for the user, starting $hours from now (IST). */
function cancelPoojaBooking($user, float $hours, string $mode = 'offline', string $status = 'confirmed', float $paid = 3000): Booking
{
    $start = now('Asia/Kolkata')->addMinutes((int) round($hours * 60));
    $currency = DB::table('currencies')->value('id') ?? DB::table('currencies')->insertGetId(['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'created_at' => now(), 'updated_at' => now()]);

    $booking = new Booking();
    $booking->forceFill([
        'customer_profile_id' => $user->customerProfile->id,
        'currency_id' => $currency,
        'booking_id' => 'PNB-T-' . strtoupper(uniqid()),
        'reference_id' => 'REF-T-' . strtoupper(uniqid()),
        'booking_type' => 'temple_pooja',
        'service_mode' => $mode,
        'status' => $status,
        'booking_date' => $start->toDateString(),
        'start_time' => $start->format('H:i:s'),
        'end_time' => $start->copy()->addHour()->format('H:i:s'),
        'pooja_amount' => $paid,
        'total_amount' => $paid,
        'devotee_name' => 'Account Tester',
        'payment_confirmed_at' => $paid > 0 ? now() : null,
        'confirmed_at' => $status === 'confirmed' ? now() : null,
    ])->save();

    if ($paid > 0) {
        DB::table('booking_payments')->insert([
            'booking_id' => $booking->id,
            'gateway' => 'cashfree',
            'gateway_order_id' => 'CF-T-' . uniqid(),
            'amount' => $paid,
            'currency' => 'INR',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return $booking->fresh();
}

function priestBookingIn($user, float $hours, array $attributes = []): PriestBooking
{
    $start = now('Asia/Kolkata')->addMinutes((int) round($hours * 60));

    return accountPriestBooking(array_merge([
        'user_id' => $user->id,
        'booking_date' => $start->toDateString(),
        'start_time' => $start->format('H:i:s'),
        'end_time' => $start->copy()->addHour()->format('H:i:s'),
        'total_amount' => 2000,
        'service_amount' => 2000,
    ], $attributes));
}

it('gives the in-person refund the policy promises: 100% over 72h, 50% from 24 to 72h, nothing under 24h', function (float $hours, int $percent) {
    $user = accountUser();
    $quote = app(BookingCancellation::class)->quote('pooja', cancelPoojaBooking($user, $hours));

    expect($quote['allowed'])->toBeTrue()
        ->and($quote['percent'])->toBe($percent)
        ->and($quote['refund'])->toBe(round(3000 * $percent / 100, 2));
})->with([
    'four days ahead' => [96, 100],
    'just over 72 hours' => [72.5, 100],
    'two days ahead' => [48, 50],
    'just over 24 hours' => [24.5, 50],
    'twelve hours ahead' => [12, 0],
]);

it('gives online poojas and astrology a full refund only more than 24 hours ahead', function () {
    $user = accountUser();
    $service = app(BookingCancellation::class);

    expect($service->quote('pooja', cancelPoojaBooking($user, 30, 'online'))['percent'])->toBe(100)
        ->and($service->quote('pooja', cancelPoojaBooking($user, 20, 'online'))['percent'])->toBe(0)
        ->and($service->quote('pooja', cancelPoojaBooking($user, 48, 'online'))['rule'])->toBe('digital_24h');

    $astrology = new AstrologyBooking();
    $astrology->forceFill([
        'id' => 0,
        'status' => 'confirmed',
        'booking_date' => now('Asia/Kolkata')->addDays(2)->toDateString(),
        'start_time' => '10:00:00',
        'total_amount' => 1100,
        'payment_confirmed_at' => now(),
    ]);
    expect($service->quote('astrology', $astrology))->toMatchArray(['allowed' => true, 'percent' => 100, 'refund' => 1100.0]);
});

it('refunds in full when the payment came in after the slot was taken', function () {
    $user = accountUser();
    $quote = app(BookingCancellation::class)->quote('pooja', cancelPoojaBooking($user, 10, 'offline', 'payment_received_pending_resolution'));

    expect($quote)->toMatchArray(['allowed' => true, 'percent' => 100, 'rule' => 'our_side']);
});

it('blocks cancelling a completed, started or already cancelled booking', function () {
    $user = accountUser();
    $service = app(BookingCancellation::class);

    expect($service->quote('pooja', cancelPoojaBooking($user, 48, 'offline', 'completed'))['allowed'])->toBeFalse()
        ->and($service->quote('pooja', cancelPoojaBooking($user, -1))['allowed'])->toBeFalse()
        ->and($service->quote('pooja', cancelPoojaBooking($user, 48, 'offline', 'cancelled'))['allowed'])->toBeFalse();
});

it('lets a devotee cancel a pooja booking, records the refund, history and notification, and frees the slot', function () {
    $user = accountUser();
    $booking = cancelPoojaBooking($user, 48);

    $scheduleId = DB::table('temple_pooja_schedules')->value('id');
    $slotId = null;
    if ($scheduleId) {
        $slotId = DB::table('booking_slots')->insertGetId([
            'temple_pooja_schedule_id' => $scheduleId,
            'slot_date' => $booking->booking_date->toDateString(),
            'start_time' => $booking->start_time,
            'end_time' => $booking->end_time,
            'capacity' => 2,
            'booked_count' => 1,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $booking->forceFill(['booking_slot_id' => $slotId])->save();
    }

    $this->actingAs($user)
        ->get(route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]))
        ->assertOk()
        ->assertSee('Cancel booking')
        ->assertSee('1,500.00');

    $this->post(route('dashboard.bookings.cancel', ['type' => 'pooja', 'reference' => $booking->booking_id]), [
        'reason' => 'Travelling that week',
        'confirm' => '1',
    ])->assertRedirect(route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]))
        ->assertSessionHas('success');

    $record = CustomerBookingCancellation::query()->where('booking_type', 'pooja')->where('booking_id', $booking->id)->firstOrFail();

    expect($booking->fresh()->status)->toBe('cancelled')
        ->and($record->refund_percent)->toBe(50)
        ->and((float) $record->refund_amount)->toBe(1500.0)
        ->and($record->refund_status)->toBe('pending')
        ->and($record->reason)->toBe('Travelling that week')
        ->and(DB::table('booking_status_histories')->where('booking_id', $booking->id)->where('to_status', 'cancelled')->exists())->toBeTrue()
        ->and(DB::table('booking_cancellations')->where('booking_id', $booking->id)->value('refund_status'))->toBe('pending')
        ->and(Notification::query()->where('user_id', $user->id)->where('event_type', 'booking.cancelled')->exists())->toBeTrue();

    if ($slotId) {
        expect((int) DB::table('booking_slots')->where('id', $slotId)->value('booked_count'))->toBe(0);
    }

    $this->get(route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]))
        ->assertOk()
        ->assertSee('Booking cancelled')
        ->assertSee('Refund pending')
        ->assertDontSee('data-bs-target="#acCancelModal"', false);

    // A second attempt is refused.
    $this->post(route('dashboard.bookings.cancel', ['type' => 'pooja', 'reference' => $booking->booking_id]), ['confirm' => '1'])
        ->assertSessionHasErrors('cancel');
    expect(CustomerBookingCancellation::query()->where('booking_id', $booking->id)->count())->toBe(1);
});

it('cancels a priest booking with no refund under 24 hours and an unpaid one with nothing due', function () {
    $user = accountUser();
    $late = priestBookingIn($user, 10);
    $unpaid = priestBookingIn($user, 100, ['booking_status' => 'pending_payment', 'payment_status' => 'pending', 'payment_expires_at' => now()->addMinutes(10)]);

    $this->actingAs($user)->post(route('dashboard.bookings.cancel', ['type' => 'priest', 'reference' => $late->booking_number]), ['confirm' => '1'])
        ->assertSessionHasNoErrors();
    $this->post(route('dashboard.bookings.cancel', ['type' => 'priest', 'reference' => $unpaid->booking_number]), ['confirm' => '1'])
        ->assertSessionHasNoErrors();

    expect($late->fresh()->booking_status)->toBe('cancelled')
        ->and(CustomerBookingCancellation::query()->where('booking_type', 'priest')->where('booking_id', $late->id)->value('refund_status'))->toBe('not_applicable')
        ->and((float) CustomerBookingCancellation::query()->where('booking_type', 'priest')->where('booking_id', $unpaid->id)->value('paid_amount'))->toBe(0.0)
        ->and(CustomerBookingCancellation::query()->where('booking_type', 'priest')->where('booking_id', $unpaid->id)->value('policy_rule'))->toBe('unpaid');
});

it('needs the confirmation tick and never lets a devotee cancel someone else\'s booking', function () {
    $user = accountUser();
    $mine = priestBookingIn($user, 100);
    $theirs = priestBookingIn(accountUser(), 100);

    $this->actingAs($user)->post(route('dashboard.bookings.cancel', ['type' => 'priest', 'reference' => $mine->booking_number]), [])
        ->assertSessionHasErrors('confirm');
    expect($mine->fresh()->booking_status)->toBe('confirmed');

    $this->post(route('dashboard.bookings.cancel', ['type' => 'priest', 'reference' => $theirs->booking_number]), ['confirm' => '1'])
        ->assertNotFound();
    expect($theirs->fresh()->booking_status)->toBe('confirmed');
});

it('keeps guests away from cancelling', function () {
    $this->post(route('dashboard.bookings.cancel', ['type' => 'priest', 'reference' => 'PRB-NOPE']), ['confirm' => '1'])
        ->assertRedirect();
});
