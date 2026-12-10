@extends('frontend.store.layout')

@php
    $saved = in_array($product['id'], $wishlistIds ?? [], true);
    $images = $product['images'];
    $mainImage = $images[0] ?? null;
    $metaDescription = \Illuminate\Support\Str::limit($product['description'] ?: strip_tags($product['description_html']) ?: $product['name'] . ' from the Pooja Go Store.', 155);
    $structured = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product['name'],
        'sku' => $product['sku'],
        'description' => $metaDescription,
        'image' => collect($images)->map(fn ($i) => asset($i['path']))->all(),
        'category' => $product['category'],
        'offers' => [
            '@type' => 'Offer',
            'url' => $product['url'],
            'priceCurrency' => 'INR',
            'price' => number_format($product['price'], 2, '.', ''),
            'availability' => $product['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ($product['brand']) { $structured['brand'] = ['@type' => 'Brand', 'name' => $product['brand']]; }
    if ($product['reviews'] > 0) { $structured['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $product['rating'], 'reviewCount' => $product['reviews']]; }
    [$daysMin, $daysMax] = $delivery['days'];
@endphp

@section('title', $product['name'] . ' | Pooja Go Store')
@section('meta_description', $metaDescription)

@push('head')
    <link rel="canonical" href="{{ $product['url'] }}">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $product['name'] }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    @if ($mainImage)<meta property="og:image" content="{{ asset($mainImage['path']) }}">@endif
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('store')
<div class="container py-4 py-lg-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-4">
            <li class="breadcrumb-item"><a href="{{ route('store.index') }}" class="st-muted">Store</a></li>
            @if ($product['category_slug'])
                <li class="breadcrumb-item"><a href="{{ route('store.category', $product['category_slug']) }}" class="st-muted">{{ $product['category'] }}</a></li>
            @endif
            <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $product['name'] }}</li>
        </ol>
    </nav>

    <div class="row g-4 g-xl-5">
        {{-- Gallery --}}
        <div class="col-lg-6">
            <div class="st-gallery-main mb-3">
                @if ($product['badge'])
                    <span class="st-badge {{ $product['stock_status'] === 'out_of_stock' ? 'st-badge-soldout' : (str_ends_with($product['badge'], 'off') ? 'st-badge-sale' : '') }}">{{ $product['badge'] }}</span>
                @endif
                @if ($mainImage)
                    <img src="{{ asset($mainImage['path']) }}" alt="{{ $mainImage['alt'] }}" data-gallery-main width="800" height="800" fetchpriority="high">
                @else
                    <span class="st-placeholder"><i class="bi bi-flower2"></i></span>
                @endif
            </div>
            @if (count($images) > 1)
                <div class="st-thumbs" role="list" aria-label="Product images">
                    @foreach ($images as $index => $image)
                        <button type="button" role="listitem" class="st-thumb {{ $index === 0 ? 'is-active' : '' }}" data-gallery-thumb data-src="{{ asset($image['path']) }}" data-alt="{{ $image['alt'] }}" aria-label="Show image {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}">
                            <img src="{{ asset($image['path']) }}" alt="" loading="lazy" width="72" height="72">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Buy box --}}
        <div class="col-lg-6">
            <a href="{{ $product['category_slug'] ? route('store.category', $product['category_slug']) : route('store.index') }}" class="st-eyebrow">{{ $product['category'] }}</a>
            <h1 class="st-title display-6 mt-2 mb-2">{{ $product['name'] }}</h1>

            <div class="d-flex flex-wrap align-items-center gap-3 small st-muted mb-3">
                @if ($product['reviews'] > 0)
                    <a href="#reviews" class="st-rating text-decoration-none"><i class="bi bi-star-fill" aria-hidden="true"></i> {{ number_format($product['rating'], 1) }} · {{ $product['reviews'] }} {{ \Illuminate\Support\Str::plural('review', $product['reviews']) }}</a>
                @endif
                @if ($product['sku'])<span>SKU {{ $product['sku'] }}</span>@endif
                @if ($product['brand'])<span>{{ $product['brand'] }}</span>@endif
            </div>

            @if ($product['description'])
                <p class="st-muted lead fs-6 mb-4">{{ $product['description'] }}</p>
            @endif

            <div class="st-card p-4 mb-4">
                <div class="d-flex align-items-baseline flex-wrap gap-2">
                    <span class="st-price fs-2">{{ $product['currency_symbol'] }}{{ number_format($product['price'], 2) }}</span>
                    @if ($product['compare_at'])
                        <span class="st-price-was fs-6">MRP {{ $product['currency_symbol'] }}{{ number_format($product['compare_at'], 2) }}</span>
                        <span class="st-price-save">Save {{ $product['currency_symbol'] }}{{ number_format($product['compare_at'] - $product['price'], 2) }} ({{ $product['discount_percent'] }}%)</span>
                    @endif
                </div>
                <p class="small st-muted mt-1 mb-3">
                    @if ($product['tax_inclusive'] || $product['tax_rate'] <= 0)
                        Inclusive of all taxes.
                    @else
                        Plus {{ rtrim(rtrim(number_format($product['tax_rate'], 2), '0'), '.') }}% {{ $product['tax_names'] ?: 'tax' }}, shown at checkout.
                    @endif
                    @if ($delivery['free_threshold'] > 0)
                        Free delivery on orders over ₹{{ number_format($delivery['free_threshold']) }}.
                    @endif
                </p>

                <div class="st-stock mb-3 {{ ['in_stock' => 'st-stock-in', 'low_stock' => 'st-stock-low', 'out_of_stock' => 'st-stock-out'][$product['stock_status']] }}">
                    <i class="bi bi-dot" aria-hidden="true"></i>{{ $product['stock_text'] }}
                </div>

                @if ($product['in_stock'] && $product['price_available'])
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                        <div class="st-qty">
                            <button type="button" data-qty-step="-1" aria-label="Decrease quantity"><i class="bi bi-dash" aria-hidden="true"></i></button>
                            <label for="productQty" class="visually-hidden">Quantity</label>
                            <input type="number" id="productQty" value="1" min="1" max="{{ $product['max_quantity'] }}" inputmode="numeric">
                            <button type="button" data-qty-step="1" aria-label="Increase quantity"><i class="bi bi-plus" aria-hidden="true"></i></button>
                        </div>
                        <button type="button" class="btn st-btn st-btn-primary flex-grow-1" data-add-to-cart data-product-id="{{ $product['id'] }}" data-qty-input="#productQty">
                            <i class="bi bi-bag-plus me-1" aria-hidden="true"></i> Add to cart
                        </button>
                        <button type="button" class="st-icon-btn st-icon-btn-lg {{ $saved ? 'is-active' : '' }}" data-wishlist data-product-id="{{ $product['id'] }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}">
                            <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                        </button>
                    </div>
                    <button type="button" class="btn st-btn st-btn-outline w-100" data-add-to-cart data-buy-now data-product-id="{{ $product['id'] }}" data-qty-input="#productQty">
                        Buy now
                    </button>
                @else
                    <p class="mb-3">This product is currently unavailable. Save it to your wishlist and check back soon.</p>
                    <button type="button" class="btn st-btn st-btn-outline {{ $saved ? 'is-active' : '' }}" data-wishlist data-product-id="{{ $product['id'] }}" aria-pressed="{{ $saved ? 'true' : 'false' }}">
                        <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }} me-1" aria-hidden="true"></i> {{ $saved ? 'Saved' : 'Save to wishlist' }}
                    </button>
                @endif
            </div>

            {{-- Delivery check --}}
            @unless ($product['is_digital'])
                <div class="st-card p-4 mb-4">
                    <h2 class="h6 fw-semibold mb-2"><i class="bi bi-geo-alt me-1 st-text-gold" aria-hidden="true"></i> Check delivery</h2>
                    <form class="d-flex gap-2" data-pincode-form novalidate>
                        <label for="pincodeCheck" class="visually-hidden">Pincode</label>
                        <input type="text" id="pincodeCheck" class="form-control" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" placeholder="Enter 6-digit pincode" autocomplete="postal-code">
                        <button class="btn st-btn st-btn-outline text-nowrap" type="submit">Check</button>
                    </form>
                    <div data-pincode-result class="small mt-2 st-muted" aria-live="polite">
                        @if ($daysMax > 0) Usually delivered in {{ $daysMin }}–{{ $daysMax }} business days. @endif
                    </div>
                </div>
            @endunless

            <div class="row g-3">
                <div class="col-6"><div class="st-feature"><i class="bi bi-patch-check" aria-hidden="true"></i><div><strong>Authentic</strong>Quality checked before dispatch</div></div></div>
                <div class="col-6"><div class="st-feature"><i class="bi bi-shield-lock" aria-hidden="true"></i><div><strong>Secure payment</strong>{{ $delivery['cod'] ? 'Online or cash on delivery' : 'UPI, cards, net banking' }}</div></div></div>
            </div>
        </div>
    </div>

    {{-- Details --}}
    <div class="row mt-5 g-4">
        <div class="col-lg-7">
            <div class="accordion st-accordion" id="productInfo">
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#infoDescription" aria-expanded="true" aria-controls="infoDescription">Description</button></h2>
                    <div id="infoDescription" class="accordion-collapse collapse show">
                        <div class="accordion-body st-prose">{!! $product['description_html'] ?: '<p>' . e($product['description'] ?: 'Details for this product will be added soon.') . '</p>' !!}</div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#infoSpecs" aria-expanded="false" aria-controls="infoSpecs">Product details</button></h2>
                    <div id="infoSpecs" class="accordion-collapse collapse">
                        <div class="accordion-body">
                            <dl class="row small mb-0">
                                <dt class="col-5 st-muted fw-normal">Category</dt><dd class="col-7">{{ $product['category'] }}</dd>
                                @if ($product['sku'])<dt class="col-5 st-muted fw-normal">SKU</dt><dd class="col-7">{{ $product['sku'] }}</dd>@endif
                                @if ($product['brand'])<dt class="col-5 st-muted fw-normal">Brand</dt><dd class="col-7">{{ $product['brand'] }}</dd>@endif
                                @if ($product['unit'])<dt class="col-5 st-muted fw-normal">Unit</dt><dd class="col-7">{{ $product['unit'] }}</dd>@endif
                                @if ($product['weight'])<dt class="col-5 st-muted fw-normal">Weight</dt><dd class="col-7">{{ trim($product['weight']) }}</dd>@endif
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#infoDelivery" aria-expanded="false" aria-controls="infoDelivery">Delivery & returns</button></h2>
                    <div id="infoDelivery" class="accordion-collapse collapse">
                        <div class="accordion-body small st-muted">
                            <p>Orders are packed with care and usually delivered in {{ $daysMin }}–{{ $daysMax }} business days after dispatch.
                                @if ($delivery['free_threshold'] > 0) Delivery is free on orders over ₹{{ number_format($delivery['free_threshold']) }}@if ($delivery['flat_fee'] > 0); otherwise ₹{{ number_format($delivery['flat_fee'], 2) }}@endif.
                                @elseif ($delivery['flat_fee'] > 0) A delivery charge of ₹{{ number_format($delivery['flat_fee'], 2) }} applies.
                                @else Delivery is free. @endif
                            </p>
                            <p class="mb-0">See our <a href="{{ route('shipping') }}" class="st-text-maroon">shipping policy</a> for details.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Reviews --}}
        <div class="col-lg-5" id="reviews">
            <div class="st-card p-4">
                <h2 class="st-title h4 mb-3">Customer reviews</h2>
                @forelse ($reviews as $review)
                    <div class="{{ $loop->last ? '' : 'border-bottom pb-3 mb-3' }}">
                        <div class="d-flex justify-content-between small">
                            <strong>{{ $review['name'] }}</strong><span class="st-muted">{{ $review['date'] }}</span>
                        </div>
                        <div class="text-warning small my-1" aria-label="{{ $review['rating'] }} out of 5">
                            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $review['rating'] ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor
                        </div>
                        <p class="small mb-0 st-muted">{{ $review['comment'] }}</p>
                    </div>
                @empty
                    <p class="st-muted small mb-0">No reviews yet. Customers can review this product from their orders after delivery.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Related --}}
    @if ($related->isNotEmpty())
        <section class="mt-5 pt-3">
            <div class="d-flex align-items-end justify-content-between mb-3">
                <div>
                    <p class="st-eyebrow mb-1">You may also like</p>
                    <h2 class="st-title h3 mb-0">Complete your pooja</h2>
                </div>
                <a href="{{ $product['category_slug'] ? route('store.category', $product['category_slug']) : route('store.index') }}" class="small st-text-maroon d-none d-sm-inline">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="row g-3 g-lg-4">
                @foreach ($related as $item)
                    <div class="col-6 col-lg-3">@include('frontend.store.partials.product-card', ['product' => $item])</div>
                @endforeach
            </div>
        </section>
    @endif
</div>

{{-- Mobile sticky buy bar --}}
@if ($product['in_stock'] && $product['price_available'])
    <div class="st-sticky-buy d-lg-none">
        <div class="d-flex align-items-center gap-3">
            <div class="flex-shrink-0">
                <div class="st-price">{{ $product['currency_symbol'] }}{{ number_format($product['price'], 2) }}</div>
                @if ($product['compare_at'])<div class="st-price-save">{{ $product['discount_percent'] }}% off</div>@endif
            </div>
            <button type="button" class="btn st-btn st-btn-primary flex-grow-1" data-add-to-cart data-product-id="{{ $product['id'] }}" data-qty-input="#productQty">
                <i class="bi bi-bag-plus me-1" aria-hidden="true"></i> Add to cart
            </button>
        </div>
    </div>
    <div class="d-lg-none st-sticky-spacer" aria-hidden="true"></div>
@endif
@endsection
