<?php

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Pooja;
use App\Models\User;
use App\Services\Booking\BookingAvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->currencyId = DB::table('currencies')->where('code', 'INR')->value('id') ?? DB::table('currencies')->insertGetId([
        'code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('currencies')->where('id', $this->currencyId)->update(['is_active' => true]);
    DB::table('tax_module')->where('module', 'poojas')->update(['is_enabled' => false]);

    $this->pooja = Pooja::query()->forceCreate([
        'pooja_code' => 'BK' . Str::upper(Str::random(8)), 'name' => 'Booking Homam', 'slug' => 'booking-homam-' . Str::lower(Str::random(5)),
        'short_description' => 'Short', 'description' => 'Long', 'duration_minutes' => 60, 'status' => 'active', 'is_active' => true,
    ]);
    $this->pricingId = DB::table('pooja_pricing')->insertGetId([
        'pooja_id' => $this->pooja->id, 'currency_id' => $this->currencyId, 'pricing_type' => 'base', 'amount' => 1000, 'discount_amount' => 100,
        'includes_samagri' => false, 'is_default' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $extraId = DB::table('pooja_extras')->insertGetId(['pooja_id' => $this->pooja->id, 'name' => 'Offerings', 'code' => 'BK-' . Str::random(5), 'selection_type' => 'multiple', 'is_required' => false, 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $this->optionId = DB::table('pooja_extra_options')->insertGetId(['pooja_extra_id' => $extraId, 'name' => 'Annadanam', 'code' => 'BK-AN-' . Str::random(4), 'price' => 250, 'currency_id' => $this->currencyId, 'sort_order' => 1, 'is_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $taxId = DB::table('taxes')->insertGetId(['name' => 'GST', 'code' => 'BK-GST-' . Str::random(4), 'percentage' => 18, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('tax_module')->insert(['tax_id' => $taxId, 'module' => 'poojas', 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()]);

    $this->day = BookingAvailabilityService::today()->addDays(2)->toDateString();
    $scheduleId = DB::table('temple_pooja_schedules')->insertGetId([
        'pooja_id' => $this->pooja->id, 'schedule_type' => 'specific', 'schedule_date' => $this->day, 'start_time' => '06:00', 'end_time' => '08:00',
        'slot_duration_minutes' => 60, 'capacity' => 2, 'status' => 'active', 'timezone' => 'Asia/Kolkata', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->slotId = DB::table('booking_slots')->insertGetId(['temple_pooja_schedule_id' => $scheduleId, 'slot_date' => $this->day, 'start_time' => '06:00', 'end_time' => '07:00', 'capacity' => 2, 'booked_count' => 0, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);

    $this->user = User::query()->forceCreate(['name' => 'Booking Tester', 'email' => 'bk-' . Str::random(8) . '@example.test', 'mobile' => '9' . random_int(100000000, 999999999), 'password' => bcrypt(Str::random(12)), 'status' => 'active', 'email_verified_at' => now()]);
    DB::table('customer_profiles')->insert(['user_id' => $this->user->id, 'customer_number' => 'BK' . Str::upper(Str::random(8)), 'profile_status' => 'complete', 'is_booking_eligible' => true, 'created_at' => now(), 'updated_at' => now()]);
});

it('opens the booking page on the first day with slots, with packages, add-ons and taxes', function () {
    $this->actingAs($this->user)->get(route('pooja.book', $this->pooja->slug))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('value="' . $this->day . '"', false)
        ->assertSee('06:00 AM')
        ->assertSee('Annadanam')
        ->assertSee('"percentage":18', false)
        ->assertSee('Standard')
        ->assertDontSee('style="', false);
});

it('hides slots of today whose time has passed', function () {
    Carbon::setTestNow(Carbon::parse($this->day . ' 06:30', 'Asia/Kolkata'));

    $this->actingAs($this->user)->getJson(route('pooja.book.slots', ['slug' => $this->pooja->slug, 'date' => $this->day]))
        ->assertOk()->assertJsonCount(0, 'slots');

    Carbon::setTestNow();
});

it('creates a pending booking with the right totals and opens the payment page', function () {
    fakePayuKeys();

    $response = $this->actingAs($this->user)->post(route('pooja.book.store', $this->pooja->slug), [
        'booking_slot_id' => $this->slotId,
        'pooja_pricing_id' => $this->pricingId,
        'devotee_name' => 'Booking Tester',
        'devotee_phone' => '9876543210',
        'devotee_email' => 'tester@example.test',
        'extras' => [['pooja_extra_option_id' => $this->optionId, 'quantity' => 1]],
        'sankalpam' => ['gotram' => 'Kasyapa'],
        'booking_terms' => '1',
    ]);

    $response->assertSessionHasNoErrors();
    expect(session('error'))->toBeNull();
    $booking = Booking::query()->where('pooja_id', $this->pooja->id)->sole();
    // 900 package + 250 add-on = 1150, GST 18% = 207, total 1357
    expect((float) $booking->total_amount)->toBe(1357.0)
        ->and((float) $booking->tax_amount)->toBe(207.0)
        ->and($booking->status)->toBe('pending_payment')
        ->and($booking->package_name)->toBe('Standard');

    $payment = BookingPayment::query()->where('booking_id', $booking->id)->sole();
    $response->assertRedirect(route('pooja.booking.payment.checkout', $payment->id));
    expect($payment->gateway)->toBe('payu');

    // The pay page carries the signed PayU form for the exact total.
    $this->actingAs($this->user)->get(route('pooja.booking.payment.checkout', $payment->id))
        ->assertOk()
        ->assertSee('https://test.payu.in/_payment', false)
        ->assertSee('value="1357.00"', false)
        ->assertSee('value="' . $payment->gateway_order_id . '"', false)
        ->assertDontSee('style="', false);

    // Not pending any more: back to My Bookings instead of an error page.
    $payment->update(['payment_status' => 'paid']);
    $this->actingAs($this->user)->get(route('pooja.booking.payment.checkout', $payment->id))->assertRedirect(route('dashboard.bookings'));
});

it('rejects an invalid mobile number', function () {
    $this->actingAs($this->user)->from(route('pooja.book', $this->pooja->slug))->post(route('pooja.book.store', $this->pooja->slug), [
        'booking_slot_id' => $this->slotId, 'pooja_pricing_id' => $this->pricingId, 'devotee_name' => 'X',
        'devotee_phone' => 'abc', 'devotee_email' => 'x@example.test', 'booking_terms' => '1',
    ])->assertSessionHasErrors('devotee_phone');
});

it('asks the devotee to review add-ons when one was hidden in admin meanwhile', function () {
    DB::table('pooja_extra_options')->where('id', $this->optionId)->update(['is_active' => false]);

    $this->actingAs($this->user)->from(route('pooja.book', $this->pooja->slug))->post(route('pooja.book.store', $this->pooja->slug), [
        'booking_slot_id' => $this->slotId, 'pooja_pricing_id' => $this->pricingId, 'devotee_name' => 'Booking Tester',
        'devotee_phone' => '9876543210', 'devotee_email' => 'tester@example.test',
        'extras' => [['pooja_extra_option_id' => $this->optionId, 'quantity' => 1]], 'booking_terms' => '1',
    ])->assertRedirect(route('pooja.book', $this->pooja->slug))
        ->assertSessionHas('error', fn ($message) => str_contains($message, 'no longer offered'));

    expect(Booking::query()->where('pooja_id', $this->pooja->id)->exists())->toBeFalse();
});

it('frees the slot again when PayU reports the payment failed', function () {
    fakePayuKeys();
    $this->actingAs($this->user)->post(route('pooja.book.store', $this->pooja->slug), [
        'booking_slot_id' => $this->slotId, 'pooja_pricing_id' => $this->pricingId, 'devotee_name' => 'Booking Tester',
        'devotee_phone' => '9876543210', 'devotee_email' => 'tester@example.test', 'booking_terms' => '1',
    ])->assertSessionHasNoErrors();
    $booking = Booking::query()->where('pooja_id', $this->pooja->id)->sole();
    $payment = BookingPayment::query()->where('booking_id', $booking->id)->sole();

    fakePayu('failure', (float) $payment->amount);
    $this->post(route('payu.return'), payuPost($payment->gateway_order_id, 'failure', (float) $payment->amount, 'pooja'))
        ->assertRedirect(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]));
    $this->actingAs($this->user)->get(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]))
        ->assertRedirect(route('pooja.book', ['slug' => $this->pooja->slug, 'pricing' => $this->pricingId, 'date' => $this->day]));

    expect($booking->fresh()->status)->toBe('payment_failed')
        ->and($payment->fresh()->payment_status)->toBe('failed')
        ->and(DB::table('booking_slot_locks')->where('booking_id', $booking->id)->whereNull('released_at')->count())->toBe(0);
});

/** Books the beforeEach slot as the signed-in devotee and returns [booking, payment]. */
function bookPoojaSlot($test, array $extra = []): array
{
    $test->actingAs($test->user)->from(route('pooja.book', $test->pooja->slug))->post(route('pooja.book.store', $test->pooja->slug), array_merge([
        'booking_date' => $test->day,
        'booking_slot_id' => $test->slotId, 'pooja_pricing_id' => $test->pricingId, 'devotee_name' => 'Booking Tester',
        'devotee_phone' => '9876543210', 'devotee_email' => 'tester@example.test', 'booking_terms' => '1',
    ], $extra))->assertSessionHasNoErrors();
    $booking = Booking::query()->where('pooja_id', $test->pooja->id)->latest('id')->firstOrFail();

    return [$booking, BookingPayment::query()->where('booking_id', $booking->id)->sole()];
}

it('reopens the booking page with the same choices after a failed payment', function () {
    fakePayuKeys();
    [$booking, $payment] = bookPoojaSlot($this, ['sankalpam' => ['gotram' => 'Kasyapa'], 'extras' => [['pooja_extra_option_id' => $this->optionId, 'quantity' => 3]]]);
    fakePayu('failure', (float) $payment->amount);

    $this->get(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]))
        ->assertRedirect(route('pooja.book', ['slug' => $this->pooja->slug, 'pricing' => $this->pricingId, 'date' => $this->day]))
        ->assertSessionHas('error');

    $html = $this->get(route('pooja.book', $this->pooja->slug))->assertOk()
        ->assertSee('Your payment was not completed')
        ->assertSee('value="Kasyapa"', false)
        ->assertSee('data-selected-slot-id="' . $this->slotId . '"', false)
        ->getContent();
    expect($html)->toMatch('/id="slot' . $this->slotId . '"[^>]*checked/')
        ->and($html)->toMatch('/\[quantity\]" value="3"/');
});

it('does not hand the typed details to anyone else holding the return link', function () {
    fakePayuKeys();
    [, $payment] = bookPoojaSlot($this);
    fakePayu('failure', (float) $payment->amount);
    auth()->logout();

    $this->get(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]))
        ->assertRedirect()->assertSessionMissing('_old_input');
});

it('lets the devotee book the same last place again after leaving the payment page', function () {
    DB::table('booking_slots')->where('id', $this->slotId)->update(['capacity' => 1]);
    fakePayuKeys();
    fakePayu('not found');
    [$first] = bookPoojaSlot($this);

    $this->get(route('pooja.book', $this->pooja->slug))->assertOk()->assertSee('id="slot' . $this->slotId . '"', false);
    [$second] = bookPoojaSlot($this);

    expect($second->id)->not->toBe($first->id)
        ->and($first->fresh()->status)->toBe('payment_failed')
        ->and($second->status)->toBe('pending_payment');

    // Someone else still sees the slot as taken.
    expect(app(BookingAvailabilityService::class)->slotsForDate($this->pooja->id, Carbon::parse($this->day, 'Asia/Kolkata')))->toBeEmpty();
});

it('asks the devotee not to pay twice while the first payment is still going through', function () {
    fakePayuKeys();
    fakePayu('pending');
    bookPoojaSlot($this);

    $this->from(route('pooja.book', $this->pooja->slug))->post(route('pooja.book.store', $this->pooja->slug), [
        'booking_date' => $this->day, 'booking_slot_id' => $this->slotId, 'pooja_pricing_id' => $this->pricingId, 'devotee_name' => 'Booking Tester',
        'devotee_phone' => '9876543210', 'devotee_email' => 'tester@example.test', 'booking_terms' => '1',
    ])->assertSessionHas('error', fn ($message) => str_contains($message, 'do not pay again'));

    expect(Booking::query()->where('pooja_id', $this->pooja->id)->count())->toBe(1);
});

it('offers "Complete payment" only while the slot is held', function () {
    fakePayuKeys();
    [$booking, $payment] = bookPoojaSlot($this);
    $payUrl = route('pooja.booking.payment.checkout', $payment->id);
    $detail = route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]);

    $this->get($detail)->assertOk()->assertSee($payUrl, false)->assertSee('GST (18%)');

    DB::table('booking_slot_locks')->where('booking_id', $booking->id)->update(['expires_at' => now()->subMinute()]);
    $this->get($detail)->assertOk()->assertDontSee($payUrl, false);
    $this->get($payUrl)->assertRedirect(route('pooja.book', ['slug' => $this->pooja->slug, 'pricing' => $this->pricingId, 'date' => $this->day]))->assertSessionHas('error');

    // A cancelled booking cannot be paid either.
    DB::table('booking_slot_locks')->where('booking_id', $booking->id)->update(['expires_at' => now()->addMinutes(5)]);
    $booking->update(['status' => 'cancelled']);
    $this->get($payUrl)->assertRedirect();
});

it('confirms a paid booking once, and never revives a cancelled one', function () {
    // No priest to assign: the booking stays "confirmed" (assigning is covered in PoojaPriestChoiceTest).
    DB::table('pujari_profiles')->update(['is_active' => false]);
    fakePayuKeys();
    [$booking, $payment] = bookPoojaSlot($this);
    fakePayu('success', (float) $payment->amount, '40399371550' . random_int(1000000, 9999999));
    $return = route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]);
    $this->get($return)->assertRedirect(route('dashboard.bookings'))->assertSessionHas('success');
    $this->get($return)->assertRedirect(route('dashboard.bookings'));
    expect($booking->fresh()->status)->toBe('confirmed')
        ->and((int) DB::table('booking_slots')->where('id', $this->slotId)->value('booked_count'))->toBe(1);

    [$cancelled, $latePayment] = bookPoojaSlot($this);
    $cancelled->update(['status' => 'cancelled']);
    fakePayu('success', (float) $latePayment->amount, '40399371551' . random_int(1000000, 9999999));
    $this->get(route('pooja.booking.payment.return', ['order_id' => $latePayment->gateway_order_id]))->assertSessionHas('error');
    expect($cancelled->fresh()->status)->toBe('payment_received_pending_resolution')
        ->and($latePayment->fresh()->payment_status)->toBe('paid')
        ->and((int) DB::table('booking_slots')->where('id', $this->slotId)->value('booked_count'))->toBe(1);
});

it('keeps a booking upcoming and cancellable once a priest is assigned', function () {
    fakePayuKeys();
    [$booking] = bookPoojaSlot($this);
    $booking->update(['status' => 'assigned', 'payment_confirmed_at' => now()]);
    DB::table('booking_slots')->where('id', $this->slotId)->update(['booked_count' => 1]);

    $this->get(route('dashboard.bookings', ['tab' => 'upcoming']))->assertOk()->assertSee($booking->booking_id);
    $this->post(route('dashboard.bookings.cancel', ['type' => 'pooja', 'reference' => $booking->booking_id]), ['confirm' => '1'])->assertSessionHasNoErrors();

    expect($booking->fresh()->status)->toBe('cancelled')
        ->and((int) DB::table('booking_slots')->where('id', $this->slotId)->value('booked_count'))->toBe(0);
});

it('still names the pooja in old bookings after it is removed from the catalogue', function () {
    fakePayuKeys();
    [$booking] = bookPoojaSlot($this);
    $this->pooja->delete();

    $this->get(route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]))->assertOk()
        ->assertSee($this->pooja->name)
        ->assertDontSee(route('pooja.show', $this->pooja->slug), false);
});

it('keeps the picked day when the booking form comes back with an error', function () {
    $later = Carbon::parse($this->day)->addDay()->toDateString();
    $scheduleId = DB::table('booking_slots')->where('id', $this->slotId)->value('temple_pooja_schedule_id');
    $schedule = (array) DB::table('temple_pooja_schedules')->find($scheduleId);
    unset($schedule['id']);
    $laterSchedule = DB::table('temple_pooja_schedules')->insertGetId(['schedule_date' => $later] + $schedule);
    $laterSlot = DB::table('booking_slots')->insertGetId(['temple_pooja_schedule_id' => $laterSchedule, 'slot_date' => $later, 'start_time' => '07:00', 'end_time' => '08:00', 'capacity' => 2, 'booked_count' => 0, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);

    $this->actingAs($this->user)->from(route('pooja.book', $this->pooja->slug))->followingRedirects()->post(route('pooja.book.store', $this->pooja->slug), [
        'booking_date' => $later, 'booking_slot_id' => $laterSlot, 'pooja_pricing_id' => $this->pricingId, 'devotee_name' => 'X',
        'devotee_phone' => 'abc', 'devotee_email' => 'x@example.test', 'booking_terms' => '1',
    ])->assertOk()->assertSee('id="bookingDate" value="' . $later . '"', false)->assertSee('id="slot' . $laterSlot . '"', false);
});

it('brings a devotee back to the booking after completing the profile', function () {
    DB::table('customer_profiles')->where('user_id', $this->user->id)->update(['profile_status' => 'incomplete', 'is_booking_eligible' => false]);
    $url = route('pooja.book', ['slug' => $this->pooja->slug, 'date' => $this->day]);
    $this->actingAs($this->user)->get($url)->assertRedirect(route('dashboard.profile-completion'));
    $this->get(route('dashboard.profile-completion'))->assertOk()->assertDontSee('Continue your booking');

    DB::table('customer_profiles')->where('user_id', $this->user->id)->update(['preferred_language_id' => DB::table('languages')->value('id')
        ?? DB::table('languages')->insertGetId(['name' => 'Telugu', 'code' => 'te', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])]);
    $this->user->refresh()->unsetRelations();
    $this->actingAs($this->user)->get(route('dashboard.profile-completion'))->assertOk()
        ->assertSee('Continue your booking')->assertSee('/poojas/' . $this->pooja->slug . '/book?date=' . $this->day, false);
});

it('sends the old sample result pages to My Bookings', function () {
    $this->get('/poojas/anything/booking-success')->assertRedirect('/dashboard/bookings');
    $this->get('/poojas/anything/booking-failed')->assertRedirect('/dashboard/bookings');
});

it('saves a new pooja booking as online, which gives it the online refund rule', function () {
    fakePayuKeys();
    [$booking] = bookPoojaSlot($this);

    expect($booking->service_mode)->toBe('online')->and($booking->serviceModeLabel())->toBe('Online')
        ->and(app(App\Services\Account\BookingCancellation::class)->isDigital('pooja', $booking))->toBeTrue();
});
