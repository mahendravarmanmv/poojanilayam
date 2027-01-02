<?php

use App\Models\Pooja;
use App\Models\PriestBooking;
use App\Models\PriestUpdate;
use App\Models\PujariProfile;
use App\Models\PujariService;
use App\Services\Priests\PriestPoojas;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;

uses(DatabaseTransactions::class);

beforeEach(fn () => Mail::fake());

/** An approved priest who offers a pooja of the list. */
function offeringPriest(Pooja $pooja, array $packages, array $attributes = []): PujariService
{
    $priest = PujariProfile::query()->forceCreate($attributes + [
        'user_id' => App\Models\User::query()->forceCreate(['name' => 'Zqpriest', 'email' => 'cp-' . Illuminate\Support\Str::random(8) . '@example.test', 'password' => 'x', 'status' => 'active'])->id,
        'pujari_number' => 'PUJ-' . Illuminate\Support\Str::upper(Illuminate\Support\Str::random(8)), 'display_name' => 'Zqpriest ' . Illuminate\Support\Str::random(5),
        'experience_years' => 9, 'profile_status' => 'active', 'verification_status' => 'approved', 'is_active' => true,
    ]);
    PriestPoojas::save($priest, PriestPoojas::values(PriestPoojas::tidy([poojaRow($pooja->id, $packages)])));

    return $priest->services()->first();
}

it('registers with a listed pooja, several packages, and a new pooja that waits for approval', function () {
    $listed = centralPooja('Zqlisted Homam');
    $services = [
        poojaRow($listed->id, [
            ['type' => 'basic', 'price' => '2000'], ['type' => 'premium', 'price' => '5000', 'discount' => '4500', 'samagri' => '1', 'description' => 'With prasadam'],
            ['type' => 'custom', 'title' => 'Traditional Package', 'price' => '3000'],
        ]),
        poojaRow('new:Zqayusha  Homamm', [['type' => 'standard', 'price' => '2500'], ['type' => 'custom', 'title' => 'Premium package', 'price' => '4000']]),
    ];
    $this->get(route('priest.join'))->assertSee('Zqlisted Homam')->assertSee(PriestPoojas::NOTICE);
    $this->post(route('priest.join.store'), joinPayload(['services' => $services]))->assertSessionHasNoErrors()->assertSessionHas('priest_registered');

    [$first, $second] = joinedPriest()->services()->with(['packages', 'pooja'])->orderBy('id')->get()->all();
    expect($first->pooja_id)->toBe($listed->id)->and($first->is_active)->toBeTrue()->and((float) $first->price)->toBe(2000.0)
        ->and($first->packages->pluck('title')->all())->toBe(['Basic', 'Premium', 'Traditional Package'])
        ->and((float) $first->packages[1]->discount_price)->toBe(4500.0)->and($first->packages[1]->includes_samagri)->toBeTrue()
        ->and($second->is_active)->toBeFalse()->and($second->pooja->name)->toBe('Zqayusha Homamm')->and($second->pooja->status)->toBe('pending')
        ->and($second->pooja->is_active)->toBeFalse()->and($second->pooja->requested_by_pujari_id)->toBe($second->pujari_profile_id)
        ->and($second->packages->pluck('type')->all())->toBe(['standard', 'premium']);

    // Nobody sees the new pooja before approval.
    $this->get(route('pooja.show', $second->pooja->slug))->assertNotFound();
    $this->get(route('pooja.index'))->assertDontSee('Zqayusha');
    $this->get(route('priest.join'))->assertDontSee('Zqayusha');
});

it('rejects wrong packages and repeats what was typed', function () {
    $listed = centralPooja('Zqlisted Homam');
    $rows = [
        poojaRow($listed->id, [['price' => '100', 'discount' => '100'], ['price' => '200'], ['type' => 'custom', 'title' => '', 'price' => '300'], ['type' => 'gold', 'price' => '1']]),
        poojaRow('new:zqlisted homam'), poojaRow(99999999), poojaRow('keep'), poojaRow('new:<b>x</b>'),
    ];
    $this->post(route('priest.join.store'), joinPayload(['services' => $rows]))->assertSessionHasErrorsIn('priest', [
        'services.0.packages.0.discount', 'services.0.packages.1.type', 'services.0.packages.2.title', 'services.0.packages.3.type', 'services.1.new_name', 'services.2.pooja', 'services.3.pooja', 'services.4.new_name',
    ]);
    $this->followingRedirects()->from(route('priest.join'))->post(route('priest.join.store'), joinPayload(['services' => $rows]))->assertOk()
        ->assertSee('You already have a package with this name.')->assertSee('Please enter a name for this package.')->assertSee('This pooja is already in your list.');
    expect(joinedPriest())->toBeNull();
});

it('does not create a second request for the same name, and links a listed name', function () {
    $listed = centralPooja('Zqlisted Homam');
    $first = PriestPoojas::request('Zqnew Pooja');
    expect(PriestPoojas::request('zqnew  puja')->id)->toBe($first->id)
        ->and(PriestPoojas::values(PriestPoojas::tidy([poojaRow('new:zqlisted homam')]))[0]['pooja_id'])->toBe($listed->id);
});

it('saves a new pooja from the update link as a request, and lets the priest take it back', function () {
    $priest = linkPriest();
    $token = openLink($this, $priest);
    $form = linkForm($this, $token);
    $form['services'][] = poojaRow('new:Zqnew Vratham', [['price' => '900'], ['type' => 'premium', 'price' => '1800']]);

    foreach ([1, 2] as $twice) {
        $this->post(route('priest.update.store', $token), $form)->assertSessionHasNoErrors()->assertSessionHas('priest_update_result', 'sent');
    }
    $service = $priest->services()->whereNotNull('pooja_id')->with('packages')->sole();
    expect($service->is_active)->toBeFalse()->and($service->packages)->toHaveCount(2)
        ->and(Pooja::query()->where('name', 'Zqnew Vratham')->count())->toBe(1)
        ->and(PriestUpdate::query()->where('pujari_profile_id', $priest->id)->first()->details)->toBeNull()
        ->and($priest->services()->where('service_name', 'Ganapathi Homam')->value('is_active'))->toBeTruthy();
    $this->get(route('priest.show', $priest->slug))->assertDontSee('Zqnew Vratham');
    $this->get(route('priest.update', $token))->assertSee('Zqnew Vratham')->assertSee('Waiting for approval')->assertSee('Premium: ₹1,800');

    $this->post(route('priest.update.store', $token), linkForm($this, $token, ['take_back' => [$service->id]]))->assertSessionHas('priest_update_result', 'removed');
    expect(Pooja::query()->where('name', 'Zqnew Vratham')->exists())->toBeFalse()->and($priest->services()->count())->toBe(1);
});

it('never hides a live pooja when the priest swaps it for a new one', function () {
    $priest = linkPriest();
    $token = openLink($this, $priest);
    $own = $priest->services()->first();
    $this->post(route('priest.update.store', $token), linkForm($this, $token, ['services' => [poojaRow('new:Zqswap Homam', more: ['id' => $own->id])]]))->assertSessionHasNoErrors();
    expect($own->fresh()->is_active)->toBeTrue()->and($own->fresh()->service_name)->toBe('Ganapathi Homam')
        ->and(PriestUpdate::query()->where('pujari_profile_id', $priest->id)->first()->details['services'])->toEqual(['rows' => [], 'removed' => [$own->id]]);
});

it('shows changes sent before packages existed', function () {
    $priest = linkPriest();
    $token = openLink($this, $priest);
    $own = $priest->services()->first();
    PriestUpdate::query()->where('pujari_profile_id', $priest->id)->update(['submitted_at' => now(), 'details' => json_encode(['services' => ['rows' => [
        ['id' => $own->id, 'name' => 'Ganapathi Homam', 'price' => 3700, 'duration' => 90], ['id' => null, 'name' => 'Zqold Typed', 'price' => 800, 'duration' => 60],
    ], 'removed' => []]])]);
    $this->get(route('priest.update', $token))->assertOk()->assertSee('value="3700"', false)->assertSee('value="Zqold Typed"', false);
});

it('shows the priests and their packages on the pooja page, from the lowest price', function () {
    $pooja = centralPooja('Zqcentral Homam', ['is_featured' => true]);
    $cheap = offeringPriest($pooja, [['type' => 'basic', 'price' => '2000', 'discount' => '1500'], ['type' => 'premium', 'price' => '6000', 'samagri' => '1']]);
    offeringPriest($pooja, [['price' => '3000']]);
    $hidden = offeringPriest($pooja, [['price' => '10']], ['verification_status' => 'pending']);

    $this->get(route('pooja.show', $pooja->slug))->assertOk()
        ->assertSee('Priests who perform Zqcentral Homam')->assertSee('₹1,500')->assertSee('Samagri included')->assertSee('2 verified priests')
        ->assertSee('service=' . $cheap->id . '&amp;package=' . $cheap->packages[1]->id, false)
        ->assertSee('"lowPrice":"1500.00"', false)->assertSee('"offerCount":3', false)
        ->assertDontSee($hidden->pujariProfile->display_name)->assertDontSee('data-pd-pick="' . $hidden->id . '"', false)->assertDontSee('data-pd-avail-form action', false)->assertSee('Any available priest')->assertSee('data-pd-pick="' . $cheap->id . '"', false)->assertDontSee('style="', false);
    $this->get(route('pooja.index', ['search' => 'Zqcentral']))->assertSee('₹1,500')->assertSee('25% OFF');
    $this->actingAs(accountUser())->get(route('pooja.book', $pooja->slug))->assertRedirect(route('pooja.show', $pooja->slug) . '#availability');

    // Hidden by the team: gone from the priest's page too.
    $page = route('priest.show', $cheap->pujariProfile->slug);
    $this->get($page)->assertSee('Zqcentral Homam');
    $pooja->update(['is_active' => false, 'status' => 'inactive']);
    $this->get($page)->assertDontSee('Zqcentral Homam');
});

it('books the chosen package at its own price', function () {
    $pooja = centralPooja('Zqcentral Homam');
    $service = offeringPriest($pooja, [['type' => 'basic', 'price' => '2000'], ['type' => 'premium', 'price' => '6000', 'discount' => '5000', 'samagri' => '1']]);
    $priest = $service->pujariProfile;
    $priest->availabilities()->create(['availability_type' => 'recurring', 'day_of_week' => now('Asia/Kolkata')->addDays(3)->dayOfWeek, 'start_time' => '06:00:00', 'end_time' => '12:00:00', 'status' => 'available']);
    $other = offeringPriest($pooja, [['price' => '1']])->packages->first();
    $premium = $service->packages[1];

    $this->get(route('priest.book', ['slug' => $priest->slug, 'service' => $service->id, 'package' => $premium->id]))->assertOk()->assertSee('name="package_choice"', false)->assertDontSee('style="', false);

    $payload = ['service_choice' => $service->id, 'booking_date' => now('Asia/Kolkata')->addDays(3)->toDateString(), 'availability_id' => $priest->availabilities()->value('id'),
        'start_time' => '06:00:00', 'end_time' => '07:30:00', 'first_name' => 'Ravi', 'last_name' => 'Kumar', 'email' => 'r@example.test', 'mobile' => '9812345670',
        'address' => 'Street', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500001', 'terms_accepted' => 1];
    $this->postJson(route('priest.booking.store', $priest->slug), $payload)->assertStatus(422)->assertJsonValidationErrors('package_choice');
    $this->postJson(route('priest.booking.store', $priest->slug), $payload + ['package_choice' => $other->id])->assertStatus(422)->assertJsonValidationErrors('package_choice');

    config(['services.payu.key' => 'k', 'services.payu.salt' => 's']);
    $this->postJson(route('priest.booking.store', $priest->slug), $payload + ['package_choice' => $premium->id]);
    $booking = PriestBooking::query()->where('pujari_profile_id', $priest->id)->sole();
    expect((float) $booking->service_amount)->toBe(5000.0)->and($booking->service_name)->toBe('Zqcentral Homam – Premium (samagri)')
        ->and($booking->pujari_service_package_id)->toBe($premium->id);
});

it('lets the customer choose a priest, or picks the lowest-priced free one', function () {
    $pooja = centralPooja('Zqcentral Homam');
    $open = fn ($service, $from, $to) => $service->pujariProfile->availabilities()->create(['availability_type' => 'recurring',
        'day_of_week' => now('Asia/Kolkata')->addDays(3)->dayOfWeek, 'start_time' => $from, 'end_time' => $to, 'status' => 'available']);
    $morning = offeringPriest($pooja, [['price' => '3000']]);
    $both = offeringPriest($pooja, [['price' => '5000']]);
    $away = offeringPriest($pooja, [['price' => '10']], ['is_active' => false]);
    $open($morning, '06:00:00', '09:00:00');
    $open($both, '07:30:00', '09:00:00');
    $open($away, '06:00:00', '20:00:00');
    $day = now('Asia/Kolkata')->addDays(3)->toDateString();
    $times = fn (array $query) => $this->getJson(route('pooja.times', ['slug' => $pooja->slug] + $query));

    expect($times(['date' => $day])->assertOk()->json('times.*.value'))->toBe(['06:00', '07:30'])
        ->and($times(['date' => $day, 'service' => $both->id])->json('times.*.value'))->toBe(['07:30'])
        ->and($times(['date' => now('Asia/Kolkata')->addDays(2)->toDateString()])->json('next_date'))->toBe($day);
    // Each time shows the lowest price a customer can get then.
    expect($times(['date' => $day])->json('times.*.price'))->toEqual([3000, 3000])
        ->and($times(['date' => $day, 'service' => $both->id])->json('times.*.price'))->toEqual([5000]);
    $times(['date' => '2020-01-01'])->assertStatus(422);

    $go = fn (array $query) => $this->get(route('pooja.priest', ['slug' => $pooja->slug, 'date' => $day] + $query));
    $page = fn ($service, array $more) => route('priest.book', ['slug' => $service->pujariProfile->public_slug, 'service' => $service->id, 'date' => $day] + $more);

    // The chosen priest; and without a choice the only one who is free at 6.
    $go(['time' => '07:30', 'service' => $both->id])->assertRedirect($page($both, ['time' => '07:30']));
    $go(['time' => '06:00'])->assertRedirect($page($morning, ['time' => '06:00', 'assigned' => 1]));
    $this->get($page($morning, ['time' => '06:00', 'assigned' => 1]))->assertOk()->assertSee('We chose ' . $morning->pujariProfile->display_name . ' for you')
        ->assertSee('data-requested-time="06:00"', false)->assertSee('₹3,000.00');

    // Both are free at 7:30: always the cheaper one, and between equal prices both get a turn. Never the hidden priest.
    $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    $tries = fn () => collect(range(1, 25))->map(fn () => (int) preg_replace('/.*service=(\d+).*/', '$1', $go(['time' => '07:30'])->headers->get('Location')))->unique()->sort()->values()->all();
    expect($tries())->toBe([$morning->id]);
    $both->packages()->update(['price' => 9000, 'discount_price' => 3000]);
    expect($tries())->toBe([$morning->id, $both->id]);
    $both->packages()->update(['discount_price' => 2500]);
    expect($tries())->toBe([$both->id]);

    // Someone else books the only free priest: the time is gone.
    accountPriestBooking(['pujari_profile_id' => $morning->pujari_profile_id, 'pujari_service_id' => $morning->id, 'booking_date' => $day, 'start_time' => '06:00:00', 'end_time' => '07:30:00']);
    expect($times(['date' => $day])->json('times.*.value'))->toBe(['07:30']);
    $go(['time' => '06:00'])->assertRedirect(route('pooja.show', ['slug' => $pooja->slug, 'date' => $day]) . '#availability')->assertSessionHas('pooja_plan_error');
});

it('shows the time of the priests, never one saved with the pooja', function () {
    Pooja::query()->update(['is_featured' => false]); // the home page shows the first eight
    $pooja = centralPooja('Zqtimed Vratham', ['duration_minutes' => 95, 'is_featured' => true]);
    $page = fn () => $this->get(route('pooja.show', $pooja->slug))->assertOk();

    // Nobody offers it yet: no time anywhere.
    $page()->assertDontSee('1 hr 35 mins')->assertDontSee('The ritual takes about')->assertDontSee('Duration');

    $first = offeringPriest($pooja, [['price' => '3000']]);
    $first->update(['duration_minutes' => 150]);
    $page()->assertSee('About 2 hrs 30 mins')->assertSee('Duration 2 hrs 30 mins.')->assertDontSee('depending on the priest')->assertDontSee('1 hr 35 mins');

    $second = offeringPriest($pooja, [['price' => '2000']]);
    $page()->assertSee('1 hr 30 mins to 2 hrs 30 mins, depending on the priest')->assertSee('Takes 1 hr 30 mins')->assertSee('₹3,000 · Takes 2 hrs 30 mins');
    foreach ([route('pooja.index', ['search' => 'Zqtimed']), route('home')] as $url) {
        $this->get($url)->assertOk()->assertSee('1 hr 30 mins to 2 hrs 30 mins');
    }

    // A priest who is not on the website does not count.
    $second->pujariProfile->update(['is_active' => false]);
    $page()->assertSee('About 2 hrs 30 mins')->assertDontSee('1 hr 30 mins to');
    expect(PriestPoojas::request('Zqasked Homam')->fresh()->duration_minutes)->toBeNull();
});
