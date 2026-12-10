<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Store services cache settings and taxes for one request.
        $this->app->scoped(\App\Services\Store\StoreSettings::class);
        $this->app->scoped(\App\Services\Store\StorePricing::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Store pages need to know which products the customer has saved.
        \Illuminate\Support\Facades\View::composer('frontend.store.*', function ($view) {
            $cache = request()->attributes;
            if (! $cache->has('store.wishlist_ids')) {
                $cache->set('store.wishlist_ids', auth()->check()
                ? \App\Models\WishlistItem::query()
                    ->whereHas('wishlist', fn ($q) => $q->where('user_id', auth()->id()))
                    ->pluck('product_id')->map(fn ($id) => (int) $id)->all()
                : []);
            }
            $view->with('wishlistIds', $cache->get('store.wishlist_ids'));
        });
    }
}
