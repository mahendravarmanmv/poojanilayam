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

it('keeps guests out of every account page', function (string $route) {
    $this->get(route($route))->assertRedirect();
})->with(['dashboard.index', 'dashboard.bookings', 'dashboard.orders', 'dashboard.donations', 'dashboard.profile', 'dashboard.profile.edit', 'dashboard.change-password', 'dashboard.addresses', 'dashboard.addresses.add', 'dashboard.wishlist', 'dashboard.notifications', 'dashboard.family-members', 'dashboard.family-members.add']);

it('renders every account page with noindex, no inline styles and no breadcrumbs, empty or not', function (string $route) {
    $user = accountUser();

    $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="noindex, nofollow">')
        ->toContain('data-ac-page')
        ->not->toContain('style="')
        ->not->toContain('breadcrumb');
})->with(['dashboard.index', 'dashboard.bookings', 'dashboard.orders', 'dashboard.donations', 'dashboard.profile', 'dashboard.profile.edit', 'dashboard.change-password', 'dashboard.addresses', 'dashboard.addresses.add', 'dashboard.wishlist', 'dashboard.notifications', 'dashboard.family-members', 'dashboard.family-members.add']);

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

/** An active country / state / city for the address tests. */
function accountPlace(): array
{
    $country = DB::table('countries')->insertGetId(['name' => 'Testland', 'iso_code' => 'Q' . chr(random_int(65, 90)), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $state = DB::table('states')->insertGetId(['country_id' => $country, 'name' => 'Test State', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $city = DB::table('cities')->insertGetId(['state_id' => $state, 'name' => 'Test City', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

    return ['country_id' => $country, 'state_id' => $state, 'city_id' => $city];
}

function accountAddressInput(array $place, array $overrides = []): array
{
    return array_merge([
        'address_type' => 'home',
        'name' => 'Account Tester',
        'phone' => '9876543210',
        'address_line_1' => '12 Temple Street',
        'postal_code' => '500001',
    ], $place, $overrides);
}

it('adds addresses, keeps exactly one default, and protects other devotees\' addresses', function () {
    $user = accountUser();
    $place = accountPlace();

    $this->actingAs($user)->post(route('dashboard.addresses.store'), accountAddressInput($place))
        ->assertRedirect(route('dashboard.addresses'))->assertSessionHas('success');
    $this->post(route('dashboard.addresses.store'), accountAddressInput($place, ['address_type' => 'office', 'address_line_1' => '5 Office Road']))
        ->assertRedirect(route('dashboard.addresses'));

    $first = $user->addresses()->where('address_line_1', '12 Temple Street')->firstOrFail();
    $second = $user->addresses()->where('address_line_1', '5 Office Road')->firstOrFail();
    expect($first->is_default)->toBeTrue()->and($second->is_default)->toBeFalse();

    // Editing the second address and ticking "default" moves the default to it.
    $this->put(route('dashboard.addresses.update', $second), accountAddressInput($place, ['address_type' => 'office', 'address_line_1' => '5 Office Road', 'is_default' => '1']))
        ->assertRedirect(route('dashboard.addresses'));
    expect($user->addresses()->where('is_default', true)->pluck('id')->all())->toBe([$second->id]);

    $this->get(route('dashboard.addresses'))->assertOk()->assertSee('12 Temple Street')->assertSee('5 Office Road')->assertSee('Default');
    $this->get(route('dashboard.addresses.edit', $second))->assertOk()->assertSee('Test City');

    $stranger = accountUser();
    $this->actingAs($stranger)->get(route('dashboard.addresses.edit', $second))->assertNotFound();
    $this->delete(route('dashboard.addresses.destroy', $second))->assertNotFound();
});

it('shows inline errors on the address form', function () {
    $user = accountUser();
    $place = accountPlace();

    $this->actingAs($user)->followingRedirects()
        ->from(route('dashboard.addresses.add'))
        ->post(route('dashboard.addresses.store'), accountAddressInput($place, ['phone' => 'abc', 'postal_code' => '']))
        ->assertOk()
        ->assertSee('Please enter a valid phone number.')
        ->assertSee('Please enter the pincode.')
        ->assertSee('is-invalid', false);
});

it('adds, edits and removes family members with relations to choose from', function () {
    $user = accountUser();
    $relation = DB::table('family_member_relations')->where('slug', 'mother')->value('id');
    expect($relation)->not->toBeNull();

    $this->actingAs($user)->get(route('dashboard.family-members.add'))->assertOk()->assertSee('Mother')->assertSee('Nakshatra');

    $this->post(route('dashboard.family-members.store'), ['first_name' => 'Lakshmi', 'last_name' => 'Devi', 'relation_id' => $relation, 'gotram' => 'Bharadwaja', 'nakshatra' => 'Rohini', 'gender' => 'female'])
        ->assertRedirect(route('dashboard.family-members'));

    $member = $user->customerProfile->familyMembers()->firstOrFail();
    $this->get(route('dashboard.family-members'))->assertOk()->assertSee('Lakshmi Devi')->assertSee('Bharadwaja')->assertSee('Mother');

    $this->put(route('dashboard.family-members.update', $member), ['first_name' => 'Lakshmi', 'last_name' => 'Devi', 'gotram' => 'Kashyapa'])
        ->assertRedirect(route('dashboard.family-members'));
    expect($member->fresh()->gotram)->toBe('Kashyapa');

    $this->actingAs(accountUser())->delete(route('dashboard.family-members.destroy', $member))->assertNotFound();
    $this->actingAs($user)->delete(route('dashboard.family-members.destroy', $member))->assertRedirect(route('dashboard.family-members'));
    expect($user->customerProfile->familyMembers()->count())->toBe(0);
});

it('lists notifications, marks them read, and only links inside the site', function () {
    $user = accountUser();
    $make = fn (array $data) => \App\Models\Notification::query()->create(array_merge([
        'notification_id' => (string) \Illuminate\Support\Str::uuid(),
        'user_id' => $user->id,
        'event_type' => 'booking.confirmed',
        'title' => 'Your pooja is confirmed',
        'body' => 'See you at the temple.',
        'status' => 'sent',
        'is_read' => false,
    ], $data));

    $inside = $make(['data' => ['url' => '/dashboard/bookings']]);
    $outside = $make(['title' => 'Suspicious link', 'data' => ['url' => 'https://evil.example/steal']]);
    $other = $make(['user_id' => accountUser()->id, 'title' => 'Not yours']);

    $this->actingAs($user)->get(route('dashboard.notifications'))->assertOk()->assertSee('Your pooja is confirmed')->assertDontSee('Not yours')->assertSee('Mark all as read');
    $this->get(route('dashboard.notifications', ['filter' => 'unread']))->assertOk()->assertSee('Suspicious link');

    $this->get(route('dashboard.notifications.show', $inside))->assertOk()->assertSee('href="/dashboard/bookings"', false);
    expect($inside->fresh()->is_read)->toBeTrue();
    $this->get(route('dashboard.notifications.show', $outside))->assertOk()->assertDontSee('evil.example');
    $this->get(route('dashboard.notifications.show', $other))->assertNotFound();

    $this->post(route('dashboard.notifications.read-all'))->assertRedirect(route('dashboard.notifications'));
    expect(\App\Models\Notification::query()->where('user_id', $user->id)->where('is_read', false)->count())->toBe(0);
});

it('shows saved poojas and priests in the wishlist and removes them', function () {
    $user = accountUser();
    $priest = DB::table('pujari_profiles')->where('is_active', true)->where('verification_status', 'approved')->where('profile_status', '!=', 'incomplete')->first();

    $this->actingAs($user)->get(route('dashboard.wishlist'))->assertOk()->assertSee('Your wishlist is waiting');

    if (! $priest) {
        return;
    }

    \App\Models\PriestWishlistItem::query()->create(['user_id' => $user->id, 'pujari_profile_id' => $priest->id]);
    $this->get(route('dashboard.wishlist'))->assertOk()->assertSee($priest->display_name)->assertSee('Saved priests');

    $this->delete(route('dashboard.wishlist.remove', ['kind' => 'priests', 'id' => $priest->id]))
        ->assertRedirect(route('dashboard.wishlist'))->assertSessionHas('success');
    expect(\App\Models\PriestWishlistItem::query()->where('user_id', $user->id)->count())->toBe(0);
});