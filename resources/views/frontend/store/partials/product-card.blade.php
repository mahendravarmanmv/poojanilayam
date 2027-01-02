@php
    /** @var array $product from StoreCatalog::card() */
    $saved = in_array($product['id'], $wishlistIds ?? [], true);
    $badgeClass = match (true) {
        $product['stock_status'] === 'out_of_stock' => 'st-badge-soldout',
        str_ends_with((string) $product['badge'], 'off') => 'st-badge-sale',
        $product['badge'] === 'New' => 'st-badge-new',
        default => '',
    };
@endphp
<article class="st-product-card position-relative d-flex h-100 bg-white overflow-hidden" @isset($wishlistCard) data-wishlist-card @endisset>
    <a href="{{ $product['url'] }}" class="st-product-media position-relative d-block overflow-hidden" tabindex="-1" aria-hidden="true">
        @if ($product['image'])
            <img src="{{ asset($product['image']) }}" alt="" class="w-100 h-100 object-fit-cover" loading="lazy" width="400" height="400" {{ \App\Support\SmallPhoto::attributes($product['image'], '(max-width: 767.98px) 44vw, 360px') }}>
        @else
            <span class="st-placeholder"><i class="bi bi-flower2"></i></span>
        @endif
    </a>

    @if ($product['badge'])
        <span class="st-badge d-inline-flex align-items-center {{ $badgeClass }}">@if ($product['badge'] === 'Best Seller')<i class="bi bi-star-fill" aria-hidden="true"></i>@endif{{ $product['badge'] }}</span>
    @endif

    <button type="button"
            class="st-icon-btn st-wish position-absolute z-2 border-0 {{ $saved ? 'is-active' : '' }}"
            data-wishlist
            data-product-id="{{ $product['id'] }}"
            aria-pressed="{{ $saved ? 'true' : 'false' }}"
            aria-label="{{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}">
        <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
    </button>

    <div class="st-product-body d-flex flex-column">
        <div class="st-product-category">{{ $product['category'] }}</div>
        <h3 class="st-product-name overflow-hidden"><a href="{{ $product['url'] }}" class="text-reset">{{ $product['name'] }}</a></h3>

        <div class="st-rating lh-1 d-flex flex-wrap align-items-center column-gap-2">
            @if ($product['reviews'] > 0)
                <span role="img" aria-label="Rated {{ number_format($product['rating'], 1) }} out of 5 from {{ $product['reviews'] }} {{ Str::plural('review', $product['reviews']) }}"><i class="bi bi-star-fill" aria-hidden="true"></i> {{ number_format($product['rating'], 1) }} ({{ $product['reviews'] }})</span>
            @else
                <span>No reviews yet</span>
            @endif
            {{-- Opens the review form on the product page; z-2 keeps it above the link that covers the card --}}
            <a href="{{ route('store.product.reviews.write', $product['slug']) }}" class="pg-card-title position-relative z-2 fw-semibold text-decoration-underline py-2" rel="nofollow">Rate &amp; review<span class="visually-hidden"> {{ $product['name'] }}</span></a>
        </div>

        <div class="d-flex align-items-baseline flex-wrap mt-1">
            <span class="st-price">{{ $product['currency_symbol'] }}{{ number_format($product['price'], 2) }}</span>
            @if ($product['compare_at'])
                <span class="st-price-was"><span class="visually-hidden">Was </span>{{ $product['currency_symbol'] }}{{ number_format($product['compare_at'], 2) }}</span>
                @if (($product['discount_percent'] ?? 0) >= 5 && ! str_ends_with((string) $product['badge'], 'off'))
                    <span class="st-price-off rounded-pill fw-bold">{{ $product['discount_percent'] }}% off</span>
                @endif
            @endif
        </div>

        <div class="st-stock mt-1 {{ ['in_stock' => 'st-stock-in', 'low_stock' => 'st-stock-low', 'out_of_stock' => 'st-stock-out'][$product['stock_status']] }}">
            {{ $product['stock_text'] }}
        </div>

        <div class="st-product-actions position-relative z-2 mt-auto">
            @if ($product['in_stock'])
                <div class="row row-cols-1 row-cols-xl-2 g-2">
                    <div class="col">
                        <button type="button" class="btn st-btn st-btn-outline w-100 px-1 text-nowrap" data-add-to-cart data-product-id="{{ $product['id'] }}" data-slug="{{ $product['slug'] }}">
                            Add to cart<span class="visually-hidden">: {{ $product['name'] }}</span>
                        </button>
                    </div>
                    <div class="col">
                        <button type="button" class="btn st-btn btn-pn w-100 px-1 text-nowrap" data-buy-now="{{ route('store.buy-now', $product['slug']) }}">
                            Buy Now<span class="visually-hidden">: {{ $product['name'] }}</span>
                        </button>
                    </div>
                </div>
            @else
                <a href="{{ $product['url'] }}" class="btn st-btn st-btn-outline w-100">View details</a>
            @endif
        </div>
    </div>
</article>
