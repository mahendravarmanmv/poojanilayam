<?php

use App\Models\Cart;
use App\Models\User;
use App\Notifications\EmailOneTimeCode;
use App\Support\SearchWords;
use App\Support\SmallPhoto;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Support\StoreFixtures;

uses(DatabaseTransactions::class, StoreFixtures::class);

/** A tiny photo in public/images/home, removed again by the test. */
function phoneTestPhoto(int $width, int $height): string
{
    $name = 'zz-phone-test-' . uniqid() . '.webp';
    $image = imagecreatetruecolor($width, $height);
    imagewebp($image, public_path('images/home/' . $name));

    return $name;
}

it('always sends the sign-up code by email, also when a mobile number is given', function () {
    Notification::fake();
    $email = 'phone-' . uniqid() . '@example.test';
    $mobile = '9' . random_int(100000000, 999999999);

    $this->post(route('auth.register.store'), ['name' => 'Phone Devotee', 'email' => $email, 'mobile' => $mobile, 'password' => 'Secret#12345', 'password_confirmation' => 'Secret#12345'])
        ->assertRedirect(route('auth.otp-verification'));

    $user = User::where('email', $email)->firstOrFail();
    Notification::assertSentToTimes($user, EmailOneTimeCode::class, 1);
    $this->get(route('auth.otp-verification'))->assertSee($email)->assertDontSee($mobile);

    // Logging in with the mobile number before entering the code: a new code, again by email.
    $this->post(route('auth.login.store'), ['identifier' => $mobile, 'password' => 'Secret#12345'])->assertRedirect(route('auth.otp-verification'));
    Notification::assertSentToTimes($user, EmailOneTimeCode::class, 2);
    $this->assertGuest();

    // Once the email is verified, the mobile number works for login too.
    $user->forceFill(['email_verified_at' => now()])->save();
    $this->post(route('auth.login.store'), ['identifier' => $mobile, 'password' => 'Secret#12345'])->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticatedAs($user);
});

it('needs an email to register', function () {
    $this->post(route('auth.register.store'), ['name' => 'No Email', 'mobile' => '9' . random_int(100000000, 999999999), 'password' => 'Secret#12345', 'password_confirmation' => 'Secret#12345'])
        ->assertSessionHasErrors('email');
});

it('never logs in an account whose email and mobile are both unverified', function () {
    $user = User::create(['name' => 'Old Mobile', 'mobile' => '9' . random_int(100000000, 999999999), 'password' => 'Secret#12345', 'status' => 'active']);
    $this->from(route('auth.login'))->post(route('auth.login.store'), ['identifier' => $user->mobile, 'password' => 'Secret#12345'])->assertSessionHasErrors('identifier');
    $this->assertGuest();
});

it('keeps the product when Add to cart is tapped before login', function () {
    $product = $this->storeProduct(100, 10);
    $user = $this->customer();
    $add = route('store.cart.add-after-login', $product->slug) . '?quantity=2';

    $this->get(route('store.product', $product->slug))->assertOk()->assertSee('data-slug="' . $product->slug . '"', false);
    $this->get($add)->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe($add);

    $this->actingAs($user)->get($add)->assertRedirect(route('store.product', $product->slug))->assertSessionHas('success');
    expect(Cart::where('user_id', $user->id)->where('status', 'active')->first()->items()->sum('quantity'))->toEqual(2);

    $this->get(route('store.cart.add-after-login', 'no-such-product'))->assertRedirect(route('store.index'))->assertSessionHas('error');
});

it('finds names in other common spellings', function (string $search, string $name, bool $found) {
    expect(SearchWords::match(SearchWords::of($search), $name))->toBe($found);
})->with([
    ['ganapathi', 'Ganapati Pooja', true], ['ganesh', 'Ganapati Pooja', true], ['ganesh puja', 'Ganapati Pooja', true],
    ['sathyanarayana', 'Satyanarayana Swamy Vratham', true], ['laxmi', 'Lakshmi Pooja', true], ['havan', 'Maha Mrityunjaya Homam', true],
    ['gruhapravesam', 'Griha Pravesh Pooja', true], ['wedding', 'Hindu Marriage', true], ['rudrabhishek', 'Rudrabhishekam', true],
    ['ganesh', 'Hindu Marriage', false], ['ganesh homam', 'Ganapati Pooja', false], ['the', 'Ganapati Pooja', false], ['', 'Ganapati Pooja', false],
]);

it('shows results in other spellings and no services that are not offered', function () {
    $product = $this->storeProduct(100, 10);
    $product->update(['name' => 'Ganapati Zzunique Idol']);

    $this->get(route('search', ['q' => 'ganesh zzunique']))->assertOk()->assertSee('Ganapati Zzunique Idol')
        ->assertDontSee('Digital Pooja')->assertDontSee('value="temples"', false)->assertDontSee('value="blogs"', false);
    $this->get(route('search', ['q' => "' OR 1=1 --"]))->assertOk();
    $this->get(route('search'))->assertOk();
});

it('makes a small copy of a photo once, without cookies', function () {
    $name = phoneTestPhoto(1200, 900);
    $copy = public_path("photos/640/home/{$name}.webp");
    try {
        $response = $this->get(route('photo.small', ['folder' => 'home', 'file' => $name . '.webp']))->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->getCookies())->toBe([])
            ->and(getimagesize($copy)[0])->toBe(640)->and(getimagesize($copy)[1])->toBe(480);
    } finally {
        @unlink($copy);
        @unlink(public_path('images/home/' . $name));
    }
});

it('refuses photos that are not ours and never fetches unknown ones', function () {
    Http::fake();
    $this->get('/photos/640/admin/pooja_unknown.webp.webp')->assertNotFound();
    $this->get('/photos/640/products/..%2F..%2F.env.webp')->assertNotFound();
    $this->get('/photos/640/icons/diya-icon.webp.webp')->assertNotFound();
    Http::assertNothingSent();

    expect(SmallPhoto::srcset('https://evil.example/images/poojas/a.webp'))->toBeNull()
        ->and(SmallPhoto::srcset(null))->toBeNull()
        ->and(SmallPhoto::srcset('images/products/../a.webp'))->toBeNull()
        ->and(SmallPhoto::srcset('https://admin.poojago.com/images/poojas/a.webp'))->toContain('/photos/640/admin/a.webp.webp 640w');
});

it('keeps a pay button in reach on the donation page', function () {
    App\Models\DonationType::query()->create(['type_code' => 'ZP' . random_int(1000, 9999), 'name' => 'Phone Seva', 'slug' => 'phone-seva-' . uniqid(), 'status' => 'active', 'sort_order' => 1]);
    $this->get(route('donation.donate'))->assertOk()->assertSee('data-pay-bar="#continueDonationButton"', false)->assertSee('id="barAmount"', false);
});
