<?php

use App\Http\Controllers\Web\PriestBookingController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\PoojaController;
use App\Http\Controllers\Web\PoojaPriestController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\DigitalPoojaController;
use App\Http\Controllers\Web\PriestController;
use App\Http\Controllers\Web\PriestRegistrationController;
use App\Http\Controllers\Web\PriestUpdateController;
use App\Http\Controllers\Web\PriestWishlistController;
use App\Http\Controllers\Web\PoojaWishlistController;
use App\Http\Controllers\Web\TempleController;
use App\Http\Controllers\Web\StoreCatalogController;
use App\Http\Controllers\Web\StoreCartController;
use App\Http\Controllers\Web\StoreCheckoutController;
use App\Http\Controllers\Web\Customer\CustomerOrderController;
use App\Http\Controllers\Web\StoreWishlistController;
use App\Http\Controllers\Web\StoreReviewController;
use App\Http\Controllers\Web\StorePaymentController;
use App\Http\Controllers\Web\DonationController;
use App\Http\Controllers\Web\BlogController;
use App\Http\Controllers\Web\CmsController;
use App\Http\Controllers\Web\NewsletterController;
use App\Http\Controllers\Web\SupportController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\SmallPhotoController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Public Website
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Home
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

// Small copies of photos for phones. Only the first visit comes here; after that the saved file is sent directly.
// Without the web group: a picture needs no session or cookie, so it can be cached by anyone.
Route::get('/photos/640/{folder}/{file}', SmallPhotoController::class)
    ->where(['folder' => 'admin|products|priests|poojas|home', 'file' => '[A-Za-z0-9][A-Za-z0-9._-]*\.webp'])
    ->withoutMiddleware('web')->middleware('throttle:240,1,photo-small')->name('photo.small');


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
|
| Static UI routes for now.
| Authentication logic will be implemented later.
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth-web.php';

/*
|--------------------------------------------------------------------------
| Poojas
|--------------------------------------------------------------------------
*/

Route::prefix('poojas')
    ->name('pooja.')
    ->group(function () {

        Route::get('/', [PoojaController::class, 'index'])
            ->name('index');

        Route::get('/categories', [PoojaController::class, 'categories'])
            ->name('categories');

        Route::get('/category/{slug}', [PoojaController::class, 'category'])
            ->name('category');

        // Pooja wishlist (heart on the Poojas page cards)
        Route::middleware('auth')->group(function () {
            Route::post('/wishlist/{pooja}', [PoojaWishlistController::class, 'toggle'])
                ->whereNumber('pooja')->middleware('throttle:60,1,pooja-wishlist')->name('wishlist.toggle');
            Route::get('/wishlist/{pooja}/save', [PoojaWishlistController::class, 'saveAfterLogin'])
                ->whereNumber('pooja')->name('wishlist.save');
        });

        Route::get('/{slug}', [PoojaController::class, 'show'])
            ->name('show');

        // "Check availability" box on the details page (free slots on a date).
        Route::get('/{slug}/availability', [PoojaController::class, 'availability'])
            ->middleware('throttle:30,1,pooja-availability')
            ->name('availability');

        // Poojas offered by priests: open times, then on to the chosen (or a free) priest.
        Route::get('/{slug}/times', [PoojaPriestController::class, 'times'])->middleware('throttle:60,1,pooja-times')->name('times');
        Route::get('/{slug}/priest', [PoojaPriestController::class, 'choose'])->middleware('throttle:30,1,pooja-priest')->name('priest');

        // Old sample pages: the real result of a booking is in My Bookings.
        Route::redirect('/{slug}/booking-success', '/dashboard/bookings')
            ->name('booking.success');

        Route::redirect('/{slug}/booking-failed', '/dashboard/bookings')
            ->name('booking.failed');

        // "Log in to review": after signing in, back to the review form of this pooja.
        Route::get('/{slug}/reviews', [ReviewController::class, 'writePooja'])
            ->middleware('auth')
            ->name('reviews.write');

		Route::post('/{slug}/reviews', [ReviewController::class, 'store'])
		->middleware(['auth', 'throttle:10,1,pooja-review'])
		->name('reviews.store');
    });


/*
|--------------------------------------------------------------------------
| Digital Pooja
|--------------------------------------------------------------------------
*/

Route::prefix('digital-pooja')
    ->name('digital-pooja.')
    ->group(function () {

        Route::get('/', [DigitalPoojaController::class, 'index'])
            ->name('index');

        Route::get('/{slug}', [DigitalPoojaController::class, 'show'])
            ->name('show');

        Route::get('/{slug}/schedule', [DigitalPoojaController::class, 'schedule'])
            ->name('schedule');
    });


/*
|--------------------------------------------------------------------------
| Festivals
|--------------------------------------------------------------------------
*/

Route::prefix('festivals')
    ->name('festival.')
    ->group(function () {

        Route::get('/', [\App\Http\Controllers\FestivalController::class, 'index'])
            ->name('index');

        Route::get('/calendar', [\App\Http\Controllers\FestivalController::class, 'calendar'])
            ->name('calendar');

        Route::get('/{slug}', [\App\Http\Controllers\FestivalController::class, 'show'])
            ->name('show');
    });


/*
|--------------------------------------------------------------------------
| Temples
|--------------------------------------------------------------------------
*/

Route::prefix('temples')
    ->name('temple.')
    ->group(function () {

        Route::get('/', [TempleController::class, 'index'])
            ->name('index');

        Route::get('/{slug}', [TempleController::class, 'show'])
            ->name('show');

        Route::get('/{slug}/gallery', [TempleController::class, 'gallery'])
            ->name('gallery');

        Route::get('/{slug}/events', [TempleController::class, 'events'])
            ->name('events');

        Route::view('/{slug}/events/{event}/register', 'frontend.temples.event-register')
            ->name('event.register');

        Route::get('/{slug}/poojas', [TempleController::class, 'poojas'])
            ->name('poojas');

        Route::get('/{slug}/donations', [TempleController::class, 'donations'])
            ->name('donations');

        Route::get('/{slug}/timings', [TempleController::class, 'timings'])
            ->name('timings');
    });


/*
|--------------------------------------------------------------------------
| Priests / Pandits
|--------------------------------------------------------------------------
*/

// Priests register themselves here; this short link is also shared with them directly.
Route::get('/join-as-priest', [PriestRegistrationController::class, 'create'])->name('priest.join');
Route::post('/join-as-priest', [PriestRegistrationController::class, 'store'])
    ->middleware('throttle:6,1,priest-join')
    ->name('priest.join.store');

// Private link from the team: a registered priest adds or corrects their details.
Route::prefix('priest-update/{token}')->where(['token' => '[A-Za-z0-9]{40}'])->group(function () {
    Route::get('/', [PriestUpdateController::class, 'show'])->middleware('throttle:60,1,priest-update')->name('priest.update');
    Route::post('/confirm', [PriestUpdateController::class, 'confirm'])->middleware('throttle:10,1,priest-update-confirm')->name('priest.update.confirm');
    Route::post('/', [PriestUpdateController::class, 'store'])->middleware('throttle:10,1,priest-update-store')->name('priest.update.store');
});

Route::prefix('priests')
    ->name('priest.')
    ->group(function () {

        Route::get('/', [PriestController::class, 'index'])
            ->name('index');

        // Priest wishlist (heart on the Priests page cards)
        Route::middleware('auth')->group(function () {
            Route::post('/wishlist/{priest}', [PriestWishlistController::class, 'toggle'])
                ->whereNumber('priest')->middleware('throttle:60,1,priest-wishlist')->name('wishlist.toggle');
            Route::get('/wishlist/{priest}/save', [PriestWishlistController::class, 'saveAfterLogin'])
                ->whereNumber('priest')->name('wishlist.save');
        });

        Route::get('/{slug}', [PriestController::class, 'show'])
            ->name('show');

        Route::get('/{slug}/book', [PriestController::class, 'book'])
            ->name('book');

        Route::get('/{slug}/booking-success', [PriestBookingController::class, 'success'])->middleware('cache.headers:no_store;private')->name('booking.success');

        Route::get('/{slug}/poojas', [PriestController::class, 'poojas'])
            ->name('poojas');
			
		// "Log in to review": after signing in, back to the review form of this priest.
		Route::get('/{slug}/reviews', [ReviewController::class, 'writePriest'])
		->middleware('auth')
		->name('reviews.write');

		Route::post('/{slug}/reviews', [ReviewController::class, 'storePriest'])
		->middleware(['auth', 'throttle:10,1,priest-review'])
		->name('reviews.store');
		
		Route::post('/{slug}/book', [PriestBookingController::class, 'store'])
		->middleware('throttle:10,1,priest-book')
		->name('booking.store');
		
		Route::get('/booking/payment-return', [PriestBookingController::class, 'paymentReturn'])
		->name('booking.payment.return');
    });


/*
|--------------------------------------------------------------------------
| Astrology
|--------------------------------------------------------------------------
*/

Route::prefix('astrology')
    ->name('astrology.')
    ->group(function () {

        Route::get('/', [\App\Http\Controllers\Web\AstrologyController::class, 'index'])
            ->name('index');

        Route::get('/horoscope', [\App\Http\Controllers\Web\AstrologyController::class, 'horoscope'])
            ->name('horoscope');

        // TEMP-HIDDEN: astrology-unfinished
        // Route::view('/kundli', 'frontend.astrology.kundli')
        //     ->name('kundli');

        // TEMP-HIDDEN: astrology-unfinished
        // Route::view('/match-making', 'frontend.astrology.match-making')
        //     ->name('match-making');

        // TEMP-HIDDEN: astrology-unfinished
        // Route::view('/numerology', 'frontend.astrology.numerology')
        //     ->name('numerology');

        // TEMP-HIDDEN: astrology-unfinished
        // Route::view('/palm-reading', 'frontend.astrology.palm-reading')
        //     ->name('palm-reading');

        // TEMP-HIDDEN: astrology-unfinished
        // Route::view('/vastu-consultation', 'frontend.astrology.vastu-consultation')
        //     ->name('vastu');

        // TEMP-HIDDEN: astrology-unfinished
        // Route::view('/booking', 'frontend.astrology.booking')
        //     ->name('booking');
    });


/*
|--------------------------------------------------------------------------
| Store / Ecommerce
|--------------------------------------------------------------------------
*/

Route::prefix('store')
    ->name('store.')
    ->group(function () {

        Route::get('/', [StoreCatalogController::class, 'index'])->name('index');
        Route::get('/products', [StoreCatalogController::class, 'index'])->name('products');
        Route::get('/products/{slug}', [StoreCatalogController::class, 'show'])->name('product');
        Route::get('/category/{slug}', [StoreCatalogController::class, 'category'])->name('category');
        Route::post('/serviceability', [StoreCatalogController::class, 'serviceability'])
            ->middleware('throttle:30,1,store-serviceability')
            ->name('serviceability');

        Route::middleware('auth')->group(function () {
            Route::get('/wishlist', [StoreWishlistController::class, 'index'])->name('wishlist');
            Route::post('/wishlist/items', [StoreWishlistController::class, 'add'])->name('wishlist.add');
            // "Log in to review": after signing in, back to the review form of this product.
            Route::get('/products/{slug}/reviews', [StoreReviewController::class, 'write'])->name('product.reviews.write');
            Route::post('/products/{slug}/reviews', [StoreReviewController::class, 'store'])->middleware('throttle:10,1,store-review')->name('product.reviews.store');
            Route::delete('/wishlist/items', [StoreWishlistController::class, 'remove'])->name('wishlist.remove');

            Route::get('/cart', [StoreCartController::class, 'index'])->name('cart');
            Route::post('/cart/items', [StoreCartController::class, 'add'])->middleware('throttle:60,1,store-cart-add')->name('cart.add');
            Route::get('/cart/add/{slug}', [StoreCartController::class, 'addAfterLogin'])->middleware('throttle:60,1,store-cart-add-login')->name('cart.add-after-login');
            Route::patch('/cart/items', [StoreCartController::class, 'update'])->middleware('throttle:60,1,store-cart-update')->name('cart.update');
            Route::delete('/cart/items', [StoreCartController::class, 'remove'])->name('cart.remove');
            Route::delete('/cart', [StoreCartController::class, 'clear'])->name('cart.clear');

            Route::get('/buy-now/{slug}', [StoreCheckoutController::class, 'buyNow'])->middleware('throttle:60,1,store-buy-now')->name('buy-now');
            Route::get('/checkout', [StoreCheckoutController::class, 'index'])->name('checkout');
            Route::post('/checkout/address', [StoreCheckoutController::class, 'storeCheckoutAddress'])->middleware('throttle:20,1,store-address')->name('checkout.address.store');
            Route::post('/checkout', [StoreCheckoutController::class, 'store'])->middleware('throttle:10,1,store-checkout')->name('checkout.store');

            Route::get('/orders/{order}/pay', [StorePaymentController::class, 'pay'])->name('payment.pay');
            Route::get('/orders/{order}/payment-return', [StorePaymentController::class, 'paymentReturn'])->name('payment.return');
            Route::post('/orders/{order}/payment-verify', [StorePaymentController::class, 'verifyRazorpay'])->middleware('throttle:20,1,store-pay-verify')->name('payment.verify');
            Route::get('/orders/{order}/payment-failed', [StorePaymentController::class, 'failed'])->name('payment.failed');
            Route::get('/orders/{order}/confirmation', [StorePaymentController::class, 'confirmation'])->name('order.confirmation');
            Route::post('/orders/{order}/reorder', [StorePaymentController::class, 'reorder'])->middleware('throttle:20,1,store-reorder')->name('order.reorder');

            // Older two-step checkout URLs.
            Route::get('/payment', [StoreCheckoutController::class, 'legacyPayment'])->name('payment');
            Route::post('/payment/place-order', [StoreCheckoutController::class, 'store'])->middleware('throttle:10,1,store-checkout')->name('payment.place-order');
            Route::get('/order-success', [StoreCheckoutController::class, 'success'])->name('order.success');
            Route::get('/order-failed', [StoreCheckoutController::class, 'success'])->name('order.failed');
        });

        // Public order tracking entry point.
        Route::get('/track-order', [CustomerOrderController::class, 'trackLookup'])
            ->middleware('throttle:20,1,store-track')
            ->name('track-order');
    });


/*
|--------------------------------------------------------------------------
| Order Utilities
|--------------------------------------------------------------------------
*/

Route::prefix('orders')
    ->name('orders.')
    ->middleware('auth')
    ->controller(CustomerOrderController::class)
    ->group(function () {
        Route::get('/{order}/track', 'track')->name('track');
        Route::get('/{order}/invoice', 'invoice')->name('invoice');
        Route::get('/{order}', 'show')->name('show');
    });



/*
|--------------------------------------------------------------------------
| Donations
|--------------------------------------------------------------------------
*/

Route::prefix('donations')
    ->name('donation.')
    ->controller(DonationController::class)
    ->group(function () {

        // Donation landing page
        Route::get('/', 'index')
            ->name('index');

        // Donor details form
        Route::get('/donate', 'donate')
            ->name('donate');

        // Submit donation request
        Route::post('/donate', 'store')
            ->middleware('throttle:10,1,donate')
            ->name('submit');

        // Donation confirmation page
        Route::get('/success', 'success')
            ->name('success');

        // Payment return (verified server-side with PayU)
        Route::get('/payment/return', 'paymentReturn')
            ->name('payment.return');

        // Individual donation campaign
        Route::get('/{slug}', 'show')
            ->where('slug', '[A-Za-z0-9-]+')
            ->name('show');
    });



/*
|--------------------------------------------------------------------------
| Blog
|--------------------------------------------------------------------------
*/

Route::prefix('blog')
    ->name('blog.')
    ->group(function () {

        Route::get('/', [BlogController::class, 'index'])
            ->name('index');

        Route::get('/{slug}', [BlogController::class, 'show'])
            ->name('show');
    });


/*
|--------------------------------------------------------------------------
| Support
|--------------------------------------------------------------------------
*/

Route::prefix('support')
    ->name('support.')
    ->group(function () {

        Route::get('/', [SupportController::class, 'index'])
            ->name('index');

        Route::get('/help-center', [SupportController::class, 'helpCenter'])
            ->name('help-center');

        Route::get('/contact', [SupportController::class, 'contact'])
            ->name('contact');

        Route::post('/contact', [SupportController::class, 'submitContact'])
            ->middleware('throttle:5,1,contact-form')
            ->name('contact.submit');

        Route::middleware('auth')->group(function () {
            Route::get('/raise-ticket', [SupportController::class, 'raiseTicket'])
                ->name('raise-ticket');

            Route::post('/raise-ticket', [SupportController::class, 'storeTicket'])
                ->middleware('throttle:5,1,ticket-new')
                ->name('raise-ticket.store');

            Route::get('/tickets', [SupportController::class, 'tickets'])
                ->name('tickets');

            Route::get('/ticket/{ticket}', [SupportController::class, 'showTicket'])
                ->name('ticket');

            Route::post('/ticket/{ticket}/reply', [SupportController::class, 'replyToTicket'])
                ->middleware('throttle:10,1,ticket-reply')
                ->name('ticket.reply');

            Route::post('/ticket/{ticket}/close', [SupportController::class, 'closeTicket'])
                ->name('ticket.close');

            Route::get('/feedback', [SupportController::class, 'feedback'])
                ->name('feedback');

            Route::post('/feedback', [SupportController::class, 'submitFeedback'])
                ->middleware('throttle:5,1,feedback')
                ->name('feedback.submit');
        });
    });


/*
|--------------------------------------------------------------------------
| Global Search
|--------------------------------------------------------------------------
*/

Route::get('/search', [SearchController::class, 'index'])
    ->name('search');

Route::post('/newsletter/subscribe', [NewsletterController::class, 'store'])
    ->middleware('throttle:5,1,newsletter')
    ->name('newsletter.subscribe');


/*
|--------------------------------------------------------------------------
| CMS / Informational Pages
|--------------------------------------------------------------------------
*/

Route::get('/pages/about-us', [CmsController::class, 'about'])
    ->name('about');

Route::get('/pages/faq', [CmsController::class, 'faq'])
    ->name('faq');

Route::get('/pages/privacy-policy', [CmsController::class, 'privacyPolicy'])
    ->name('privacy');

Route::get('/pages/terms-conditions', [CmsController::class, 'termsConditions'])
    ->name('terms');

Route::get('/pages/refund-policy', [CmsController::class, 'refundPolicy'])
    ->name('refund');

Route::get('/pages/shipping-policy', [CmsController::class, 'shippingPolicy'])
    ->name('shipping');

Route::get('/pages/disclaimer', [CmsController::class, 'disclaimer'])
    ->name('disclaimer');

Route::get('/pages/careers', [CmsController::class, 'careers'])
    ->name('careers');

Route::get('/pages/testimonials', [CmsController::class, 'testimonials'])
    ->name('testimonials');

Route::view('/pages/resources', 'frontend.cms.resources')
    ->name('resources');


/*
|--------------------------------------------------------------------------
| Utility Pages
|--------------------------------------------------------------------------
*/

Route::prefix('system')
    ->name('system.')
    ->group(function () {

        Route::view('/coming-soon', 'frontend.cms.coming-soon')
            ->name('coming-soon');

        Route::view('/maintenance', 'frontend.cms.maintenance')
            ->name('maintenance');
    });

/*
|--------------------------------------------------------------------------
| Error / Utility Pages
|--------------------------------------------------------------------------
| These routes expose the designed frontend error pages for direct QA and
| controlled links. Laravel's global exception rendering is intentionally
| left unchanged in this phase.
|--------------------------------------------------------------------------
*/

Route::view('/403', 'frontend.cms.403')
    ->name('system.403');

Route::view('/404', 'frontend.cms.404')
    ->name('system.404');

Route::view('/500', 'frontend.cms.500')
    ->name('system.500');


/*
|--------------------------------------------------------------------------
| HTML Sitemap
|--------------------------------------------------------------------------
*/

Route::view('/sitemap', 'frontend.sitemap')
    ->name('sitemap');

// For search engines (named in public/robots.txt). Without session, so it sets no cookie.
Route::get('/sitemap.xml', \App\Http\Controllers\Web\SitemapController::class)
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('sitemap.xml');


/*
|--------------------------------------------------------------------------
| Customer Dashboard
|--------------------------------------------------------------------------
*/

require __DIR__ . '/customer-dashboard.php';
require __DIR__ . '/customer-security.php';
require __DIR__ . '/customer-family-members.php';
require __DIR__ . '/customer-profile-completion.php';
require __DIR__ . '/customer-preferences.php';
require __DIR__ . '/customer-notifications.php';
require __DIR__ . '/booking.php';
require __DIR__ . '/customer-bookings.php';


/*
|--------------------------------------------------------------------------
| Priest Personal Pages (poojago.com/karthiksharma)
|--------------------------------------------------------------------------
| A fallback route: it is tried only when no other route matches, wherever
| that route is registered, so a priest's name can never hide a site page.
| New top-level addresses should also be added to PriestPageLink::RESERVED.
|--------------------------------------------------------------------------
*/

Route::get('/{handle}', [PriestController::class, 'page'])
    ->where('handle', '[A-Za-z][A-Za-z0-9-]{2,59}')
    ->name('priest.page')
    ->fallback();
