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

/* New bookings are saved as online (App\Services\Booking\ServiceMode); older ones keep the 72/24 hour rule. */

it('gives new pooja and priest bookings the online rule and leaves older ones on theirs', function (string $type, ?string $mode, int $seconds, int $percent, string $rule) {
    $this->travelTo(Carbon::parse('2027-02-10 22:30:00', 'Asia/Kolkata')); // the start is on another day in India than in UTC
    $user = accountUser();
    $start = now('Asia/Kolkata')->addSeconds($seconds);
    $when = ['booking_date' => $start->toDateString(), 'start_time' => $start->format('H:i:s')];
    // ₹85 paid: 100.00 less 27.97 discount, plus 18% tax. Everything paid counts, tax included.
    if ($type === 'pooja') {
        $booking = cancelPoojaBooking($user, 100, $mode, 'confirmed', 85);
        $booking->forceFill($when + ['pooja_amount' => 100, 'discount_amount' => 27.97, 'tax_amount' => 12.97])->save();
    } else {
        $booking = priestBookingIn($user, 100, $when + ['service_amount' => 72.03, 'tax_amount' => 12.97, 'total_amount' => 85, 'service_mode' => $mode]);
    }
    $refund = round(85 * $percent / 100, 2);

    $quote = app(BookingCancellation::class)->quote($type, $booking->fresh());
    expect($quote)->toMatchArray(['allowed' => true, 'paid' => 85.0, 'percent' => $percent, 'refund' => $refund, 'rule' => $rule]);

    // The page, the saved record, the emails and My Bookings all say the same.
    Illuminate\Support\Facades\Mail::fake();
    Illuminate\Support\Facades\Notification::fake();
    Illuminate\Support\Facades\Http::preventStrayRequests();
    config(['mail.admin_address' => 'team@example.test']);
    $at = ['type' => $type, 'reference' => $type === 'priest' ? $booking->booking_number : $booking->booking_id];
    $this->actingAs($user)->get(route('dashboard.bookings.show', $at))->assertOk()->assertSee($quote['rule_text'])
        ->assertSee('name="shown_refund" value="' . $refund . '"', false)->assertSeeInOrder(['You get back', '₹' . number_format($refund, 2)]);
    $this->post(route('dashboard.bookings.cancel', $at), ['confirm' => '1', 'shown_refund' => (string) $refund])->assertSessionHasNoErrors();

    $record = BookingCancellation::forBooking($type, $booking->id);
    expect((float) $record->refund_amount)->toBe($refund)->and((float) $record->paid_amount)->toBe(85.0)->and($record->refund_percent)->toBe($percent)->and($record->policy_rule)->toBe($rule)
        ->and($record->refund_status)->toBe($refund > 0 ? 'pending' : 'not_applicable')->and($record->refund_processed_at)->toBeNull()
        ->and($booking->fresh()->service_mode)->toBe($mode);
    Illuminate\Support\Facades\Mail::assertSent(App\Mail\BookingCancelledMail::class, fn ($mail) => str_contains($mail->render(), '₹' . number_format($refund, 2) . ' (' . $percent . '%)'));
    Illuminate\Support\Facades\Notification::assertSentOnDemand(App\Notifications\BookingCancelledAlert::class,
        fn ($alert) => str_contains((string) $alert->toMail((object) [])->render(), '₹' . number_format($refund, 2) . ' (' . $percent . '%)'));
    $this->get(route('dashboard.bookings.show', $at))->assertOk()->assertSee('Refund (' . $percent . '%)');
})->with([
    'new pooja, four days' => ['pooja', 'online', 345600, 100, 'digital_24h'],
    'older pooja, four days' => ['pooja', 'offline', 345600, 100, 'in_person_72h'],
    'new priest, four days' => ['priest', 'online', 345600, 100, 'digital_24h'],
    'older priest, four days' => ['priest', null, 345600, 100, 'in_person_72h'],
    'new pooja, 45.9 hours' => ['pooja', 'online', 165240, 100, 'digital_24h'],
    'older pooja, 45.9 hours' => ['pooja', 'offline', 165240, 50, 'in_person_72h'],
    'new priest, 45.9 hours' => ['priest', 'online', 165240, 100, 'digital_24h'],
    'older priest, 45.9 hours' => ['priest', null, 165240, 50, 'in_person_72h'],
    'new pooja, a second over 24 hours' => ['pooja', 'online', 86401, 100, 'digital_24h'],
    'older pooja, a second over 24 hours' => ['pooja', 'offline', 86401, 50, 'in_person_72h'],
    'new priest, a second over 24 hours' => ['priest', 'online', 86401, 100, 'digital_24h'],
    'older priest, a second over 24 hours' => ['priest', null, 86401, 50, 'in_person_72h'],
    'new pooja, a minute under 24 hours' => ['pooja', 'online', 86340, 0, 'digital_24h'],
    'older pooja, a minute under 24 hours' => ['pooja', 'offline', 86340, 0, 'in_person_72h'],
    'new priest, a minute under 24 hours' => ['priest', 'online', 86340, 0, 'digital_24h'],
    'older priest, a minute under 24 hours' => ['priest', null, 86340, 0, 'in_person_72h'],
    'new pooja, an hour' => ['pooja', 'online', 3600, 0, 'digital_24h'],
    'older pooja, an hour' => ['pooja', 'offline', 3600, 0, 'in_person_72h'],
    'new priest, an hour' => ['priest', 'online', 3600, 0, 'digital_24h'],
    'older priest, an hour' => ['priest', null, 3600, 0, 'in_person_72h'],
]);

it('never cancels at another refund than the customer saw', function () {
    $user = accountUser();
    $booking = priestBookingIn($user, 24.05, ['service_mode' => 'online']);
    $at = ['type' => 'priest', 'reference' => $booking->booking_number];
    $this->actingAs($user)->get(route('dashboard.bookings.show', $at))->assertOk()->assertSee('name="shown_refund" value="2000"', false);

    $this->travel(10)->minutes(); // the 24 hour limit passes while the page is open
    $this->post(route('dashboard.bookings.cancel', $at), ['confirm' => '1', 'shown_refund' => '2000'])->assertSessionHasErrors('cancel');
    expect($booking->fresh()->booking_status)->toBe('confirmed')->and(BookingCancellation::forBooking('priest', $booking->id))->toBeNull();

    $this->get(route('dashboard.bookings.show', $at))->assertOk()->assertSee('name="shown_refund" value="0"', false);
    $this->post(route('dashboard.bookings.cancel', $at), ['confirm' => '1', 'shown_refund' => '0'])->assertSessionHasNoErrors();
    expect((float) BookingCancellation::forBooking('priest', $booking->id)->refund_amount)->toBe(0.0);
});

it('blocks online bookings that have started and refunds our own failures in full', function () {
    $user = accountUser();
    $service = app(BookingCancellation::class);

    expect($service->quote('priest', priestBookingIn($user, -0.1, ['service_mode' => 'online']))['allowed'])->toBeFalse()
        ->and($service->quote('pooja', cancelPoojaBooking($user, -0.1, 'online'))['allowed'])->toBeFalse()
        ->and($service->quote('priest', priestBookingIn($user, 5, ['service_mode' => 'online', 'booking_status' => 'payment_review'])))->toMatchArray(['percent' => 100, 'rule' => 'our_side'])
        ->and($service->quote('pooja', cancelPoojaBooking($user, 5, 'online', 'payment_received_pending_resolution')))->toMatchArray(['percent' => 100, 'rule' => 'our_side'])
        // Ready for home visits, and for a server without the new column.
        ->and($service->quote('priest', priestBookingIn($user, 48, ['service_mode' => 'home']))['percent'])->toBe(50)
        ->and($service->quote('priest', PriestBooking::query()->select(array_diff(Illuminate\Support\Facades\Schema::getColumnListing('priest_bookings'), ['service_mode']))->find(priestBookingIn($user, 48)->id))['percent'])->toBe(50);
});

it('publishes the same rule in the Refund Policy and Terms', function () {
    $this->get(route('refund'))->assertOk()->assertSee('Full refund 24+ hours ahead')->assertSee('More than 24 hours before')->assertSee('Earlier bookings')
        ->assertSee('performed <strong>online</strong>', false)->assertDontSee('72+ hours')->assertSee('No-show')
        ->assertSee('you have not joined the Google Meet call within 30 minutes after the booked start time')->assertDontSee('venue')->assertSee('do not join within 10 minutes')
        ->assertSee('the priest does not join the call within 30 minutes of the booked time')->assertDontSee('60 minutes');
    $this->get(route('terms'))->assertOk()->assertSee('more than <strong>24 hours</strong> before the start time', false)->assertSee('We do not offer home visits at present')
        ->assertSee('If you have not joined the Google Meet call within 30 minutes after the booked start time')->assertDontSee('venue');
});
