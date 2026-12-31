<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
| Customer account test helpers (account pages, cancellations).
*/

function accountDonationType(): int
{
    return \Illuminate\Support\Facades\DB::table('donation_types')->insertGetId(['type_code' => 'T' . random_int(1000, 9999), 'name' => 'Annadanam Seva', 'slug' => 'annadanam-seva-' . uniqid(), 'status' => 'active', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
}

function accountUser(array $attributes = [], bool $verified = true): \App\Models\User
{
    $user = \App\Models\User::create(array_merge([
        'name' => 'Account Tester',
        'email' => 'account-' . uniqid() . '@example.test',
        'mobile' => (string) random_int(6000000000, 9999999999),
        'password' => 'Secret#12345',
        'status' => 'active',
    ], $attributes));
    $user->forceFill(['email_verified_at' => $verified ? now() : null])->save();
    \App\Models\CustomerProfile::create(['user_id' => $user->id, 'customer_number' => 'CUST-T-' . $user->id, 'profile_status' => 'complete', 'is_booking_eligible' => true]);

    return $user->fresh();
}

function accountPriestBooking(array $attributes = []): \App\Models\PriestBooking
{
    $service = \Illuminate\Support\Facades\DB::table('pujari_services')->first();

    $userId = $attributes['user_id'] ?? null;
    unset($attributes['user_id']);

    $booking = \App\Models\PriestBooking::create(array_merge([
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

/*
| PayU test helpers. fakePayuKeys() sets a test key and salt; fakePayu() answers PayU's
| verify_payment API for any txnid (the fake is registered once and reads the latest state);
| payuPost() builds a result post signed the way PayU signs it (for the return URL / webhook).
*/
function fakePayuKeys(): void
{
    config([
        'services.payu.key' => 'TESTKEY',
        'services.payu.salt' => 'TESTSALT',
        'services.payu.environment' => 'test',
    ]);
}

function fakePayu(string $status, float $amount = 500, string $mihpayid = '403993715500000001', string $unmapped = ''): void
{
    $GLOBALS['payuFake'] = compact('status', 'amount', 'mihpayid', 'unmapped');

    // Register the HTTP fake once per test (each test boots a fresh app).
    if (app()->bound('tests.payu-fake')) {
        return;
    }
    app()->instance('tests.payu-fake', true);

    \Illuminate\Support\Facades\Http::fake(function ($request) {
        $state = $GLOBALS['payuFake'];
        $txnid = (string) $request['var1'];

        if ($state['status'] === 'not found') {
            return \Illuminate\Support\Facades\Http::response(['status' => 0, 'msg' => '0 out of 1 Transactions Fetched Successfully', 'transaction_details' => [$txnid => ['mihpayid' => 'Not Found', 'status' => 'Not Found']]]);
        }

        return \Illuminate\Support\Facades\Http::response([
            'status' => 1,
            'msg' => '1 out of 1 Transactions Fetched Successfully',
            'transaction_details' => [$txnid => [
                'mihpayid' => $state['mihpayid'],
                'txnid' => $txnid,
                'amt' => number_format($state['amount'], 2, '.', ''),
                'transaction_amount' => number_format($state['amount'], 2, '.', ''),
                'status' => $state['status'],
                'unmappedstatus' => $state['unmapped'] ?: ($state['status'] === 'success' ? 'captured' : ($state['status'] === 'failure' ? 'failed' : 'pending')),
                'mode' => 'UPI',
                'field9' => $state['status'] === 'failure' ? 'Transaction failed in test' : '',
            ]],
        ]);
    });
}

/** A result post as PayU sends it, with a valid reverse hash unless $forged. */
function payuPost(string $txnid, string $status, float $amount, string $module, bool $forged = false): array
{
    $data = [
        'key' => 'TESTKEY', 'txnid' => $txnid, 'amount' => number_format($amount, 2, '.', ''),
        'productinfo' => 'Test', 'firstname' => 'Devotee', 'email' => 'devotee@example.test',
        'udf1' => $module, 'udf2' => '', 'udf3' => '', 'udf4' => '', 'udf5' => '',
        'status' => $status, 'mihpayid' => '403993715500000001',
    ];
    $data['hash'] = $forged ? str_repeat('0', 128) : hash('sha512', implode('|', [
        'TESTSALT', $status, '', '', '', '', '', '', '', '', '', $module,
        $data['email'], $data['firstname'], $data['productinfo'], $data['amount'], $txnid, 'TESTKEY',
    ]));

    return $data;
}

/** A pooja of the central list. */
function centralPooja(string $name, array $attributes = []): App\Models\Pooja
{
    return App\Models\Pooja::query()->forceCreate($attributes + [
        'pooja_code' => 'CP-' . Illuminate\Support\Str::upper(Illuminate\Support\Str::random(8)), 'name' => $name,
        'slug' => Illuminate\Support\Str::slug($name) . '-' . Illuminate\Support\Str::lower(Illuminate\Support\Str::random(5)),
        'duration_minutes' => 90, 'status' => 'active', 'is_active' => true,
    ]);
}

/** A pooja row as the priest forms send it: $pooja is an id, "keep", or "new:Name". */
function poojaRow(int|string $pooja, array $packages = [['price' => '3100']], array $more = []): array
{
    $new = str_starts_with((string) $pooja, 'new:');

    return $more + [
        'pooja' => $new ? 'new' : (string) $pooja, 'new_name' => $new ? substr((string) $pooja, 4) : '', 'duration' => '90',
        'packages' => array_map(fn ($package) => $package + ['type' => 'standard'], $packages),
    ];
}

function joinPayload(array $overrides = []): array
{
    $language = App\Models\Language::query()->firstOrCreate(['name' => 'Telugu'], ['code' => 'te']);

    return array_merge([
        'name' => 'Zqkarthik  Sharma',
        'mobile' => '+91 98123 45670',
        'email' => 'Zqkarthik@Example.test',
        'location' => 'Hyderabad',
        'experience_years' => '12',
        'specialization' => 'Vedic Poojas',
        'languages' => [$language->id],
        'bio' => 'Studied in Tirupati.',
        'services' => [
            poojaRow('new:Zqganapathi Homam'),
            ['pooja' => '', 'duration' => '', 'packages' => [['type' => 'standard', 'price' => '']]],
        ],
        'consent' => '1',
    ], $overrides);
}

function joinedPriest(): ?App\Models\PujariProfile
{
    return App\Models\PujariProfile::query()->whereHas('user', fn ($q) => $q->where('email', 'zqkarthik@example.test'))->first();
}

function linkPriest(array $attributes = []): App\Models\PujariProfile
{
    $user = App\Models\User::query()->forceCreate(['name' => 'Zqkarthik Sharma', 'email' => 'zqlink@example.test', 'mobile' => '+91 9812345670', 'password' => 'x', 'status' => 'active']);
    App\Models\UserProfile::query()->create(['user_id' => $user->id, 'first_name' => 'Zqkarthik', 'last_name' => 'Sharma', 'display_name' => 'Zqkarthik Sharma']);
    $priest = App\Models\PujariProfile::query()->forceCreate($attributes + [
        'user_id' => $user->id, 'pujari_number' => 'PUJ-' . Illuminate\Support\Str::upper(Illuminate\Support\Str::random(8)), 'display_name' => 'Zqkarthik Sharma', 'location' => 'Hyderabad',
        'experience_years' => 12, 'profile_status' => 'active', 'verification_status' => 'approved', 'is_active' => true,
    ]);
    $priest->experiences()->create(['title' => 'Vedic Poojas', 'experience_years' => 12]);
    $priest->languages()->create(['language_id' => App\Models\Language::query()->firstOrCreate(['name' => 'Telugu'], ['code' => 'te'])->id]);
    $priest->services()->create(['service_name' => 'Ganapathi Homam', 'price' => 3100, 'duration_minutes' => 90, 'is_active' => true, 'sort_order' => 1]);

    return $priest->fresh();
}

/** The form exactly as the page shows it, with changes on top. */
function linkForm($test, string $token, array $overrides = []): array
{
    $html = $test->get(route('priest.update', $token))->assertOk()->getContent();
    preg_match('/name="seen" value="(\w+)"/', $html, $seen);
    $priest = App\Models\PujariProfile::query()->whereHas('user', fn ($q) => $q->where('email', 'zqlink@example.test'))->first();

    return array_merge([
        'seen' => $seen[1], 'location' => $priest->location, 'experience_years' => $priest->experience_years,
        'specialization' => $priest->experiences()->value('title'), 'languages' => $priest->languages()->pluck('language_id')->all(), 'bio' => $priest->bio,
        'services' => $priest->services()->where('is_active', true)->get()->map(fn ($s) => App\Services\Priests\PriestPoojas::formRow(App\Services\Priests\PriestPoojas::row($s)))->all(),
    ], $overrides);
}

function openLink($test, App\Models\PujariProfile $priest): string
{
    $token = App\Models\PriestUpdate::issue($priest);
    $test->post(route('priest.update.confirm', $token), ['mobile' => '098123 45670'])->assertRedirect(route('priest.update', $token))->assertSessionHasNoErrors();

    return $token;
}

/** A paid, confirmed booking of this pooja made by the customer on the pooja page, unless told otherwise. */
function poojaBookingOf(App\Models\User $user, App\Models\Pooja $pooja, array $attributes = []): App\Models\Booking
{
    $currency = App\Models\Currency::query()->firstOrCreate(['code' => 'INR'], ['name' => 'Indian Rupee', 'symbol' => '₹', 'decimal_places' => 2, 'is_active' => true]);

    return App\Models\Booking::query()->forceCreate($attributes + [
        'customer_profile_id' => $user->customerProfile->id, 'currency_id' => $currency->id, 'pooja_id' => $pooja->id,
        'booking_id' => 'PNB-T-' . strtoupper(uniqid()), 'reference_id' => 'REF-T-' . strtoupper(uniqid()),
        'status' => 'confirmed', 'booking_date' => now()->addDays(3)->toDateString(), 'start_time' => '07:00:00', 'end_time' => '08:00:00',
        'total_amount' => 3000, 'payment_confirmed_at' => now(),
    ]);
}

/** A delivered and paid order of this customer with these products, unless told otherwise. */
function deliveredOrderOf(App\Models\User $user, array $products, array $attributes = []): App\Models\Order
{
    $order = App\Models\Order::query()->forceCreate($attributes + [
        'customer_profile_id' => $user->customerProfile->id, 'order_id' => 'PN-T-' . strtoupper(uniqid()), 'reference_id' => 'REF-O-' . uniqid(),
        'status' => 'delivered', 'fulfillment_status' => 'delivered', 'currency_code' => 'INR', 'subtotal' => 300, 'total_amount' => 300,
        'payment_status' => 'paid', 'payment_method' => 'cod', 'placed_at' => now()->subDays(5), 'delivered_at' => now()->subDay(),
    ]);
    foreach ($products as $product) {
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_sku' => $product->sku, 'quantity' => 1, 'unit_price' => 300, 'line_total' => 300]);
    }

    return $order;
}
