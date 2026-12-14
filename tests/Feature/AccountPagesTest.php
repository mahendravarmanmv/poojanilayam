<?php

use App\Models\CustomerProfile;
use App\Models\Donation;
use App\Models\Order;
use App\Models\PriestBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

function accountDonationType(): int
{
    return DB::table('donation_types')->insertGetId(['type_code' => 'T' . random_int(1000, 9999), 'name' => 'Annadanam Seva', 'slug' => 'annadanam-seva-' . uniqid(), 'status' => 'active', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
}

function accountUser(array $attributes = [], bool $verified = true): User
{
    $user = User::create(array_merge([
        'name' => 'Account Tester',
        'email' => 'account-' . uniqid() . '@example.test',
        'mobile' => (string) random_int(6000000000, 9999999999),
        'password' => 'Secret#12345',
        'status' => 'active',
    ], $attributes));
    $user->forceFill(['email_verified_at' => $verified ? now() : null])->save();
    CustomerProfile::create(['user_id' => $user->id, 'customer_number' => 'CUST-T-' . $user->id, 'profile_status' => 'complete', 'is_booking_eligible' => true]);

    return $user->fresh();
}

function accountPriestBooking(array $attributes = []): PriestBooking
{
    $service = DB::table('pujari_services')->first();

    $userId = $attributes['user_id'] ?? null;
    unset($attributes['user_id']);

    $booking = PriestBooking::create(array_merge([
        'booking_number' => 'PRB-T-' . strtoupper(uniqid()),
        'pujari_profile_id' => $service->pujari_profile_id,
        'pujari_service_id' => $service->id,
        'booking_date' => now('Asia/Kolkata')->addDays(3)->toDateString(),
        'start_time' => '07:30:00',
        'end_time' => '08:30:00',
        'duration_minutes' => 60,
        'first_name' => 'Ravi',
        'last_name' => 'Kumar',
        'email' => 'someone@example.test',
        'mobile' => '9876543210',
        'address' => '1 Temple Street',
        'city' => 'Hyderabad',
        'state' => 'Telangana',
        'pincode' => '500001',
        'service_name' => 'Griha Pravesam',
        'service_amount' => 2000,
        'tax_amount' => 0,
        'total_amount' => 2000,
        'booking_status' => 'confirmed',
        'payment_status' => 'paid',
    ], $attributes));

    if ($userId) {
        $booking->forceFill(['user_id' => $userId])->save();
    }

    return $booking;
}

it('keeps guests out of every account page', function (string $route) {
    $this->get(route($route))->assertRedirect();
})->with(['dashboard.index', 'dashboard.bookings', 'dashboard.orders', 'dashboard.donations', 'dashboard.profile', 'dashboard.profile.edit', 'dashboard.change-password']);

it('renders every account page with noindex, no inline styles and no breadcrumbs, empty or not', function (string $route) {
    $user = accountUser();

    $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="noindex, nofollow">')
        ->toContain('data-ac-page')
        ->not->toContain('style="')
        ->not->toContain('breadcrumb');
})->with(['dashboard.index', 'dashboard.bookings', 'dashboard.orders', 'dashboard.donations', 'dashboard.profile', 'dashboard.profile.edit', 'dashboard.change-password']);

it('shows a priest booking made while signed in, and a guest booking made with the verified email', function () {
    $user = accountUser();
    $linked = accountPriestBooking(['user_id' => $user->id, 'service_name' => 'Linked Satyanarayana Vratam']);
    $guest = accountPriestBooking(['email' => $user->email, 'service_name' => 'Guest Griha Pravesam']);
    $other = accountPriestBooking(['email' => 'stranger@example.test', 'service_name' => 'Stranger Homam']);

    $this->actingAs($user)->get(route('dashboard.bookings', ['tab' => 'all']))
        ->assertOk()
        ->assertSee('Linked Satyanarayana Vratam')
        ->assertSee('Guest Griha Pravesam')
        ->assertDontSee('Stranger Homam');

    $this->get(route('dashboard.bookings.show', ['type' => 'priest', 'reference' => $guest->booking_number]))->assertOk()->assertSee('Guest Griha Pravesam');
    $this->get(route('dashboard.bookings.show', ['type' => 'priest', 'reference' => $other->booking_number]))->assertNotFound();
    $this->get(route('dashboard.index'))->assertOk()->assertSee('Linked Satyanarayana Vratam');
});

it('does not match guest bookings or donations when the account email is not verified', function () {
    $user = accountUser([], verified: false);
    accountPriestBooking(['email' => $user->email, 'service_name' => 'Unverified Match Homam']);

    $this->actingAs($user)->get(route('dashboard.bookings', ['tab' => 'all']))->assertOk()->assertDontSee('Unverified Match Homam');
});

it('lists donations with receipts and hides other devotees\' donations', function () {
    $user = accountUser();
    $mine = Donation::create(['donation_type_id' => accountDonationType(), 'customer_profile_id' => $user->customerProfile->id, 'donation_id' => 'DON-T-' . uniqid(), 'reference_id' => 'REF-T-' . uniqid(), 'amount' => 1116, 'currency_code' => 'INR', 'status' => 'successful', 'donor_name' => 'Account Tester', 'donor_email' => $user->email, 'donor_mobile' => '9876543210', 'purpose' => 'Annadanam test', 'pan' => 'ABCDE1234F', 'paid_at' => now()]);
    $theirs = Donation::create(['donation_type_id' => accountDonationType(), 'customer_profile_id' => null, 'donation_id' => 'DON-T-' . uniqid(), 'reference_id' => 'REF-T-' . uniqid(), 'amount' => 501, 'currency_code' => 'INR', 'status' => 'successful', 'donor_name' => 'Someone', 'donor_email' => 'someone-else@example.test', 'donor_mobile' => '9876543210', 'purpose' => 'Other test', 'paid_at' => now()]);

    $this->actingAs($user)->get(route('dashboard.donations'))->assertOk()->assertSee('Annadanam test')->assertSee('1,116.00')->assertDontSee('Other test');
    $this->get(route('dashboard.donations.show', $mine->donation_id))->assertOk()->assertSee('Print receipt')->assertSee('234F')->assertDontSee('ABCDE1234F');
    $this->get(route('dashboard.donations.show', $theirs->donation_id))->assertNotFound();
});

it('lists the devotee\'s store orders with status filters', function () {
    $user = accountUser();
    $order = Order::create(['customer_profile_id' => $user->customerProfile->id, 'order_id' => 'PN-T-' . strtoupper(uniqid()), 'reference_id' => 'REF-O-' . uniqid(), 'status' => 'delivered', 'fulfillment_status' => 'delivered', 'currency_code' => 'INR', 'subtotal' => 299, 'total_amount' => 299, 'payment_status' => 'paid', 'payment_method' => 'cod', 'placed_at' => now(), 'delivered_at' => now()]);

    $this->actingAs($user)->get(route('dashboard.orders'))->assertOk()->assertSee($order->order_id)->assertSee('Delivered');
    $this->get(route('dashboard.orders', ['tab' => 'cancelled']))->assertOk()->assertDontSee($order->order_id);
    $this->get(route('dashboard.orders', ['tab' => 'delivered']))->assertOk()->assertSee($order->order_id);
    $this->get(route('orders.show', $order->order_id))->assertOk()->assertSee('Cash on Delivery');
});

it('updates the profile and asks to re-verify a changed email', function () {
    $user = accountUser();
    $languageId = DB::table('languages')->insertGetId(['name' => 'Telugu Test', 'code' => 'tt' . random_int(10, 99), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    $this->actingAs($user)->put(route('dashboard.profile.update'), [
        'first_name' => 'Lakshmi',
        'last_name' => 'Devi',
        'email' => 'changed-' . uniqid() . '@example.test',
        'mobile' => '9123456780',
        'preferred_language_id' => $languageId,
        'booking_notifications' => '1',
        'order_notifications' => '0',
        'offer_notifications' => '0',
    ])->assertRedirect(route('dashboard.profile'))->assertSessionHas('success');

    $user->refresh();
    expect($user->name)->toBe('Lakshmi Devi')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->profile->first_name)->toBe('Lakshmi');

    $this->get(route('dashboard.profile'))->assertOk()->assertSee('Lakshmi Devi')->assertSee('Not verified');
});

it('shows inline errors on the profile form', function () {
    $user = accountUser();

    $this->actingAs($user)->from(route('dashboard.profile.edit'))
        ->put(route('dashboard.profile.update'), ['first_name' => '', 'email' => 'not-an-email', 'mobile' => '12'])
        ->assertRedirect(route('dashboard.profile.edit'))
        ->assertSessionHasErrors(['first_name', 'email', 'mobile', 'preferred_language_id']);

    $this->from(route('dashboard.profile.edit'))->followingRedirects()
        ->put(route('dashboard.profile.update'), ['first_name' => '', 'email' => 'not-an-email', 'mobile' => '12'])
        ->assertOk()
        ->assertSee('is-invalid', false)
        ->assertSee('Please enter a valid 10-digit mobile number.');
});

it('changes the password only with the right current password', function () {
    $user = accountUser();

    $this->actingAs($user)->from(route('dashboard.change-password'))
        ->put(route('dashboard.change-password.update'), ['current_password' => 'wrong', 'new_password' => 'NewSecret#2026', 'new_password_confirmation' => 'NewSecret#2026'])
        ->assertSessionHasErrors('current_password');

    $this->put(route('dashboard.change-password.update'), ['current_password' => 'Secret#12345', 'new_password' => 'NewSecret#2026', 'new_password_confirmation' => 'NewSecret#2026'])
        ->assertRedirect(route('dashboard.change-password'))
        ->assertSessionHas('success');

    expect(Hash::check('NewSecret#2026', $user->fresh()->password))->toBeTrue();
});
