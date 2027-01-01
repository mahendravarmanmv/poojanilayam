<?php

use App\Models\PriestBooking;
use App\Models\PujariProfile;
use App\Models\PujariService;
use App\Models\User;
use App\Services\Priests\PriestSlotService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A bookable priest: approved, open every day 06:00-12:00 IST, with one active 90-minute service.
 *
 * @return array{0: PujariProfile, 1: PujariService}
 */
function bookablePriest(): array
{
    $tag = 'Zb' . Str::lower(Str::random(6));

    $user = User::query()->forceCreate([
        'name' => "Priest {$tag}",
        'email' => 'priest-' . Str::lower(Str::random(10)) . '@example.test',
        'password' => bcrypt(Str::random(20)),
        'status' => 'active',
    ]);

    $priest = PujariProfile::query()->forceCreate([
        'user_id' => $user->id,
        'pujari_number' => 'TB' . Str::upper(Str::random(8)),
        'display_name' => "Sri {$tag} Sharma",
        'experience_years' => 10,
        'profile_status' => 'active',
        'verification_status' => 'approved',
        'is_active' => true,
    ]);

    foreach (range(0, 6) as $day) {
        DB::table('pujari_availabilities')->insert([
            'pujari_profile_id' => $priest->id, 'availability_type' => 'recurring', 'day_of_week' => $day,
            'start_time' => '06:00:00', 'end_time' => '12:00:00', 'status' => 'available',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    $service = PujariService::query()->create([
        'pujari_profile_id' => $priest->id,
        'service_name' => 'Ganapathi Homam',
        'price' => 3100,
        'duration_minutes' => 90,
        'is_active' => true,
    ]);

    return [$priest, $service];
}

function priestBookingPayload(PujariProfile $priest, PujariService $service, array $overrides = []): array
{
    $day = Carbon::now(PriestSlotService::TIMEZONE)->addDays(3);
    $date = $day->toDateString();
    $availabilityId = DB::table('pujari_availabilities')
        ->where('pujari_profile_id', $priest->id)
        ->where('day_of_week', $day->dayOfWeek)
        ->value('id');

    return array_merge([
        'service_choice' => $service->id,
        'booking_date' => $date,
        'availability_id' => $availabilityId,
        'start_time' => '07:30:00',
        'end_time' => '09:00:00',
        'first_name' => 'Ravi',
        'last_name' => 'Kumar',
        'email' => 'ravi-' . Str::lower(Str::random(6)) . '@example.test',
        'mobile' => '9876543210',
        'address' => '12 Temple Street',
        'city' => 'Hyderabad',
        'state' => 'Telangana',
        'pincode' => '500001',
        'terms_accepted' => '1',
    ], $overrides);
}

function fakePriestPayu(): void
{
    fakePayuKeys();
}

it('lists only active priced services on the booking page', function () {
    [$priest, $service] = bookablePriest();
    PujariService::query()->create([
        'pujari_profile_id' => $priest->id, 'service_name' => 'Hidden Inactive Service',
        'price' => 500, 'duration_minutes' => 60, 'is_active' => false,
    ]);

    $this->get(route('priest.book', ['slug' => $priest->slug]))
        ->assertOk()
        ->assertSee('Ganapathi Homam')
        ->assertDontSee('Hidden Inactive Service')
        ->assertDontSee('No services are currently available');
});

it('shows a friendly empty state when a priest has no services', function () {
    [$priest, $service] = bookablePriest();
    $service->update(['is_active' => false]);

    $this->get(route('priest.book', ['slug' => $priest->slug]))
        ->assertOk()
        ->assertSee('Online booking opens soon');
});

it('creates a pending booking with the server price and starts payment', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();

    $payload = priestBookingPayload($priest, $service, ['sankalpam' => 'Ravi <b>and</b> Lakshmi, Bharadwaja gotram']);

    $this->postJson(route('priest.booking.store', ['slug' => $priest->slug]), $payload)
        ->assertOk()
        ->assertJson(['success' => true])
        ->assertJsonStructure(['payu' => ['action', 'fields' => ['key', 'txnid', 'amount', 'hash', 'surl', 'furl']], 'order_id', 'booking_number']);

    $booking = PriestBooking::query()->where('email', $payload['email'])->firstOrFail();
    expect($booking->booking_status)->toBe('pending_payment')
        ->and((float) $booking->service_amount)->toBe(3100.0)
        ->and($booking->service_mode)->toBe(PriestBooking::supportsServiceMode() ? 'online' : null) // the online refund rule
        ->and($booking->sankalpam)->toBe('Ravi and Lakshmi, Bharadwaja gotram')
        ->and((new App\Mail\PriestBookingNoticeMail($priest, $booking))->render())->toContain('Bharadwaja gotram')
        ->and($booking->pujari_profile_id)->toBe($priest->id)
        ->and(substr((string) $booking->start_time, 0, 5))->toBe('07:30');
});

it('refuses a slot that is already booked and paid', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();

    $payload = priestBookingPayload($priest, $service);
    $this->postJson(route('priest.booking.store', ['slug' => $priest->slug]), $payload)->assertOk();
    PriestBooking::query()->where('email', $payload['email'])->update(['booking_status' => 'confirmed', 'payment_status' => 'paid']);

    $this->postJson(route('priest.booking.store', ['slug' => $priest->slug]), priestBookingPayload($priest, $service, [
        'email' => 'second-' . Str::lower(Str::random(6)) . '@example.test',
    ]))->assertStatus(422);
});

it('rejects past dates, off-grid times and bad contact details', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();
    $url = route('priest.booking.store', ['slug' => $priest->slug]);

    $this->postJson($url, priestBookingPayload($priest, $service, [
        'booking_date' => Carbon::now(PriestSlotService::TIMEZONE)->subDay()->toDateString(),
    ]))->assertStatus(422);

    $this->postJson($url, priestBookingPayload($priest, $service, ['start_time' => '07:10:00', 'end_time' => '08:40:00']))
        ->assertStatus(422);

    $this->postJson($url, priestBookingPayload($priest, $service, ['end_time' => '10:00:00']))
        ->assertStatus(422);

    $this->postJson($url, priestBookingPayload($priest, $service, ['mobile' => '12345', 'pincode' => '000000']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['mobile', 'pincode']);

    expect(PriestBooking::query()->where('pujari_profile_id', $priest->id)->count())->toBe(0);
});

it('hides a booked time from the slots offered on the booking page', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();

    $payload = priestBookingPayload($priest, $service);
    $this->postJson(route('priest.booking.store', ['slug' => $priest->slug]), $payload)->assertOk();
    $this->flushSession(); // another visitor

    $html = $this->get(route('priest.book', ['slug' => $priest->slug]))->assertOk()->getContent();
    preg_match('#"' . $payload['booking_date'] . '":(\[\[.*?\]\])#', $html, $match);
    $starts = collect(json_decode($match[1], true))->pluck(1);

    expect($starts)->not->toContain('07:30')
        ->and($starts)->toContain('06:00')
        ->and($starts)->toContain('09:00');
});

it('links a priest booking to the signed-in devotee when it is created', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();
    $user = (function () { $u = User::query()->forceCreate(['name' => 'Signed In Devotee', 'email' => 'signed-' . Str::lower(Str::random(8)) . '@example.test', 'password' => bcrypt('Secret#12345'), 'status' => 'active']); $u->forceFill(['email_verified_at' => now()])->save(); \App\Models\CustomerProfile::create(['user_id' => $u->id, 'customer_number' => 'CUST-PB-' . $u->id, 'profile_status' => 'complete', 'is_booking_eligible' => true]); return $u; })();

    $payload = priestBookingPayload($priest, $service, ['email' => 'typed-' . uniqid() . '@example.test']);
    $this->actingAs($user)->postJson(route('priest.booking.store', ['slug' => $priest->slug]), $payload)->assertOk();

    $booking = PriestBooking::query()->where('email', $payload['email'])->firstOrFail();
    expect($booking->user_id)->toBe($user->id);
    $this->get(route('dashboard.bookings', ['tab' => 'all']))->assertOk()->assertSee($booking->booking_number);
});
it('confirms the booking once PayU verifies the payment, however often PayU calls back', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();

    $payload = priestBookingPayload($priest, $service);
    $orderId = $this->postJson(route('priest.booking.store', ['slug' => $priest->slug]), $payload)->assertOk()->json('order_id');
    $booking = PriestBooking::query()->where('email', $payload['email'])->firstOrFail();
    $amount = (float) $booking->total_amount;

    $mihpayid = (string) random_int(100000000000, 999999999999);
    fakePayu('success', $amount, $mihpayid);
    $this->post(route('payu.return'), payuPost($orderId, 'success', $amount, 'priest'))
        ->assertRedirect(route('priest.booking.payment.return', ['order_id' => $orderId]));
    $this->get(route('priest.booking.payment.return', ['order_id' => $orderId]))
        ->assertRedirect(route('priest.booking.success', ['slug' => $priest->fresh()->public_slug]));
    $this->post(route('payu.webhook'), payuPost($orderId, 'success', $amount, 'priest'))->assertOk();

    $booking->refresh();
    expect($booking->payment_status)->toBe('paid')->and($booking->booking_status)->toBe('confirmed')
        ->and($booking->payments()->where('payment_status', 'success')->value('gateway_payment_id'))->toBe($mihpayid);
});

it('frees the time again when PayU reports the payment failed', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();

    $payload = priestBookingPayload($priest, $service);
    $orderId = $this->postJson(route('priest.booking.store', ['slug' => $priest->slug]), $payload)->assertOk()->json('order_id');

    fakePayu('failure', 3100);
    $this->get(route('priest.booking.payment.return', ['order_id' => $orderId]))
        // The same service and date open again.
        ->assertRedirect(route('priest.book', ['slug' => $priest->fresh()->public_slug, 'service' => $service->id, 'date' => $payload['booking_date']]));

    $booking = PriestBooking::query()->where('email', $payload['email'])->firstOrFail();
    expect($booking->booking_status)->toBe('payment_failed')->and($booking->payment_status)->toBe('failed');
});

it('lets the devotee who left the payment page book the same time again', function () {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();
    fakePayu('not found');
    $url = route('priest.booking.store', ['slug' => $priest->slug]);
    $payload = priestBookingPayload($priest, $service);
    $starts = function () use ($priest, $payload) {
        preg_match('#"' . $payload['booking_date'] . '":(\[\[.*?\]\])#', $this->get(route('priest.book', ['slug' => $priest->slug]))->getContent(), $match);

        return collect(json_decode($match[1], true))->pluck(1);
    };

    $this->postJson($url, $payload)->assertOk();
    $first = PriestBooking::query()->where('email', $payload['email'])->firstOrFail();
    expect($starts())->toContain('07:30');

    $this->postJson($url, $payload)->assertOk();
    expect($first->fresh()->payment_expires_at->lte(now()))->toBeTrue()
        ->and(PriestBooking::query()->where('email', $payload['email'])->where('payment_expires_at', '>', now())->count())->toBe(1);

    // Anyone else still finds the time taken.
    $this->flushSession();
    expect($starts())->not->toContain('07:30');
    $this->postJson($url, priestBookingPayload($priest, $service))->assertStatus(422)->assertJsonValidationErrors('start_time');
});

it('keeps the first booking while its payment is still being processed or cannot be checked', function (string $state) {
    [$priest, $service] = bookablePriest();
    fakePriestPayu();
    $url = route('priest.booking.store', ['slug' => $priest->slug]);
    $payload = priestBookingPayload($priest, $service);
    $this->postJson($url, $payload)->assertOk();

    if ($state === 'unreachable') {
        \Illuminate\Support\Facades\Http::fake(fn () => \Illuminate\Support\Facades\Http::response('down', 503));
    } else {
        fakePayu($state, 3100);
    }

    $this->postJson($url, $payload)->assertStatus(422)->assertJsonValidationErrors('start_time')
        ->assertJsonFragment(['Your earlier payment for this time is still being processed, so please do not pay again. Check your email or try again in 15 minutes.']);

    $bookings = PriestBooking::query()->where('email', $payload['email'])->get();
    expect($bookings)->toHaveCount(1)->and($bookings[0]->payment_expires_at->isFuture())->toBeTrue();
})->with(['pending', 'success', 'unreachable']);
