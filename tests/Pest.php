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
