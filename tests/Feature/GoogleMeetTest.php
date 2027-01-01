<?php

use App\Mail\AdminAlertMail;
use App\Mail\MeetingLinkMail;
use App\Mail\PoojaBookingConfirmedMail;
use App\Mail\PriestBookingConfirmedMail;
use App\Mail\PriestBookingNoticeMail;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingMeeting;
use App\Models\BookingPayment;
use App\Models\GoogleMeetConnection;
use App\Models\PriestBooking;
use App\Models\PriestBookingPayment;
use App\Models\PujariProfile;
use App\Services\Booking\PoojaBookingPayments;
use App\Services\Meetings\BookingMeetings;
use App\Services\Meetings\GoogleMeet;
use App\Services\Meetings\MeetingLinkSender;
use Illuminate\Database\QueryException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

/* A Google Meet link for every paid booking. Google and PayU are always faked here. */

beforeEach(function () {
    GoogleMeetConnection::query()->delete();
    BookingMeeting::query()->delete();
    config(['services.google_meet' => ['client_id' => 'meet-client', 'client_secret' => 'meet-secret'], 'mail.admin_address' => 'team@example.test']);
    fakePayuKeys();
    Mail::fake();
    meetFake();
    $this->priest = linkPriest();
    $this->user = accountUser(['name' => 'Meet Tester']);
});

/** Answers for Google and PayU. $GLOBALS['meetFake']: 'ok', 'down', 'timeout', 'invalid_grant', 'forbidden' or 'bad_link'. */
function meetFake(string $mode = 'ok'): void
{
    $GLOBALS['meetFake'] = $mode;
    if (app()->bound('tests.meet-fake')) {
        return;
    }
    app()->instance('tests.meet-fake', true);
    $GLOBALS['meetCalls'] = 0;
    $GLOBALS['payuFake'] = ['status' => 'success', 'amount' => 3000, 'mihpayid' => (string) random_int(100000000000, 999999999999)];

    Http::preventStrayRequests();
    Http::fake(function ($request) {
        $mode = $GLOBALS['meetFake'];
        if (str_contains($request->url(), 'oauth2.googleapis.com/token')) {
            return $mode === 'invalid_grant'
                ? Http::response(['error' => 'invalid_grant', 'error_description' => 'SECRET-DETAIL'], 400)
                : Http::response(['access_token' => 'SECRET-ACCESS', 'expires_in' => 3599]);
        }
        if (str_contains($request->url(), 'meet.googleapis.com/v2/spaces')) {
            $GLOBALS['meetCalls']++;
            if ($during = $GLOBALS['meetDuring'] ?? null) {
                $GLOBALS['meetDuring'] = null;
                $during();
            }
            expect($request->data())->toBe(['config' => ['accessType' => 'OPEN']])->and($request->header('Authorization'))->toBe(['Bearer SECRET-ACCESS']);

            return match ($mode) {
                'down' => Http::response('SECRET-DETAIL', 503),
                'forbidden' => Http::response(['error' => ['code' => 403, 'message' => 'SECRET-DETAIL']], 403),
                'timeout' => throw new ConnectionException('SECRET-DETAIL'),
                default => Http::response(['name' => 'spaces/S' . $GLOBALS['meetCalls'], 'meetingCode' => 'abc',
                    'meetingUri' => $mode === 'bad_link' ? 'https://evil.example/abc' : 'https://meet.google.com/abc-defg-' . str_pad((string) $GLOBALS['meetCalls'], 3, 'x', STR_PAD_LEFT)]),
            };
        }

        $payu = $GLOBALS['payuFake'];
        $txnid = (string) $request['var1'];

        return Http::response(['status' => 1, 'msg' => 'ok', 'transaction_details' => [$txnid => ['mihpayid' => $payu['mihpayid'], 'txnid' => $txnid, 'status' => $payu['status'],
            'amt' => number_format($payu['amount'], 2, '.', ''), 'transaction_amount' => number_format($payu['amount'], 2, '.', ''), 'unmappedstatus' => 'captured', 'mode' => 'UPI', 'field9' => '']]]);
    });
}

function meetConnect(array $attributes = []): GoogleMeetConnection
{
    $key = hash_hkdf('sha256', 'meet-secret', 32, 'poojago google meet refresh token');

    return GoogleMeetConnection::query()->create($attributes + ['account_email' => 'meet@example.test', 'connected_at' => now(),
        'refresh_token' => (new Encrypter($key, 'aes-256-gcm'))->encryptString('SECRET-REFRESH')]);
}

/** A priest booking of the test's user (or a guest), waiting for its PayU payment. */
function meetPriestBooking($test, array $attributes = [], bool $guest = false): PriestBooking
{
    $service = $test->priest->services()->first();
    $booking = accountPriestBooking($attributes + ['pujari_profile_id' => $test->priest->id, 'pujari_service_id' => $service->id, 'email' => 'devotee@example.test', 'total_amount' => 3000,
        'booking_status' => 'pending_payment', 'payment_status' => 'pending', 'payment_expires_at' => now()->addMinutes(15)] + ($guest ? [] : ['user_id' => $test->user->id]));
    PriestBookingPayment::create(['priest_booking_id' => $booking->id, 'gateway' => 'payu', 'gateway_order_id' => 'PRIEST_' . $booking->id . '_' . strtoupper(Str::random(8)),
        'amount' => 3000, 'currency' => 'INR', 'payment_status' => 'pending']);

    return $booking;
}

/** The browser comes back from PayU and the webhook arrives too. */
function meetPayPriest($test, PriestBooking $booking): PriestBooking
{
    $GLOBALS['payuFake']['mihpayid'] = (string) random_int(100000000000, 999999999999);
    $order = $booking->payments()->value('gateway_order_id');
    $test->get(route('priest.booking.payment.return', ['order_id' => $order]));
    $test->post(route('payu.webhook'), payuPost($order, 'success', 3000, 'priest'))->assertOk();

    return $booking->fresh();
}

/** A pooja booking paid through PayU, with this priest if one is given. */
function meetPoojaPaid($test, ?PujariProfile $priest = null, int $capacity = 3): Booking
{
    DB::table('pujari_profiles')->update(['is_active' => false]); // nobody is assigned by itself
    $pooja = centralPooja('Meet Homam');
    $day = now('Asia/Kolkata')->addDays(3)->toDateString();
    $schedule = DB::table('temple_pooja_schedules')->insertGetId(['pooja_id' => $pooja->id, 'schedule_type' => 'specific', 'schedule_date' => $day, 'start_time' => '07:00', 'end_time' => '08:00',
        'slot_duration_minutes' => 60, 'capacity' => 3, 'status' => 'active', 'timezone' => 'Asia/Kolkata', 'created_at' => now(), 'updated_at' => now()]);
    $slot = DB::table('booking_slots')->insertGetId(['temple_pooja_schedule_id' => $schedule, 'slot_date' => $day, 'start_time' => '07:00', 'end_time' => '08:00', 'capacity' => $capacity,
        'booked_count' => 0, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
    $booking = poojaBookingOf($test->user, $pooja, ['status' => 'pending_payment', 'payment_confirmed_at' => null, 'booking_date' => $day, 'booking_slot_id' => $slot, 'devotee_name' => 'Meet Tester']);
    if ($priest) {
        meetAssign($booking, $priest);
    }
    $GLOBALS['payuFake']['mihpayid'] = (string) random_int(100000000000, 999999999999);
    $payment = BookingPayment::create(['booking_id' => $booking->id, 'gateway' => 'payu', 'gateway_order_id' => 'POOJA_' . $booking->id . '_' . strtoupper(Str::random(8)), 'amount' => 3000, 'currency' => 'INR', 'payment_status' => 'pending']);
    app(PoojaBookingPayments::class)->sync($payment);
    app(PoojaBookingPayments::class)->sync($payment->fresh());

    return $booking->fresh();
}

function meetAssign(Booking $booking, PujariProfile $priest): void
{
    BookingAssignment::query()->where('booking_id', $booking->id)->delete();
    BookingAssignment::query()->forceCreate(['booking_id' => $booking->id, 'pujari_profile_id' => $priest->id, 'status' => 'assigned', 'is_primary' => true, 'assigned_at' => now()]);
}

function meetOf(Booking|PriestBooking $booking): ?BookingMeeting
{
    return BookingMeeting::query()->where('booking_type', $booking instanceof PriestBooking ? 'priest' : 'pooja')->where('booking_id', $booking->id)->first();
}

function meetRun(): int
{
    return app(MeetingLinkSender::class)->run();
}

/** As if the server had the code but not yet the two tables. */
function meetWithoutTables(): void
{
    DB::connection()->beforeExecuting(function (string $query) {
        if (str_contains($query, 'booking_meetings') || str_contains($query, 'google_meet_connections')) {
            throw new QueryException('mysql', $query, [], new class extends PDOException { protected $code = '42S02'; });
        }
    });
}

it('gives a paid priest booking one link, in both emails, however often PayU calls back', function () {
    meetConnect();
    $booking = meetPayPriest($this, meetPriestBooking($this));

    $meeting = meetOf($booking);
    expect($booking->booking_status)->toBe('confirmed')->and($meeting->status)->toBe('ready')->and($GLOBALS['meetCalls'])->toBe(1)
        ->and($meeting->customer_emailed_at)->not->toBeNull()->and($meeting->priest_emailed_at)->not->toBeNull();

    $when = BookingMeetings::when($booking);
    expect($when)->toEndWith('7:30 AM IST');
    foreach ([[PriestBookingConfirmedMail::class, 'devotee@example.test', true], [PriestBookingNoticeMail::class, 'zqlink@example.test', false]] as [$class, $to, $customer]) {
        $mail = Mail::sent($class)->sole();
        expect($mail->hasTo($to))->toBeTrue();
        $mail->assertSeeInHtml('Join on Google Meet')->assertSeeInHtml($when)->assertSeeInHtml('No Google account is needed')->assertSeeInHtml('allow the camera and microphone')
            ->assertSeeInHtml('do not share this link');
        expect(substr_count($mail->render(), $meeting->meeting_uri))->toBe(3);
        $customer ? $mail->assertSeeInHtml('one device') : $mail->assertDontSeeInHtml('one device');
    }

    // Everyone has it: the scheduled task has nothing left to send.
    $this->travel(15)->minutes();
    meetRun();
    Mail::assertNotSent(MeetingLinkMail::class);
});

it('gives a paid pooja booking one link, and the priest gets it once assigned', function () {
    meetConnect();
    $booking = meetPoojaPaid($this);
    $meeting = meetOf($booking);

    expect($booking->status)->toBe('confirmed')->and($GLOBALS['meetCalls'])->toBe(1)->and($meeting->status)->toBe('ready')->and($meeting->priest_emailed_at)->toBeNull();
    Mail::sent(PoojaBookingConfirmedMail::class)->sole()->assertSeeInHtml($meeting->meeting_uri);

    // The first priest: the same link.
    meetAssign($booking, $this->priest);
    app(BookingMeetings::class)->sync($booking);
    $this->travel(15)->minutes();
    meetRun();
    $mail = Mail::sent(MeetingLinkMail::class)->sole();
    expect($mail->hasTo('zqlink@example.test'))->toBeTrue()->and($GLOBALS['meetCalls'])->toBe(1);
    $mail->assertSeeInHtml($meeting->meeting_uri)->assertDontSeeInHtml('one device');
});

it('works as before without a Client ID, without an account and without the tables', function (string $case) {
    match ($case) {
        'not configured' => [meetConnect(), config(['services.google_meet' => ['client_id' => '', 'client_secret' => '']])],
        'not connected' => null,
        'no tables' => meetWithoutTables(),
    };

    $booking = meetPayPriest($this, meetPriestBooking($this));
    expect($booking->booking_status)->toBe('confirmed')->and($GLOBALS['meetCalls'])->toBe(0);
    foreach ([PriestBookingConfirmedMail::class, PriestBookingNoticeMail::class] as $class) {
        Mail::sent($class)->sole()->assertDontSeeInHtml('Google Meet');
    }
    expect(meetPoojaPaid($this, $this->priest)->status)->toBe('confirmed');
    $this->actingAs($this->user)->get(route('dashboard.bookings.show', ['type' => 'priest', 'reference' => $booking->booking_number]))->assertOk()->assertDontSee('Google Meet');
    $this->post(route('dashboard.bookings.cancel', ['type' => 'priest', 'reference' => $booking->booking_number]), ['confirm' => '1'])->assertSessionHasNoErrors();
    expect($booking->fresh()->booking_status)->toBe('cancelled')->and(meetRun())->toBe(0);
})->with(['not configured', 'not connected', 'no tables']);

it('never lets a Google problem touch the payment, and sends the link later', function (string $mode) {
    meetConnect();
    meetFake($mode);
    $logged = '';
    Log::listen(function ($log) use (&$logged) { $logged .= $log->message . json_encode($log->context); });

    $booking = meetPayPriest($this, meetPriestBooking($this));
    expect($booking->booking_status)->toBe('confirmed')->and($booking->payment_status)->toBe('paid')->and(meetOf($booking)->status)->toBe('pending');
    foreach ([PriestBookingConfirmedMail::class, PriestBookingNoticeMail::class] as $class) {
        Mail::sent($class)->sole()->assertSeeInHtml('will follow by email')->assertDontSeeInHtml('Join on Google Meet');
    }
    $this->actingAs($this->user)->get(route('dashboard.bookings.show', ['type' => 'priest', 'reference' => $booking->booking_number]))->assertOk()->assertSee('Your link to join is being made');

    meetFake();
    $this->travel(3)->minutes();
    meetRun();
    expect(meetOf($booking)->status)->toBe('ready');
    $mails = Mail::sent(MeetingLinkMail::class);
    expect($mails)->toHaveCount(2)->and($mails->contains(fn ($mail) => $mail->hasTo('devotee@example.test')))->toBeTrue()->and($mails->contains(fn ($mail) => $mail->hasTo('zqlink@example.test')))->toBeTrue();
    expect($mails->first()->subjectLine())->toStartWith('Your Google Meet link');
    foreach ($mails as $mail) {
        $mail->assertSeeInHtml(meetOf($booking)->meeting_uri);
    }

    // Once only.
    $this->travel(3)->hours();
    meetRun();
    expect(Mail::sent(MeetingLinkMail::class))->toHaveCount(2);
    expect($logged)->not->toContain('SECRET')->not->toContain('meet.google.com')->not->toContain('meet-secret')->toContain('Google Meet link could not be made');
})->with(['down', 'timeout', 'forbidden', 'bad_link']);

it('waits longer after each failure and alerts the team once per booking', function () {
    meetConnect();
    meetFake('down');
    $booking = meetPayPriest($this, meetPriestBooking($this));
    $waits = [];
    foreach (range(1, 7) as $i) {
        $next = meetOf($booking)->next_attempt_at;
        $waits[] = (int) round(now()->diffInMinutes($next));
        $calls = $GLOBALS['meetCalls'];
        meetRun();
        expect($GLOBALS['meetCalls'])->toBe($calls); // not before its time
        $this->travelTo($next->copy()->addSecond());
        meetRun();
    }
    expect($waits)->toBe([2, 5, 15, 30, 60, 120, 240]);
    $alerts = Mail::sent(AdminAlertMail::class, fn ($mail) => str_contains($mail->subjectText, 'no Google Meet link yet'));
    expect($alerts)->toHaveCount(1)->and($alerts->first()->hasTo('team@example.test'))->toBeTrue();

    // The pooja has started: no more tries.
    $this->travelTo(BookingMeetings::startsAt($booking)->addMinute());
    $calls = $GLOBALS['meetCalls'];
    meetRun();
    $this->travel(1)->days();
    meetRun();
    expect($GLOBALS['meetCalls'])->toBe($calls)->and(meetOf($booking)->next_attempt_at)->toBeNull();
});

it('alerts the team once when Google takes the permission back, and carries on after connecting again', function () {
    meetConnect();
    meetFake('invalid_grant');
    $one = meetPayPriest($this, meetPriestBooking($this));
    $two = meetPayPriest($this, meetPriestBooking($this, ['start_time' => '10:00:00', 'end_time' => '11:00:00']));
    expect($two->booking_status)->toBe('confirmed')->and(GoogleMeet::connection()->needsReconnect())->toBeTrue();
    foreach (range(1, 4) as $i) {
        $this->travel(2)->hours();
        meetRun();
    }
    $alerts = Mail::sent(AdminAlertMail::class, fn ($mail) => str_contains($mail->subjectText, 'Google Meet'));
    expect($alerts)->toHaveCount(1)->and($alerts->first()->subjectText)->toContain('connect Google Meet again');

    GoogleMeetConnection::query()->delete();
    meetConnect();
    meetFake();
    meetRun();
    expect(meetOf($one)->status)->toBe('ready')->and(meetOf($two)->status)->toBe('ready')->and(Mail::sent(MeetingLinkMail::class))->toHaveCount(4)
        ->and(meetOf($one)->meeting_uri)->not->toBe(meetOf($two)->meeting_uri);
});

it('makes a new link when the priest changes, and never sends it to the old priest', function () {
    meetConnect();
    $booking = meetPoojaPaid($this, $this->priest);
    $old = meetOf($booking)->meeting_uri;
    expect(meetOf($booking)->priest_emailed_at)->not->toBeNull();

    DB::table('users')->where('id', $this->priest->user_id)->update(['email' => 'old-priest@example.test', 'mobile' => '9000000001']);
    $new = linkPriest();
    meetAssign($booking, $new);
    // Before the link is renewed, the old one is already hidden.
    expect(BookingMeetings::details($booking)['url'])->toBeNull();
    app(BookingMeetings::class)->sync($booking);
    $this->travel(15)->minutes();
    meetRun();

    $link = meetOf($booking)->meeting_uri;
    expect($link)->not->toBe($old);
    $mails = Mail::sent(MeetingLinkMail::class);
    expect($mails)->toHaveCount(2)->and($mails->contains(fn ($mail) => $mail->hasTo('zqlink@example.test')))->toBeTrue()
        ->and($mails->contains(fn ($mail) => $mail->hasTo($this->user->email)))->toBeTrue()
        ->and($mails->contains(fn ($mail) => $mail->hasTo('old-priest@example.test')))->toBeFalse();
    foreach ($mails as $mail) {
        $mail->assertSeeInHtml($link)->assertDontSeeInHtml($old);
    }
});

it('gives no link to a booking the team must look at first', function () {
    meetConnect();
    meetPayPriest($this, meetPriestBooking($this));
    $review = meetPayPriest($this, meetPriestBooking($this)); // the same time again
    expect($review->booking_status)->toBe('payment_review')->and(meetOf($review))->toBeNull();

    $pooja = meetPoojaPaid($this, null, 0);
    expect($pooja->status)->toBe('payment_received_pending_resolution')->and(meetOf($pooja))->toBeNull()->and($GLOBALS['meetCalls'])->toBe(1);
    Mail::sent(PoojaBookingConfirmedMail::class)->sole()->assertDontSeeInHtml('Google Meet');

    // The team confirms it (in the admin): the website makes sure both get the link.
    $review->update(['booking_status' => 'confirmed', 'start_time' => '15:00:00', 'end_time' => '16:00:00']);
    app(BookingMeetings::class)->sync($review);
    $this->travel(15)->minutes();
    meetRun();
    expect(Mail::sent(MeetingLinkMail::class))->toHaveCount(2);
});

it('hides the link of a cancelled booking and makes a new one when it is on again', function () {
    meetConnect();
    $booking = meetPayPriest($this, meetPriestBooking($this));
    $old = meetOf($booking)->meeting_uri;
    $page = route('dashboard.bookings.show', ['type' => 'priest', 'reference' => $booking->booking_number]);
    $this->actingAs($this->user)->get($page)->assertSee($old);

    $this->post(route('dashboard.bookings.cancel', ['type' => 'priest', 'reference' => $booking->booking_number]), ['confirm' => '1'])->assertSessionHasNoErrors();
    expect(meetOf($booking)->status)->toBe('cancelled')->and(BookingMeetings::details($booking->fresh()))->toBeNull();
    $this->get($page)->assertOk()->assertDontSee('meet.google.com')->assertDontSee('Join on Google Meet');
    foreach (Mail::sent(PriestBookingNoticeMail::class, fn ($mail) => $mail->cancelled) as $mail) {
        $mail->assertDontSeeInHtml('meet.google.com');
    }
    $this->travel(1)->hours();
    meetRun();
    Mail::assertNotSent(MeetingLinkMail::class);

    $booking->refresh()->update(['booking_status' => 'confirmed']);
    app(BookingMeetings::class)->sync($booking);
    $this->travel(15)->minutes();
    meetRun();
    expect(meetOf($booking)->meeting_uri)->not->toBe($old)->and(Mail::sent(MeetingLinkMail::class))->toHaveCount(2);
});

it('shows the link only to the customer of the booking, on a page that is never stored or measured', function () {
    config(['services.google_analytics.measurement_id' => 'G-TEST12345']);
    meetConnect();
    $priestBooking = meetPayPriest($this, meetPriestBooking($this));
    $poojaBooking = meetPoojaPaid($this);
    $this->flushSession();

    foreach (['priest' => [$priestBooking, $priestBooking->booking_number], 'pooja' => [$poojaBooking, $poojaBooking->booking_id]] as $type => [$booking, $reference]) {
        $page = route('dashboard.bookings.show', ['type' => $type, 'reference' => $reference]);
        $link = meetOf($booking)->meeting_uri;

        auth()->logout();
        $open = function ($user) use ($page) {
            app()->forgetScopedInstances(); // one request, one customer account

            return $this->actingAs($user)->get($page);
        };
        $this->get($page)->assertRedirect()->assertDontSee('meet.google.com');
        $open(accountUser())->assertNotFound()->assertDontSee('meet.google.com');
        $open($this->priest->user)->assertNotFound()->assertDontSee('meet.google.com');

        $response = $open($this->user)->assertOk()
            ->assertSee('<a href="' . $link . '" class="btn ac-btn rounded-pill px-4" target="_blank" rel="noopener noreferrer">', false)
            ->assertSee('No Google account is needed')->assertSee('noindex')->assertDontSee('pg-analytics', false);
        expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
        $this->get(route('dashboard.bookings'))->assertOk()->assertDontSee('meet.google.com');
    }

    expect(json_encode([meetOf($priestBooking), GoogleMeet::connection()]))->not->toContain('meet.google.com')->not->toContain('spaces')->not->toContain('refresh_token');
});

it('shows the link on the success page only to the person who booked', function (bool $guest) {
    meetConnect();
    $booking = meetPriestBooking($this, guest: $guest);
    $order = $booking->payments()->value('gateway_order_id');
    $return = route('priest.booking.payment.return', ['order_id' => $order]);
    $success = route('priest.booking.success', ['slug' => $this->priest->public_slug]);

    $guest ? $this->withSession(['priest_booking_hold' => $booking->id]) : $this->actingAs($this->user);
    $this->get($return)->assertRedirect($success);
    $response = $this->get($success)->assertOk()->assertSee(meetOf($booking)->meeting_uri)->assertSee('rel="noopener noreferrer"', false)->assertDontSee('style="', false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');

    // Somebody else opens the shared payment address, as a visitor and signed in.
    foreach ([null, accountUser(), $this->priest->user] as $other) {
        $this->flushSession();
        auth()->logout();
        $other && $this->actingAs($other);
        $this->get($success)->assertRedirect();
        $this->get($return)->assertRedirect($success);
        $this->get($success)->assertOk()->assertDontSee('meet.google.com')->assertDontSee('Join on Google Meet')->assertSee('sent to you by email');
    }
})->with(['signed in' => false, 'guest' => true]);

it('checks links and says what is online', function () {
    expect(GoogleMeet::isMeetLink('https://meet.google.com/abc-defg-hij'))->toBeTrue();
    foreach ([null, '', 'http://meet.google.com/abc', 'https://meet.google.com.evil.example/abc', 'https://meet.google.com@evil.example/', 'https://meet.google.com/a"><script>', "https://meet.google.com/abc\n", 'javascript:alert(1)'] as $bad) {
        expect(GoogleMeet::isMeetLink($bad))->toBeFalse();
    }

    // A link in the database that is not Google Meet's is never shown.
    meetConnect();
    $booking = meetPayPriest($this, meetPriestBooking($this));
    meetOf($booking)->update(['meeting_uri' => 'https://evil.example/x']);
    expect(BookingMeetings::details($booking)['url'])->toBeNull();

    $pooja = poojaBookingOf($this->user, centralPooja('Home Homam'));
    expect(BookingMeetings::needsLink($pooja))->toBeTrue();
    $pooja->service_mode = 'home_visit';
    expect(BookingMeetings::needsLink($pooja))->toBe(! str_starts_with((string) $pooja->serviceModeLabel(), 'At '));
});

/** The page reads itself again like this (frontend/partials/_meet). */
function meetLookAgain($test, string $page)
{
    return $test->get($page, ['Accept' => 'text/html', 'X-Requested-With' => 'XMLHttpRequest']);
}

it('lets a customer who is back before Google has answered see the link without a refresh', function (bool $guest) {
    config(['services.google_analytics.measurement_id' => 'G-TEST12345']);
    meetConnect();
    $booking = meetPriestBooking($this, guest: $guest);
    $order = $booking->payments()->value('gateway_order_id');
    $success = route('priest.booking.success', ['slug' => $this->priest->public_slug]);
    $guest ? $this->withSession(['priest_booking_hold' => $booking->id]) : $this->actingAs($this->user);

    // PayU's webhook is first. While Google makes the link, the customer comes back through both return addresses.
    $seen = false;
    $GLOBALS['meetDuring'] = function () use ($order, $success, $booking, &$seen) {
        expect($booking->fresh()->payment_status)->toBe('paid');
        $this->post(route('payu.return'), payuPost($order, 'success', 3000, 'priest'))->assertRedirect();
        $this->get(route('priest.booking.payment.return', ['order_id' => $order]))->assertRedirect($success);
        foreach ([$this->get($success), meetLookAgain($this, $success)] as $page) {
            $page->assertOk()->assertSee('data-meet-pending aria-live="polite"', false)->assertSee('Your link to join is being made')->assertSee('new DOMParser()', false)
                ->assertDontSee('"https://meet.google.com', false)->assertDontSee('pg-analytics', false);
        }
        $seen = true;
    };
    $this->post(route('payu.webhook'), payuPost($order, 'success', 3000, 'priest'))->assertOk();
    expect($seen)->toBeTrue();

    // Looking again brings the link, and does nothing else.
    $sent = Mail::sent(PriestBookingConfirmedMail::class)->count();
    $requests = Http::recorded()->count();
    $link = meetOf($booking)->meeting_uri;
    $previous = session('_previous.url');
    meetLookAgain($this, $success)->assertOk()->assertSee('<a href="' . $link . '"', false)->assertSee('data-meet="', false)
        ->assertDontSee('data-meet-pending', false)->assertDontSee('new DOMParser()', false)->assertDontSee('aria-live="polite" >', false)->assertDontSee('pg-analytics', false);
    expect(Http::recorded()->count())->toBe($requests)->and(session('_previous.url'))->toBe($previous)
        ->and(Mail::sent(PriestBookingConfirmedMail::class)->count())->toBe($sent);

    // One link and one email each, also after the scheduled task.
    $this->travel(11)->minutes();
    app(MeetingLinkSender::class)->run();
    expect($GLOBALS['meetCalls'])->toBe(1)->and(BookingMeeting::query()->count())->toBe(1);
    Mail::assertSent(PriestBookingConfirmedMail::class, 1);
    Mail::assertSent(PriestBookingNoticeMail::class, 1);
    Mail::assertNotSent(MeetingLinkMail::class);

    // Nobody else gets it by looking again, nor the customer after the session is lost.
    foreach ([null, accountUser(), $this->priest->user] as $other) {
        $this->flushSession();
        auth()->logout();
        app()->forgetScopedInstances();
        $other && $this->actingAs($other);
        meetLookAgain($this, $success)->assertRedirect()->assertDontSee('meet.google.com');
        $this->get(route('priest.booking.payment.return', ['order_id' => $order]))->assertRedirect($success);
        meetLookAgain($this, $success)->assertOk()->assertDontSee('meet.google.com')->assertDontSee('data-meet', false);
    }
})->with(['signed in' => false, 'guest' => true]);

it('updates the booking pages in My Bookings in the same way, only for the customer', function (string $type) {
    config(['services.google_analytics.measurement_id' => 'G-TEST12345']);
    meetConnect();
    $GLOBALS['meetFake'] = 'down';
    $booking = $type === 'priest' ? meetPayPriest($this, meetPriestBooking($this)) : meetPoojaPaid($this);
    $page = route('dashboard.bookings.show', ['type' => $type, 'reference' => $type === 'priest' ? $booking->booking_number : $booking->booking_id]);
    $look = function ($user) use ($page) {
        $this->flushSession();
        auth()->logout();
        app()->forgetScopedInstances();
        $user && $this->actingAs($user);

        return meetLookAgain($this, $page);
    };

    $calls = $GLOBALS['meetCalls'];
    $look($this->user)->assertOk()->assertSee('data-meet-pending aria-live="polite"', false)->assertSee('new DOMParser()', false)->assertDontSee('pg-analytics', false)->assertDontSee('"https://meet.google.com', false);
    expect($GLOBALS['meetCalls'])->toBe($calls); // looking never asks Google

    $GLOBALS['meetFake'] = 'ok';
    $this->travel(3)->minutes();
    app(MeetingLinkSender::class)->run();
    $look($this->user)->assertOk()->assertSee(meetOf($booking)->meeting_uri)->assertDontSee('data-meet-pending', false)->assertDontSee('new DOMParser()', false);
    $look(null)->assertRedirect()->assertDontSee('meet.google.com');
    $look(accountUser())->assertNotFound()->assertDontSee('meet.google.com');
    $look($this->priest->user)->assertNotFound()->assertDontSee('meet.google.com');
})->with(['priest', 'pooja']);

it('makes one link for a pooja booking when PayU calls back while Google is answering', function () {
    meetConnect();
    $GLOBALS['meetDuring'] = function () {
        $order = BookingPayment::query()->latest('id')->value('gateway_order_id');
        $this->actingAs($this->user)->get(route('pooja.booking.payment.return', ['order_id' => $order]))->assertRedirect(route('dashboard.bookings'));
        $this->post(route('payu.webhook'), payuPost($order, 'success', 3000, 'pooja'))->assertOk();
    };
    $booking = meetPoojaPaid($this);
    expect($GLOBALS['meetDuring'])->toBeNull()->and($GLOBALS['meetCalls'])->toBe(1)->and(meetOf($booking)->status)->toBe('ready');
    Mail::assertSent(PoojaBookingConfirmedMail::class, 1);
});

it('makes one link when two requests ask at the same time', function () {
    meetConnect();
    $booking = meetPriestBooking($this, ['booking_status' => 'confirmed', 'payment_status' => 'paid']);
    BookingMeeting::query()->create(['booking_type' => 'priest', 'booking_id' => $booking->id, 'pujari_profile_id' => $this->priest->id, 'status' => 'pending',
        'claim_token' => str_repeat('a', 32), 'next_attempt_at' => now()->addMinutes(2)]);
    app(BookingMeetings::class)->sync($booking); // the other request is still asking Google
    app(BookingMeetings::class)->sync($booking, now: true);
    expect($GLOBALS['meetCalls'])->toBe(0);
    $this->travel(3)->minutes(); // it never came back
    app(BookingMeetings::class)->sync($booking);
    expect($GLOBALS['meetCalls'])->toBe(1)->and(meetOf($booking)->status)->toBe('ready');
});
