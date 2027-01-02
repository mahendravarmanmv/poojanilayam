<?php

use App\Mail\AdminAlertMail;
use App\Mail\PoojaBookingConfirmedMail;
use App\Mail\PriestBookingNoticeMail;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingPayment;
use App\Models\Pooja;
use App\Models\PriestBooking;
use App\Models\PujariProfile;
use App\Models\User;
use App\Services\Priests\PoojaPriests;
use App\Services\Priests\PriestSlotService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(function () {
    // Only the priests made here count.
    DB::table('pujari_profiles')->update(['is_active' => false]);
    DB::table('tax_module')->where('module', 'poojas')->update(['is_enabled' => false]);
    $this->currencyId = DB::table('currencies')->where('code', 'INR')->value('id') ?? DB::table('currencies')->insertGetId([
        'code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('currencies')->where('id', $this->currencyId)->update(['is_active' => true]);

    $this->day = PriestSlotService::today()->addDays(4)->toDateString();
    $this->pooja = Pooja::query()->forceCreate([
        'pooja_code' => 'PC' . Str::upper(Str::random(8)), 'name' => 'Griha Pravesh Pooja', 'slug' => 'griha-choice-' . Str::lower(Str::random(6)),
        'short_description' => 'Short', 'description' => 'Long', 'duration_minutes' => 90, 'status' => 'active', 'is_active' => true,
    ]);
    $this->pricingId = DB::table('pooja_pricing')->insertGetId([
        'pooja_id' => $this->pooja->id, 'currency_id' => $this->currencyId, 'pricing_type' => 'base', 'amount' => 1000, 'discount_amount' => 0,
        'includes_samagri' => false, 'is_default' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $scheduleId = DB::table('temple_pooja_schedules')->insertGetId([
        'pooja_id' => $this->pooja->id, 'schedule_type' => 'specific', 'schedule_date' => $this->day, 'start_time' => '09:00', 'end_time' => '12:00',
        'slot_duration_minutes' => 90, 'capacity' => 3, 'status' => 'active', 'timezone' => 'Asia/Kolkata', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $slot = fn ($from, $to) => DB::table('booking_slots')->insertGetId(['temple_pooja_schedule_id' => $scheduleId, 'slot_date' => $this->day, 'start_time' => $from, 'end_time' => $to, 'capacity' => 3, 'booked_count' => 0, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
    $this->slotId = $slot('09:00', '10:30');
    $this->laterSlotId = $slot('10:30', '12:00');
    $this->user = choiceUser();
    fakePayuKeys();
});

function choiceUser(): User
{
    return accountUser(['name' => 'Choice Tester']);
}

/** An approved priest, open every day between the given times, whose own services name the pooja unless told otherwise. */
function choicePriest(string $name, array $services = ['Griha Pravesham'], array $profile = [], string $from = '06:00:00', string $to = '20:00:00'): PujariProfile
{
    $user = User::query()->forceCreate(['name' => $name, 'email' => Str::lower(Str::random(12)) . '@example.test', 'mobile' => '9' . random_int(100000000, 999999999), 'password' => bcrypt('x'), 'status' => 'active']);
    $priest = PujariProfile::query()->forceCreate(array_merge([
        'user_id' => $user->id, 'pujari_number' => 'PC' . Str::upper(Str::random(8)), 'display_name' => $name, 'experience_years' => 5,
        'profile_status' => 'active', 'verification_status' => 'approved', 'is_active' => true,
    ], $profile));
    foreach (range(0, 6) as $day) {
        DB::table('pujari_availabilities')->insert(['pujari_profile_id' => $priest->id, 'availability_type' => 'recurring', 'day_of_week' => $day,
            'start_time' => $from, 'end_time' => $to, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
    }
    foreach ($services as $service) {
        $priest->services()->create(['service_name' => $service, 'price' => 1000, 'duration_minutes' => 90, 'is_active' => true]);
    }

    return $priest;
}

function choiceBook($test, ?User $user = null, array $extra = [])
{
    return $test->actingAs($user ?? $test->user)->from(route('pooja.book', $test->pooja->slug))->post(route('pooja.book.store', $test->pooja->slug), array_merge([
        'booking_date' => $test->day, 'booking_slot_id' => $test->slotId, 'pooja_pricing_id' => $test->pricingId, 'priest_id' => '',
        'devotee_name' => 'Choice Tester', 'devotee_phone' => '9876543210', 'devotee_email' => 'choice@example.test', 'booking_terms' => '1',
    ], $extra));
}

function choicePay($test, ?Booking $booking = null): Booking
{
    $booking ??= Booking::query()->where('pooja_id', $test->pooja->id)->latest('id')->firstOrFail();
    $payment = BookingPayment::query()->where('booking_id', $booking->id)->sole();
    fakePayu('success', (float) $payment->amount, '4039937155' . random_int(10000000, 99999999));
    $test->get(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect(route('dashboard.bookings'))->assertSessionHas('success');

    return $booking->fresh();
}

function choicePriests($test, ?int $slotId = null, ?User $user = null)
{
    return $test->actingAs($user ?? $test->user)->get(route('pooja.book.priests', ['slug' => $test->pooja->slug, 'slot' => $slotId ?? $test->slotId]))->assertOk();
}

it('shows the optional priest step on the booking page', function () {
    $this->actingAs($this->user)->get(route('pooja.book', $this->pooja->slug))->assertOk()
        ->assertSee('Choose your priest')->assertSee('Choose a priest for me')
        ->assertSee(route('pooja.book.priests', $this->pooja->slug), false)
        ->assertDontSee('style="', false);
});

it('offers only approved, active priests who are open and free, most experienced first', function () {
    choicePriest('Free Senior', ['Griha Pravesham'], ['experience_years' => 30]);
    choicePriest('Offers Griha', ['Grah Pravesh'], ['location' => 'Hyderabad']);
    choicePriest('Other Poojas', ['Rudrabhishekam', 'Satyanarayana Vratham'], ['experience_years' => 50]);
    choicePriest('No Services', []);
    choicePriest('Not Approved', ['Griha Pravesham'], ['verification_status' => 'pending']);
    choicePriest('Switched Off', ['Griha Pravesham'], ['is_active' => false]);
    choicePriest('Afternoon Only', ['Griha Pravesham'], [], '13:00:00', '20:00:00');
    choicePriest('Half Open', ['Griha Pravesham'], [], '06:00:00', '10:00:00');
    $away = choicePriest('Away That Day');
    DB::table('pujari_availabilities')->insert(['pujari_profile_id' => $away->id, 'availability_type' => 'specific', 'availability_date' => $this->day,
        'start_time' => '10:00:00', 'end_time' => '11:00:00', 'status' => 'unavailable', 'created_at' => now(), 'updated_at' => now()]);
    $direct = choicePriest('Booked Directly');
    accountPriestBooking(['pujari_profile_id' => $direct->id, 'pujari_service_id' => $direct->services()->value('id'), 'booking_date' => $this->day, 'start_time' => '10:00:00', 'end_time' => '11:00:00']);

    choicePriests($this)->assertSeeInOrder(['Free Senior', 'Offers Griha'])
        ->assertSee('Hyderabad')->assertDontSee('style="', false)
        ->assertDontSee('Other Poojas')->assertDontSee('No Services')
        ->assertDontSee('Not Approved')->assertDontSee('Switched Off')->assertDontSee('Afternoon Only')->assertDontSee('Half Open')
        ->assertDontSee('Away That Day')->assertDontSee('Booked Directly');

    // A slot of another pooja is refused.
    $this->get(route('pooja.book.priests', ['slug' => $this->pooja->slug, 'slot' => 0]))->assertNotFound();
});

it('keeps the chosen priest through payment and tells the devotee and the team', function () {
    Mail::fake();
    $chosen = choicePriest('Chosen Pandit');
    choicePriest('More Experienced', ['Griha Pravesham'], ['experience_years' => 40]);

    choiceBook($this, null, ['priest_id' => $chosen->id])->assertSessionHasNoErrors()->assertSessionMissing('error');
    $booking = Booking::query()->where('pooja_id', $this->pooja->id)->sole();
    expect($booking->assignments()->sole()->status)->toBe(BookingAssignment::REQUESTED)
        ->and((float) $booking->total_amount)->toBe(1000.0);
    $this->get(route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]))->assertOk()->assertSee('Chosen Pandit (your choice, not confirmed yet)');

    $booking = choicePay($this);
    $assignment = $booking->assignments()->sole();
    expect($booking->status)->toBe('assigned')
        ->and($assignment->status)->toBe('assigned')
        ->and($assignment->pujari_profile_id)->toBe($chosen->id)
        ->and($booking->statusHistories()->latest('id')->value('remarks'))->toBe('Priest assigned: Chosen Pandit, as you asked.');

    Mail::assertSent(PoojaBookingConfirmedMail::class, 1);
    Mail::assertSent(PoojaBookingConfirmedMail::class, fn ($mail) => str_contains($mail->render(), 'Your priest is Chosen Pandit'));
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => $mail->rows['Priest'] === 'Chosen Pandit' && $mail->rows['Priest mobile'] === $chosen->user->mobile
        && str_contains($mail->note, 'The website assigned Chosen Pandit'));

    $this->get(route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]))->assertOk()->assertSee('Chosen Pandit')->assertDontSee('not confirmed yet');
});

it('assigns a priest who offers the pooja when the devotee picks nobody', function () {
    choicePriest('Senior Pandit', ['Rudrabhishekam'], ['experience_years' => 40]);
    $match = choicePriest('Griha Pandit', ['Griha Pravesham']);

    choiceBook($this)->assertSessionHasNoErrors();
    expect(BookingAssignment::query()->where('booking_id', Booking::query()->where('pooja_id', $this->pooja->id)->value('id'))->exists())->toBeFalse();

    $booking = choicePay($this);
    expect($booking->status)->toBe('assigned')->and($booking->assignedPriest()->id)->toBe($match->id);

    // Coming back to the return page changes nothing.
    $this->get(route('pooja.booking.payment.return', ['order_id' => BookingPayment::query()->where('booking_id', $booking->id)->value('gateway_order_id')]));
    expect($booking->assignments()->count())->toBe(1)->and($booking->statusHistories()->where('to_status', 'assigned')->count())->toBe(1);
});

it('gives bookings of the same time to different priests, then leaves the next one to the team', function () {
    $first = choicePriest('First Pandit', ['Griha Pravesham']);
    $second = choicePriest('Second Pandit');
    choiceBook($this);
    $one = choicePay($this);
    choiceBook($this, choiceUser());
    $two = choicePay($this);
    choiceBook($this, choiceUser());
    $three = choicePay($this);

    expect($one->assignedPriest()->id)->toBe($first->id)
        ->and($two->assignedPriest()->id)->toBe($second->id)
        ->and($three->status)->toBe('confirmed')
        ->and($three->assignments()->exists())->toBeFalse();

    // The next slot starts when this one ends, so the same priest can take it.
    choiceBook($this, choiceUser(), ['booking_slot_id' => $this->laterSlotId]);
    expect(choicePay($this)->assignedPriest()->id)->toBe($first->id);

    // Cancelling gives the priest's time back.
    $one->update(['status' => 'cancelled']);
    choicePriests($this)->assertSee('First Pandit')->assertDontSee('Second Pandit');
});

it('shares equal matches out by the poojas each priest already has, and prefers the devotee\'s city', function () {
    $senior = choicePriest('Senior', ['Griha Pravesham'], ['experience_years' => 20]);
    $junior = choicePriest('Junior', ['Griha Pravesham'], ['experience_years' => 2]);
    choiceBook($this);
    expect(choicePay($this)->assignedPriest()->id)->toBe($senior->id);
    choiceBook($this, null, ['booking_slot_id' => $this->laterSlotId]);
    expect(choicePay($this)->assignedPriest()->id)->toBe($junior->id);

    $local = choicePriest('Local', ['Griha Pravesham'], ['experience_years' => 1, 'location' => 'Whitefield, Bengaluru']);
    choicePriest('Elsewhere', ['Griha Pravesham'], ['experience_years' => 30, 'location' => 'Hyderabad']);
    choiceBook($this, null, ['address' => ['recipient_name' => 'A', 'address_line_1' => '1 Street', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'country' => 'India', 'postal_code' => '560001']]);
    expect(choicePay($this)->assignedPriest()->id)->toBe($local->id);
});

it('holds a chosen priest while the devotee pays, for other devotees only', function () {
    $priest = choicePriest('Wanted Pandit');
    fakePayu('not found');
    choiceBook($this, null, ['priest_id' => $priest->id])->assertSessionMissing('error');
    $other = choiceUser();

    choicePriests($this, null, $other)->assertDontSee('Wanted Pandit')->assertSee('our team will arrange one for you');
    choiceBook($this, $other, ['priest_id' => $priest->id])->assertSessionHas('error', fn ($message) => str_contains($message, 'no longer free'));
    expect(Booking::query()->where('pooja_id', $this->pooja->id)->count())->toBe(1);

    // The devotee who chose the priest can go back and book again.
    choicePriests($this)->assertSee('Wanted Pandit');
    choiceBook($this, null, ['priest_id' => $priest->id])->assertSessionMissing('error');

    // Not paid in time: free for everyone again.
    DB::table('booking_slot_locks')->update(['expires_at' => now()->subMinute()]);
    choicePriests($this, null, $other)->assertSee('Wanted Pandit');
});

it('does not swap a chosen priest who was taken meanwhile, and alerts the team', function () {
    Mail::fake();
    $priest = choicePriest('Taken Pandit');
    choicePriest('Someone Else');
    choiceBook($this, null, ['priest_id' => $priest->id]);
    accountPriestBooking(['pujari_profile_id' => $priest->id, 'pujari_service_id' => $priest->services()->value('id'), 'booking_date' => $this->day, 'start_time' => '09:00:00', 'end_time' => '10:30:00']);

    $booking = choicePay($this);
    expect($booking->status)->toBe('confirmed')
        ->and($booking->assignedPriest())->toBeNull()
        ->and($booking->requestedPriest()->id)->toBe($priest->id);
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => str_contains($mail->note, 'The devotee chose Taken Pandit'));
});

it('uses only the priests ticked for the pooja once anyone is ticked', function () {
    Mail::fake();
    $ticked = choicePriest('Ticked Pandit', ['Rudrabhishekam'], ['experience_years' => 1]);
    $named = choicePriest('Named Pandit', ['Griha Pravesham'], ['experience_years' => 40]);
    $this->pooja->priests()->attach($ticked->id);

    choicePriests($this)->assertSee('Ticked Pandit')->assertDontSee('Named Pandit');
    choiceBook($this, null, ['priest_id' => $named->id])->assertSessionHas('error');
    choiceBook($this);
    expect(choicePay($this)->assignedPriest()->id)->toBe($ticked->id);

    // The only ticked priest is busy now: nobody else is shown or assigned.
    choicePriests($this)->assertDontSee('Named Pandit')->assertSee('No priest for this pooja is free at this time');
    choiceBook($this, choiceUser());
    $next = choicePay($this);
    expect($next->status)->toBe('confirmed')->and($next->assignments()->exists())->toBeFalse();
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => str_contains($mail->note, 'No priest who performs this pooja was free'));

    // Another time of the same day: free again.
    choicePriests($this, $this->laterSlotId)->assertSee('Ticked Pandit');
});

it('keeps a priest busy for their own full time when the slots are shorter', function () {
    DB::table('booking_slots')->where('id', $this->slotId)->update(['end_time' => '10:00:00']);
    DB::table('booking_slots')->where('id', $this->laterSlotId)->update(['start_time' => '10:00:00', 'end_time' => '11:00:00']);
    $priest = choicePriest('Long Pooja Pandit');
    choicePriest('Leaves At Ten', ['Griha Pravesham'], [], '06:00:00', '10:00:00');
    $starts = fn () => app(PriestSlotService::class)->slots($priest->fresh(), 30)->where('date_value', $this->day)->pluck('start_time');

    choicePriests($this)->assertSee('Long Pooja Pandit')->assertDontSee('Leaves At Ten');
    choiceBook($this);
    expect(choicePay($this)->assignedPriest()->id)->toBe($priest->id);

    // Busy from 9:00 to 10:30, so neither the 10:00 slot nor the priest's own page may offer that time.
    choicePriests($this, $this->laterSlotId)->assertDontSee('Long Pooja Pandit');
    choiceBook($this, choiceUser(), ['booking_slot_id' => $this->laterSlotId]);
    expect(choicePay($this)->status)->toBe('confirmed')
        ->and($starts())->not->toContain('10:00:00')->toContain('10:30:00');
});

it('emails the assigned priest what they need, and never the amount or the devotee\'s email', function () {
    Mail::fake();
    $priest = choicePriest('Mailed Pandit');
    choicePriest('Not Told Pandit', ['Griha Pravesham'], ['experience_years' => 1]);
    choiceBook($this, null, ['priest_id' => $priest->id, 'devotee_name' => 'Devi <b>Rao</b>', 'sankalpam' => ['gotram' => 'Bharadwaja', 'special_instructions' => 'Please chant slowly'],
        'address' => ['recipient_name' => 'A', 'address_line_1' => '7 Lotus Street', 'city' => 'Hyderabad', 'state' => 'Telangana', 'country' => 'India', 'postal_code' => '500001']]);
    Mail::assertNotSent(PriestBookingNoticeMail::class); // not before the payment
    choicePay($this);

    Mail::assertSent(PriestBookingNoticeMail::class, 1);
    Mail::assertSent(PriestBookingNoticeMail::class, function ($mail) use ($priest) {
        $html = $mail->render();
        expect($html)->toContain('Mailed Pandit')->toContain('Griha Pravesh Pooja')->toContain('9:00 AM IST')->toContain('90 minutes')->toContain('9876543210')
            ->toContain('Bharadwaja')->toContain('Please chant slowly')
            ->not->toContain('7 Lotus Street')->not->toContain('Hyderabad') // poojas are online: the priest needs no address
            ->not->toContain('<b>Rao')->not->toContain('1,000')->not->toContain('choice@example.test');

        return $mail->hasTo($priest->user->email);
    });
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => str_contains($mail->note, 'go to the priest by email')
        && str_contains((string) ($mail->rows['Customer address'] ?? ''), '7 Lotus Street'));
});

it('asks the team to call a priest who has no email', function () {
    Mail::fake();
    $priest = choicePriest('No Email Pandit');
    $priest->user->forceFill(['email' => null])->save();
    choiceBook($this);
    expect(choicePay($this)->status)->toBe('assigned');
    Mail::assertNotSent(PriestBookingNoticeMail::class);
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => str_contains($mail->note, 'no email saved, so please call them'));
});

it('names the assigned priest to the team when the devotee cancels', function () {
    Mail::fake();
    $priest = choicePriest('Told Pandit');
    choiceBook($this);
    $booking = choicePay($this);
    \Illuminate\Support\Facades\Notification::fake();

    $this->post(route('dashboard.bookings.cancel', ['type' => 'pooja', 'reference' => $booking->booking_id]), ['confirm' => '1'])->assertSessionHasNoErrors();
    expect($booking->fresh()->status)->toBe('cancelled');
    Mail::assertSent(PriestBookingNoticeMail::class, fn ($mail) => $mail->hasTo($priest->user->email) && $mail->cancelled);
    \Illuminate\Support\Facades\Notification::assertSentOnDemand(\App\Notifications\BookingCancelledAlert::class, fn ($alert, $channels, $to) => str_contains((string) $alert->toMail($to)->render(), 'Told Pandit (' . $priest->user->mobile . ')'));
});

it('assigns nobody when no priest performs the pooja, and the booking still goes through', function () {
    choicePriest('Other Pandit', ['Rudrabhishekam']);
    choicePriests($this)->assertDontSee('Other Pandit')->assertSee('our team will arrange one for you');
    choiceBook($this)->assertSessionMissing('error');
    expect(choicePay($this)->status)->toBe('confirmed');
});

it('refuses a priest who is not on the website', function () {
    $hidden = choicePriest('Hidden Pandit', ['Griha Pravesham'], ['verification_status' => 'pending']);
    choiceBook($this, null, ['priest_id' => $hidden->id])->assertSessionHas('error');
    expect(Booking::query()->where('pooja_id', $this->pooja->id)->exists())->toBeFalse();
});

it('keeps the chosen priest on the form after a failed payment', function () {
    $priest = choicePriest('Kept Pandit');
    choiceBook($this, null, ['priest_id' => $priest->id]);
    $payment = BookingPayment::query()->whereHas('booking', fn ($query) => $query->where('pooja_id', $this->pooja->id))->sole();
    fakePayu('failure', (float) $payment->amount);
    $this->get(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]))->assertSessionHas('error');

    $this->get(route('pooja.book', $this->pooja->slug))->assertOk()->assertSee('data-picked-priest="' . $priest->id . '"', false);
    $this->get(route('pooja.book.priests', ['slug' => $this->pooja->slug, 'slot' => $this->slotId, 'picked' => $priest->id]))
        ->assertOk()->assertSee('data-name="Kept Pandit" checked', false);
});

it('closes the priest\'s own booking page for the time of an assigned pooja', function () {
    $priest = choicePriest('Busy Pandit', ['Griha Pravesham']);
    $service = $priest->services()->first();
    $starts = fn () => app(PriestSlotService::class)->slots($priest->fresh(), 90)->where('date_value', $this->day)->pluck('start_time');
    expect($starts())->toContain('09:00:00');
    choiceBook($this);
    choicePay($this);
    expect($starts())->not->toContain('09:00:00')->toContain('10:30:00');

    $this->postJson(route('priest.booking.store', $priest->public_slug), [
        'service_choice' => $service->id, 'booking_date' => $this->day,
        'availability_id' => $priest->availabilities()->where('day_of_week', \Carbon\Carbon::parse($this->day)->dayOfWeek)->value('id'),
        'start_time' => '09:00:00', 'end_time' => '10:30:00', 'first_name' => 'Ravi', 'last_name' => 'Kumar', 'email' => 'r@example.test', 'mobile' => '9876543210',
        'address' => '1 Street', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500001', 'terms_accepted' => '1',
    ])->assertStatus(422)->assertJsonValidationErrors('start_time');
    expect(PriestBooking::query()->where('pujari_profile_id', $priest->id)->exists())->toBeFalse();
});

it('recognises the same pooja under different spellings', function (string $pooja, string $service, bool $same) {
    expect(App\Services\Priests\PriestPoojas::samePooja($pooja, $service))->toBe($same);
})->with([
    ['Griha Pravesh Pooja', 'Grah Pravesh', true],
    ['Griha Pravesh Pooja', 'Griha Pravesham', true],
    ['Satyanarayana Pooja', 'Sri Satyanarayana Vratham', true],
    ['Lakshmi Pooja', 'Laxmi Puja', true],
    ['Ganapathi Homam', 'Ganapati Homa', true],
    ['Navagraha Homam', 'Navagraha Havan', true],
    ['Ganapathi Homam', 'Navagraha Homam', false],
    ['Ganapathi Griha Pooja', 'Ganapathi Homam', false],
    ['Shiva Pooja', 'Vishnu Pooja', false],
    ['Durga Pooja', 'Pooja', false],
]);

it('uses and keeps the chosen priest\'s own time', function () {
    $quick = choicePriest('Quick Pandit');
    $slow = choicePriest('Slow Pandit', ['Griha Pravesham'], ['experience_years' => 1]);
    $slow->services()->update(['duration_minutes' => 150]);

    $this->actingAs($this->user)->get(route('pooja.book', $this->pooja->slug))->assertOk()->assertDontSee('1 hr 30 mins');
    choicePriests($this)->assertSeeInOrder(['Quick Pandit', 'Takes 1 hr 30 mins', 'Slow Pandit', 'Takes 2 hrs 30 mins']);

    choiceBook($this, null, ['priest_id' => $slow->id]);
    $booking = choicePay($this);
    expect($booking->duration_minutes)->toBe(150);

    // Busy until 11:30, so the 10:30 slot is only for the other priest.
    choicePriests($this, $this->laterSlotId)->assertSee('Quick Pandit')->assertDontSee('Slow Pandit');

    // A later change of the priest's time leaves the booking alone, in My Bookings and in the diary.
    $slow->services()->update(['duration_minutes' => 30]);
    $this->get(route('dashboard.bookings.show', ['type' => 'pooja', 'reference' => $booking->booking_id]))->assertOk()->assertSee('150 minutes');
    choicePriests($this, $this->laterSlotId)->assertDontSee('Slow Pandit');

    // Nobody chosen: the assigned priest's time is saved.
    choiceBook($this, choiceUser());
    expect(choicePay($this))->duration_minutes->toBe(90)->assignedPriest()->id->toBe($quick->id);
});

it('does not offer a priest whose own time runs into another booking', function () {
    $slow = choicePriest('Slow Pandit');
    $slow->services()->update(['duration_minutes' => 150]);
    accountPriestBooking(['pujari_profile_id' => $slow->id, 'pujari_service_id' => $slow->services()->value('id'), 'booking_date' => $this->day, 'start_time' => '11:00:00', 'end_time' => '12:00:00']);
    choicePriest('Quick Pandit');

    choicePriests($this)->assertSee('Quick Pandit')->assertDontSee('Slow Pandit');
});
