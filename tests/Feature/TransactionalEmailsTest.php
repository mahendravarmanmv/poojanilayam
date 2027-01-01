<?php

use App\Mail\AdminAlertMail;
use App\Mail\BookingCancelledMail;
use App\Mail\ContactEnquiryReceivedMail;
use App\Mail\DonationReceiptMail;
use App\Mail\PasswordChangedMail;
use App\Mail\PoojaBookingConfirmedMail;
use App\Mail\PriestBookingConfirmedMail;
use App\Mail\StoreOrderConfirmedMail;
use App\Mail\SupportTicketReceivedMail;
use App\Mail\WelcomeMail;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CartCheckoutSnapshot;
use App\Models\ContactEnquiry;
use App\Models\CustomerBookingCancellation;
use App\Models\Donation;
use App\Models\DonationReceipt;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Pooja;
use App\Models\PriestBookingPayment;
use App\Models\SupportTicket;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\BookingCancelledAlert;
use App\Notifications\EmailOneTimeCode;
use App\Notifications\PasswordResetLink;
use App\Services\Account\BookingCancellation;
use App\Services\Booking\BookingAvailabilityService;
use App\Services\Booking\BookingService;
use App\Services\Store\StoreOrderService;
use App\Support\EmailText;
use App\Support\SafeMail;
use App\Support\SupportContact;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

beforeEach(function () {
    config(['mail.delivery' => 'sync', 'mail.admin_address' => 'team@poojago.test', 'mail.support_address' => 'info@poojago.com', 'mail.customer_reply_to.address' => null]);
    // No admin "contact" email: the support inbox is used everywhere.
    SystemSetting::query()->where('group', 'contact')->delete();
    Cache::forget('support.contact');
});

/** A pooja booking awaiting payment, with its PayU payment row. */
function emailPendingPoojaBooking(User $user): array
{
    $currencyId = DB::table('currencies')->where('code', 'INR')->value('id') ?? DB::table('currencies')->insertGetId([
        'code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('currencies')->where('id', $currencyId)->update(['is_active' => true]);
    DB::table('tax_module')->where('module', 'poojas')->update(['is_enabled' => false]);

    $pooja = Pooja::query()->forceCreate([
        'pooja_code' => 'EM' . Str::upper(Str::random(8)), 'name' => 'Satyanarayana Pooja', 'slug' => 'em-pooja-' . Str::lower(Str::random(6)),
        'short_description' => 'Short', 'description' => 'Long', 'duration_minutes' => 60, 'status' => 'active', 'is_active' => true,
    ]);
    $pricingId = DB::table('pooja_pricing')->insertGetId([
        'pooja_id' => $pooja->id, 'currency_id' => $currencyId, 'pricing_type' => 'base', 'amount' => 1500, 'discount_amount' => 0,
        'includes_samagri' => false, 'is_default' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $day = BookingAvailabilityService::today()->addDays(4)->toDateString();
    $scheduleId = DB::table('temple_pooja_schedules')->insertGetId([
        'pooja_id' => $pooja->id, 'schedule_type' => 'specific', 'schedule_date' => $day, 'start_time' => '06:00', 'end_time' => '08:00',
        'slot_duration_minutes' => 60, 'capacity' => 2, 'status' => 'active', 'timezone' => 'Asia/Kolkata', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $slotId = DB::table('booking_slots')->insertGetId(['temple_pooja_schedule_id' => $scheduleId, 'slot_date' => $day, 'start_time' => '06:00', 'end_time' => '07:00', 'capacity' => 2, 'booked_count' => 0, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);

    $booking = app(BookingService::class)->createPendingBooking($user->id, [
        'pooja_id' => $pooja->id,
        'pooja_pricing_id' => $pricingId,
        'booking_slot_id' => $slotId,
        'devotee_name' => 'Lakshmi Devi',
        'devotee_phone' => '9876543210',
        'devotee_email' => 'devotee@example.test',
        'address' => ['recipient_name' => 'Lakshmi Devi', 'address_line_1' => '4 Temple Road', 'city' => 'Hyderabad', 'state' => 'Telangana', 'country' => 'India', 'postal_code' => '500001'],
    ]);

    $payment = BookingPayment::create([
        'booking_id' => $booking->id, 'gateway' => 'payu', 'gateway_order_id' => 'POOJA_' . $booking->id . '_EMAIL',
        'amount' => $booking->total_amount, 'currency' => 'INR', 'payment_status' => 'pending',
    ]);

    return [$booking, $payment];
}

/** PayU says this transaction is paid. */
function emailPayuPaid(string $orderId, float $amount): void
{
    fakePayuKeys();
    fakePayu('success', $amount, (string) random_int(100000000000, 999999999999));
}

function emailContactPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Asha', 'last_name' => 'Rao', 'email' => 'asha-' . uniqid() . '@example.test', 'mobile' => '9876543210',
        'reason' => 'pooja_booking', 'subject' => 'Question about Ganapathi Homam', 'message' => 'Can the priest bring the samagri?', 'consent' => '1',
        'form_opened' => Illuminate\Support\Facades\Crypt::encryptString((string) now()->subMinute()->timestamp),
    ], $overrides);
}

// ---------------------------------------------------------------- accounts

it('sends one welcome email when a new account verifies its email', function () {
    Mail::fake();
    Notification::fake();
    $email = 'welcome-' . uniqid() . '@example.test';

    $this->post(route('auth.register.store'), [
        'name' => 'Meera Iyer', 'email' => $email, 'password' => 'Secret#12345', 'password_confirmation' => 'Secret#12345',
    ])->assertRedirect(route('auth.otp-verification'));
    Mail::assertNothingSent(); // only the OTP so far

    $user = User::where('email', $email)->sole();
    $code = null;
    Notification::assertSentTo($user, EmailOneTimeCode::class, function ($n) use (&$code, $user) {
        preg_match('/\*\*(\d{6})\*\*/', implode(' ', $n->toMail($user)->introLines), $m);
        $code = $m[1] ?? null;

        return $code !== null;
    });

    $this->post(route('auth.otp-verification.store'), ['destination' => $email, 'purpose' => 'registration', 'otp' => $code])
        ->assertRedirect(route('dashboard.index'));

    Mail::assertSent(WelcomeMail::class, fn ($mail) => $mail->hasTo($email) && $mail->subjectLine() === 'Welcome to Pooja Go, Meera');
    Mail::assertSentCount(1);
});

it('sends a welcome email to a first-time Google user only', function () {
    Mail::fake();
    config(['services.google.client_id' => 'id.apps.googleusercontent.com', 'services.google.client_secret' => 'secret', 'services.google.redirect' => '/auth/google/callback']);

    $fake = function (string $email, string $sub) {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('enablePKCE')->andReturnSelf();
        $raw = ['sub' => $sub, 'email' => $email, 'email_verified' => true, 'name' => 'Gopal Krishna'];
        $provider->shouldReceive('user')->andReturn((new SocialiteUser)->setRaw($raw)->map(['id' => $sub, 'name' => $raw['name'], 'email' => $email]));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    };

    $email = 'google-' . uniqid() . '@gmail.test';
    $sub = 'g-' . uniqid();
    $fake($email, $sub);
    $this->get(route('auth.google.callback', ['code' => 'x', 'state' => 'y']))->assertRedirect(route('dashboard.index'));
    Mail::assertSent(WelcomeMail::class, fn ($mail) => $mail->hasTo($email));

    // Signing in again with the same Google account: no second welcome.
    auth()->logout();
    $fake($email, $sub);
    $this->get(route('auth.google.callback', ['code' => 'x', 'state' => 'y']))->assertRedirect(route('dashboard.index'));
    Mail::assertSentCount(1);
});

it('confirms a password reset and a password change by email', function () {
    Mail::fake();
    Notification::fake();
    $user = accountUser(['password' => 'Old#Secret123']);

    $this->post(route('auth.forgot-password.store'), ['email' => $user->email]);
    $url = null;
    Notification::assertSentTo($user, PasswordResetLink::class, function ($n) use (&$url, $user) {
        $url = $n->toMail($user)->actionUrl;

        return true;
    });
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    $this->post(route('auth.reset-password.store'), [
        'email' => $user->email, 'token' => $query['token'], 'password' => 'New#Secret123', 'password_confirmation' => 'New#Secret123',
    ])->assertRedirect(route('auth.login'));
    Mail::assertSent(PasswordChangedMail::class, fn ($mail) => $mail->hasTo($user->email) && $mail->via === 'reset');

    $this->actingAs($user->fresh())->put(route('dashboard.change-password.update'), [
        'current_password' => 'New#Secret123', 'new_password' => 'Newer#Secret456', 'new_password_confirmation' => 'Newer#Secret456',
    ])->assertRedirect(route('dashboard.change-password'));
    Mail::assertSent(PasswordChangedMail::class, fn ($mail) => $mail->via === 'account');
    Mail::assertSentCount(2);
});

// ---------------------------------------------------------------- bookings

it('emails the pooja booking confirmation and the team alert once, however often PayU calls back', function () {
    // No priest to assign: the booking stays "confirmed" (assigning is covered in PoojaPriestChoiceTest).
    \Illuminate\Support\Facades\DB::table('pujari_profiles')->update(['is_active' => false]);
    Mail::fake();
    $user = accountUser();
    [$booking, $payment] = emailPendingPoojaBooking($user);
    emailPayuPaid($payment->gateway_order_id, (float) $payment->amount);

    $this->actingAs($user)->get(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]))
        ->assertRedirect(route('dashboard.bookings'))->assertSessionHas('success');
    // Refresh of the return page.
    $this->actingAs($user)->get(route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect();

    expect($booking->fresh()->status)->toBe('confirmed');
    Mail::assertSent(PoojaBookingConfirmedMail::class, fn ($mail) => $mail->hasTo($user->email) && ! $mail->needsResolution
        && str_contains($mail->subjectLine(), $booking->booking_id));
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => $mail->hasTo('team@poojago.test') && str_contains($mail->subjectLine(), $booking->booking_id));
    Mail::assertSentCount(2);
});

it('emails the priest booking confirmation once after a verified payment', function () {
    Mail::fake();
    $user = accountUser();
    $booking = accountPriestBooking(['user_id' => $user->id, 'email' => 'ravi-' . uniqid() . '@example.test', 'booking_status' => 'pending_payment',
        'payment_status' => 'pending', 'payment_expires_at' => now()->addMinutes(15), 'booking_date' => now('Asia/Kolkata')->addDays(20)->toDateString()]);
    $payment = PriestBookingPayment::create([
        'priest_booking_id' => $booking->id, 'gateway' => 'payu', 'gateway_order_id' => 'PRIEST_EMAIL_' . $booking->id,
        'amount' => $booking->total_amount, 'currency' => 'INR', 'payment_status' => 'pending',
    ]);
    emailPayuPaid($payment->gateway_order_id, (float) $payment->amount);

    $this->get(route('priest.booking.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect();
    $this->get(route('priest.booking.payment.return', ['order_id' => $payment->gateway_order_id]))->assertRedirect();

    expect($booking->fresh()->payment_status)->toBe('paid');
    Mail::assertSent(PriestBookingConfirmedMail::class, fn ($mail) => $mail->hasTo($booking->email));
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => str_contains($mail->subjectLine(), $booking->booking_number) && str_contains($mail->note, 'go to the priest by email'));
    Mail::assertSent(\App\Mail\PriestBookingNoticeMail::class, fn ($mail) => $mail->hasTo($booking->pujariProfile->user->email) && ! $mail->cancelled);
    Mail::assertSentCount(3);
});

it('emails the customer and the team when a booking is cancelled from the account', function () {
    Mail::fake();
    Notification::fake();
    $user = accountUser();
    $booking = accountPriestBooking(['user_id' => $user->id, 'booking_date' => now('Asia/Kolkata')->addDays(10)->toDateString()]);

    $record = app(BookingCancellation::class)->cancel($user, 'priest', $booking, 'Plans changed');

    expect($record)->toBeInstanceOf(CustomerBookingCancellation::class);
    Mail::assertSent(BookingCancelledMail::class, fn ($mail) => $mail->hasTo($user->email) && $mail->serviceName === 'Griha Pravesam');
    Mail::assertSent(\App\Mail\PriestBookingNoticeMail::class, fn ($mail) => $mail->hasTo($booking->pujariProfile->user->email) && $mail->cancelled);
    Notification::assertSentOnDemand(BookingCancelledAlert::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'team@poojago.test');
});

// ---------------------------------------------------------------- store

it('emails a Cash on Delivery order once, not again on a double submit', function () {
    Mail::fake();
    $this->storeSettings(['shipping_flat_fee' => 0, 'free_shipping_threshold' => 0, 'cod_enabled' => true, 'online_payment_enabled' => true,
        'restrict_to_serviceable_pincodes' => false, 'max_quantity_per_item' => 10, 'payment_window_minutes' => 30]);
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(300, 5);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
    $this->get(route('store.checkout', ['address' => $address->id]))->assertOk();
    $token = session('store_checkout.checkout_token');
    $payload = ['checkout_token' => $token, 'delivery_address' => $address->id, 'payment_method' => 'cod',
        'expected_total' => (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount')];

    $this->post(route('store.checkout.store'), $payload)->assertRedirect();
    $this->post(route('store.checkout.store'), $payload);

    $order = Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->sole();
    Mail::assertSent(StoreOrderConfirmedMail::class, fn ($mail) => $mail->hasTo($user->email) && $mail->isCod()
        && $mail->subjectLine() === 'Order placed: ' . $order->order_id);
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => str_contains($mail->subjectLine(), $order->order_id));
    Mail::assertSentCount(2);
});

it('emails an online store order only when the payment is verified, once', function () {
    Mail::fake();
    fakePayuKeys();
    $this->storeSettings(['shipping_flat_fee' => 0, 'free_shipping_threshold' => 0, 'cod_enabled' => true, 'online_payment_enabled' => true,
        'restrict_to_serviceable_pincodes' => false, 'max_quantity_per_item' => 10, 'payment_window_minutes' => 30]);
    $user = $this->customer();
    $address = $this->addressFor($user);
    $product = $this->storeProduct(250, 5);

    $this->actingAs($user)->postJson(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
    $this->get(route('store.checkout', ['address' => $address->id]))->assertOk();
    $token = session('store_checkout.checkout_token');
    $this->post(route('store.checkout.store'), ['checkout_token' => $token, 'delivery_address' => $address->id, 'payment_method' => 'payu',
        'expected_total' => (float) CartCheckoutSnapshot::query()->where('checkout_token', $token)->value('total_amount')]);

    Mail::assertNothingSent(); // not paid yet

    $order = Order::query()->whereHas('customerProfile', fn ($q) => $q->where('user_id', $user->id))->sole();
    $payment = Payment::query()->where('payable_type', Order::class)->where('payable_id', $order->id)->sole();
    app(StoreOrderService::class)->markPaid($payment, 'CFPAY1');
    app(StoreOrderService::class)->markPaid($payment, 'CFPAY1'); // webhook after the browser return

    Mail::assertSent(StoreOrderConfirmedMail::class, fn ($mail) => $mail->hasTo($user->email) && ! $mail->isCod()
        && $mail->subjectLine() === 'Order confirmed: ' . $order->order_id);
    Mail::assertSentCount(2);
});

// ---------------------------------------------------------------- support

it('acknowledges a Contact Us enquiry and alerts the team with reply-to the sender', function () {
    Mail::fake();
    $payload = emailContactPayload();

    $this->post(route('support.contact.submit'), $payload)->assertRedirect()->assertSessionHas('success');

    Mail::assertSent(ContactEnquiryReceivedMail::class, fn ($mail) => $mail->hasTo($payload['email']));
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => $mail->hasTo('team@poojago.test') && $mail->hasReplyTo($payload['email']));
    Mail::assertSentCount(2);
});

it('sends nothing for spam caught by the hidden field', function () {
    Mail::fake();
    $this->post(route('support.contact.submit'), emailContactPayload(['website' => 'http://spam.example']))->assertRedirect();
    Mail::assertNothingSent();
});

it('acknowledges a support ticket and alerts the team', function () {
    Mail::fake();
    $user = accountUser();
    $categoryId = DB::table('support_categories')->insertGetId(['name' => 'Booking help', 'category_code' => 'EM-' . Str::random(5), 'active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
    $priorityCode = 'EMP-' . Str::random(5);
    DB::table('support_priorities')->insert(['name' => 'Normal', 'priority_code' => $priorityCode, 'active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);

    $this->actingAs($user)->post(route('support.raise-ticket.store'), [
        'issue_type' => $categoryId, 'subject' => 'Priest did not arrive', 'description' => 'The priest did not come at the booked time.',
        'priority' => $priorityCode, 'reference_id' => '', 'email' => $user->email, 'mobile' => '9876543210', 'consent' => '1',
    ])->assertRedirect(route('support.tickets'));

    $ticket = SupportTicket::query()->where('customer_profile_id', $user->customerProfile->id)->sole();
    Mail::assertSent(SupportTicketReceivedMail::class, fn ($mail) => $mail->hasTo($user->email) && $mail->category === 'Booking help');
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => str_contains($mail->subjectLine(), $ticket->ticket_id));
});

// ---------------------------------------------------------------- safety

it('never breaks the flow when the mail server fails, and logs it', function () {
    Mail::extend('broken', fn () => new class extends AbstractTransport {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Connection refused by test');
        }

        public function __toString(): string
        {
            return 'broken://';
        }
    });
    config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);
    Mail::forgetMailers();
    Log::spy();

    $payload = emailContactPayload();
    $this->post(route('support.contact.submit'), $payload)->assertRedirect()->assertSessionHas('success');

    expect(ContactEnquiry::query()->where('email', $payload['email'])->exists())->toBeTrue();
    Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => $message === 'Transactional email could not be sent.'
        && str_contains($context['error'], 'Connection refused by test'))->twice();
});

it('sends straight away by default and logs each send without the address', function () {
    config(['mail.delivery' => null]); // MAIL_DELIVERY not set, as on live
    Mail::fake();
    Log::spy();

    SafeMail::send('Someone@Example.test', new WelcomeMail(accountUser()), ['user_id' => 7]);
    SafeMail::notify(accountUser(['email' => 'otp@gmail.com']), new EmailOneTimeCode('123456'));

    Mail::assertSent(WelcomeMail::class); // sent inside the request, not after it
    Log::shouldHaveReceived('info')->withArgs(fn ($message, $context) => $message === 'Transactional email sent.'
        && $context === ['user_id' => 7, 'to_domain' => 'example.test', 'email' => 'WelcomeMail'])->once();
    Log::shouldHaveReceived('info')->withArgs(fn ($message, $context) => $message === 'Transactional email sent.'
        && $context['email'] === 'EmailOneTimeCode' && $context['to_domain'] === 'gmail.com')->once();
});

it('skips customers without a usable email address', function () {
    Mail::fake();
    expect(SafeMail::send(null, new WelcomeMail(accountUser())))->toBeFalse()
        ->and(SafeMail::send('not-an-email', new WelcomeMail(accountUser())))->toBeFalse();
    Mail::assertNothingSent();
});

it('falls back to the alert address, then the support inbox, for team alerts', function () {
    config(['mail.admin_address' => null, 'booking.admin_alert_email' => 'alerts@poojago.test']);
    expect(SafeMail::adminAddress())->toBe('alerts@poojago.test');
    config(['booking.admin_alert_email' => null, 'mail.from.address' => 'noreply@poojago.test']);
    expect(SafeMail::adminAddress())->toBe('info@poojago.com');
});

// ---------------------------------------------------------------- support inbox (info@poojago.com)

it('sets Reply-To to the support inbox on customer emails, and to the customer on team alerts', function () {
    Mail::fake();
    $payload = emailContactPayload();

    $this->post(route('support.contact.submit'), $payload)->assertRedirect();

    Mail::assertSent(ContactEnquiryReceivedMail::class, fn ($mail) => $mail->hasReplyTo('info@poojago.com') && ! $mail->hasReplyTo($payload['email']));
    Mail::assertSent(AdminAlertMail::class, fn ($mail) => $mail->hasReplyTo($payload['email']) && ! $mail->hasReplyTo('info@poojago.com'));

    config(['mail.customer_reply_to.address' => 'care@poojago.test']);
    expect((new WelcomeMail(accountUser()))->hasReplyTo('care@poojago.test'))->toBeTrue()
        ->and((new EmailOneTimeCode('123456'))->toMail(accountUser())->replyTo)->toBe([['care@poojago.test', 'Pooja Go Support']]);
});

it('shows the support inbox on the website when the admin has not set a contact email', function () {
    foreach (['support.contact', 'privacy', 'terms', 'about', 'home'] as $route) {
        $this->get(route($route))->assertOk()->assertSee('mailto:info@poojago.com', false)->assertDontSee('poojago.info@gmail.com');
    }

    $this->get(route('support.contact'))->assertSee('"email":"info@poojago.com"', false); // ContactPoint structured data
    $this->get(route('about'))->assertSee('"email":"info@poojago.com"', false);
    $this->get(route('privacy'))->assertDontSee('your-domain');
});

it('keeps the admin contact email as the source when it is set', function () {
    SystemSetting::query()->create(['group' => 'contact', 'key' => 'email', 'value' => 'desk@poojago.test', 'value_type' => 'string', 'is_public' => true, 'is_active' => true]);
    Cache::forget('support.contact');

    $this->get(route('support.contact'))->assertOk()->assertSee('mailto:desk@poojago.test', false);
    expect(SupportContact::details()['email'])->toBe('desk@poojago.test')
        ->and((new WelcomeMail(accountUser()))->hasReplyTo('info@poojago.com'))->toBeTrue(); // replies still reach the inbox
});

// ---------------------------------------------------------------- templates

/** One of every Pooja Go email, keyed by a readable name: all mailables plus the three notifications. */
function everyEmail(User $user): array
{
    [$booking] = emailPendingPoojaBooking($user);
    $priest = accountPriestBooking(['user_id' => $user->id, 'tax_details' => [['name' => 'GST', 'percentage' => 18, 'amount' => 360]], 'tax_amount' => 360, 'total_amount' => 2360]);
    $review = accountPriestBooking(['user_id' => $user->id, 'booking_status' => 'payment_review']);
    $cancellation = new CustomerBookingCancellation(['booking_type' => 'priest', 'booking_reference' => $priest->booking_number, 'paid_amount' => 2000,
        'refund_amount' => 1000, 'refund_percent' => 50, 'service_starts_at' => now()->addDays(2), 'cancelled_at' => now(), 'reason' => 'Travel']);
    $noRefund = new CustomerBookingCancellation(['booking_type' => 'priest', 'booking_reference' => $priest->booking_number, 'paid_amount' => 0, 'refund_amount' => 0, 'refund_percent' => 0, 'cancelled_at' => now()]);
    $ticket = new SupportTicket(['ticket_id' => 'PN-TKT-TEST', 'subject' => 'Help', 'reference_id' => 'PRB-1']);
    $order = fn (string $paid) => tap(new Order(['order_id' => 'ORD-TEST-1', 'subtotal' => 500, 'shipping_amount' => 0, 'tax_amount' => 0, 'total_amount' => 500,
        'payment_status' => $paid, 'status' => 'pending', 'placed_at' => now()]), function ($o) {
            $o->setRelation('items', collect([new \App\Models\OrderItem(['product_name' => 'Brass Diya', 'quantity' => 2, 'line_total' => 500])]));
            $o->setRelation('addresses', collect([new \App\Models\OrderAddress(['address_type' => 'shipping', 'name' => 'Sita', 'address_line_1' => '1 Main Road', 'city' => 'Vizag', 'state' => 'AP', 'postal_code' => '530001'])]));
        });
    $donation = tap(new Donation(['donation_id' => 'DON-TEST-1', 'reference_id' => 'PND-TEST-1', 'amount' => 11, 'donor_name' => 'Lakshmi Devi',
        'purpose' => 'Birthday', 'pan' => 'ABCDE1234F', 'donor_message' => 'For <b>Amma</b>', 'payment_reference' => '4039937155', 'paid_at' => now()]), function ($d) {
            $d->setRelation('donationType', null)->setRelation('donationCampaign', null)->setRelation('receipt', new DonationReceipt(['receipt_number' => 'RCPT-TEST-1']));
        });
    $alertRecord = new CustomerBookingCancellation(['booking_reference' => 'PRB-1', 'paid_amount' => 100, 'refund_amount' => 100, 'refund_percent' => 100, 'hours_before' => 80]);

    return [
        'Welcome' => new WelcomeMail($user),
        'Password changed (reset)' => new PasswordChangedMail($user, 'reset'),
        'Password changed (account)' => new PasswordChangedMail($user, 'account'),
        'Pooja booking confirmed' => new PoojaBookingConfirmedMail($booking),
        'Pooja booking paid, slot full' => new PoojaBookingConfirmedMail($booking, true),
        'Priest booking confirmed' => new PriestBookingConfirmedMail($priest),
        'Priest booking under review' => new PriestBookingConfirmedMail($review),
        'Store order paid online' => new StoreOrderConfirmedMail($order('paid')),
        'Store order COD' => new StoreOrderConfirmedMail($order('pending')),
        'Priest: new pooja' => new \App\Mail\PriestBookingNoticeMail($priest->pujariProfile, $booking),
        'Priest: new direct booking' => new \App\Mail\PriestBookingNoticeMail($priest->pujariProfile, $priest),
        'Priest: booking cancelled' => new \App\Mail\PriestBookingNoticeMail($priest->pujariProfile, $priest, true),
        'Booking cancelled (refund)' => new BookingCancelledMail($cancellation, 'Priest', $user->name, 'Griha Pravesam'),
        'Booking cancelled (no refund)' => new BookingCancelledMail($noRefund, 'Pooja', $user->name, null),
        'Donation receipt' => new DonationReceiptMail($donation),
        'Contact Us thank-you' => new ContactEnquiryReceivedMail(['name' => 'Asha Rao', 'reason' => 'General Enquiry', 'subject' => 'Hello <b>', 'message' => "Line 1\nLine 2"]),
        'Support ticket thank-you' => new SupportTicketReceivedMail($ticket, $user->name, 'Booking help'),
        'Team alert' => new AdminAlertMail('Alert', 'New thing', 'Something happened.', ['Key' => 'Value'], 'A note'),
        'Verification code (notification)' => new EmailOneTimeCode('482913'),
        'Password reset link (notification)' => new PasswordResetLink('https://poojago.test/reset?token=abc'),
        'Cancellation team alert (notification)' => new BookingCancelledAlert($alertRecord, 'Priest', $user),
    ];
}

it('renders every email on the Pooja Go layout with a plain-text version', function () {
    $user = accountUser(['name' => "Sita O'Brien"]);

    foreach (everyEmail($user) as $name => $email) {
        $html = (string) ($email instanceof \Illuminate\Notifications\Notification ? $email->toMail($user)->render() : $email->render());
        expect($html)->toContain('data:image/png;base64,') // preview: logo inlined, no website URL
            ->toContain('Pooja Go')
            ->not->toContain('<b>') // user text is escaped
            ->and(EmailText::fromHtml($html))->not->toContain('<td')->not->toContain('<table')->not->toBe('');
    }

    expect((new WelcomeMail($user))->render())->toContain('Namaste Sita, your account is ready') // apostrophe not double-escaped
        ->and((string) (new EmailOneTimeCode('482913'))->toMail($user)->render())->toContain('482913');
});

it('sends the logo inside every email (inline CID), never as a website image', function () {
    config(['mail.default' => 'array']);
    Mail::forgetMailers();
    $user = accountUser(['email' => 'cid-' . uniqid() . '@example.test']);
    $transport = Mail::mailer('array')->getSymfonyTransport();

    foreach (everyEmail($user) as $name => $email) {
        $transport->flush();
        $email instanceof \Illuminate\Notifications\Notification
            ? SafeMail::notify($user, $email)
            : SafeMail::send($user->email, $email);

        $message = $transport->messages()->last()?->getOriginalMessage();
        expect($message)->not->toBeNull("{$name}: not sent");

        $html = (string) $message->getHtmlBody();
        preg_match_all('/<img[^>]+src="([^"]+)"/i', $html, $sources);
        $inline = collect($message->getAttachments())->filter(fn ($part) => $part->getDisposition() === 'inline');

        expect($sources[1])->toHaveCount(1, "{$name}: one image")
            ->and($sources[1][0])->toStartWith('cid:', "{$name}: logo is embedded")
            ->and($html)->not->toContain('images/email')
            ->and($inline)->toHaveCount(1, "{$name}: one inline part")
            ->and($inline->first()->getContentType())->toBe('image/png')
            ->and(strlen($inline->first()->getBody()))->toBeLessThan(15 * 1024)
            ->and((string) $message->getTextBody())->not->toContain('cid:')
            ->and($html)->toContain('mailto:info@poojago.com'); // footer support email

        $replyTo = array_map(fn ($address) => $address->getAddress(), $message->getReplyTo());
        str_contains(strtolower($name), 'team alert')
            ? expect($replyTo)->not->toContain('info@poojago.com')
            : expect($replyTo)->toBe(['info@poojago.com']);
    }
});


it('adds a plain-text part to every email it sends', function () {
    config(['mail.default' => 'array']);
    Mail::forgetMailers();

    SafeMail::send('someone@example.test', new ContactEnquiryReceivedMail(['name' => 'Asha', 'reason' => 'General', 'subject' => 'Hi', 'message' => 'Hello there']));

    /** @var ArrayTransport $transport */
    $transport = Mail::mailer('array')->getSymfonyTransport();
    $message = $transport->messages()->last()->getOriginalMessage();
    expect($message->getTextBody())->toContain('Hello there')->not->toContain('<td')
        ->and($message->getHtmlBody())->toContain('<table');
});

it('says how a pooja is performed, without touching the saved mode the refunds read', function () {
    $user = accountUser();
    [$booking] = emailPendingPoojaBooking($user);
    $booking = $booking->fresh();

    // Booked before new bookings saved "online": the saved "offline" stays, customers and the team read "Online".
    $booking->forceFill(['service_mode' => 'offline'])->save();
    expect($booking->service_mode)->toBe('offline')
        ->and($booking->temple_pooja_id)->toBeNull()
        ->and(PoojaBookingConfirmedMail::details($booking)['Mode'])->toBe('Online')
        ->and((new PoojaBookingConfirmedMail($booking))->render())->toContain('Online')->not->toContain('Offline')
        ->and(app(BookingCancellation::class)->isDigital('pooja', $booking))->toBeFalse()
        ->and($booking->fresh()->service_mode)->toBe('offline');

    $label = fn (?string $mode, ?int $templePooja) => (new Booking)->forceFill(['pooja_id' => $templePooja ? null : 1, 'temple_pooja_id' => $templePooja, 'service_mode' => $mode])->serviceModeLabel();
    expect($label(null, null))->toBe('Online')
        ->and($label('home', null))->toBe('At your home') // ready for home visits
        ->and($label('offline', 5))->toBe('At the temple')
        ->and($label('online', 5))->toBe('Online')
        ->and($label('hybrid', 5))->toBe('Temple or online')
        ->and($label('live_stream', 5))->toBe('Live Stream')
        ->and($label(null, 5))->toBeNull();
});
