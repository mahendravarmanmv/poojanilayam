@extends('frontend.store.layout')

@php

    $saved = in_array($product['id'], $wishlistIds ?? [], true);
    $images = $product['images'];
    $mainImage = $images[0] ?? null;
    $sym = $product['currency_symbol'];
    $money = fn ($v) => $sym . number_format((float) $v, 2);
    $canBuy = $product['in_stock'] && $product['price_available'];
    $hasReviews = $product['reviews'] > 0;
    $rating = (float) $product['rating'];
    $saving = $product['compare_at'] ? $product['compare_at'] - $product['price'] : 0;
    [$daysMin, $daysMax] = $delivery['days'];
    $starClass = fn (float $value, int $i) => $value >= $i ? 'bi-star-fill' : ($value >= $i - 0.5 ? 'bi-star-half' : 'bi-star');
    $badgeClass = match (true) {
        $product['stock_status'] === 'out_of_stock' => 'pdp-badge-soldout',
        str_ends_with((string) $product['badge'], 'off') => 'pdp-badge-sale',
        default => '',
    };

    // SEO
    $seoTitle = $product['name'] . ($product['category'] ? ' – ' . $product['category'] : '') . ' | Pooja Go Store';
    $metaDescription = Str::limit(trim(
        rtrim($product['description'] ?: strip_tags($product['description_html']) ?: $product['name'] . ' from the Pooja Go Store', '.') . '.'
        . ($product['price_available'] ? ' Buy online for ' . $money($product['price']) . '.' : '')
        . ' Secure packaging, fast delivery.'
    ), 158, '…');
    $seoImage = $mainImage ? asset($mainImage['path']) : asset('images/favicon-512.png');
    $productLd = array_filter([
        '@type' => 'Product',
        '@id' => $product['url'] . '#product',
        'name' => $product['name'],
        'sku' => $product['sku'],
        'description' => Str::limit(strip_tags($product['description_html']) ?: $metaDescription, 500),
        'image' => collect($images)->map(fn ($i) => asset($i['path']))->all() ?: [$seoImage],
        'category' => $product['category'],
        'brand' => ['@type' => 'Brand', 'name' => $product['brand'] ?: 'Pooja Go'],
        'offers' => $product['price_available'] ? [
            '@type' => 'Offer',
            'url' => $product['url'],
            'priceCurrency' => 'INR',
            'price' => number_format($product['price'], 2, '.', ''),
            'availability' => $product['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ] : null,
        'aggregateRating' => $hasReviews ? ['@type' => 'AggregateRating', 'ratingValue' => number_format($rating, 1), 'reviewCount' => $product['reviews'], 'bestRating' => 5, 'worstRating' => 1] : null,
        'review' => $hasReviews ? $reviews->take(5)->map(fn ($r) => array_filter([
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $r['name']],
            'datePublished' => $r['date_iso'],
            'name' => $r['title'],
            'reviewBody' => $r['comment'],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r['rating'], 'bestRating' => 5, 'worstRating' => 1],
        ]))->values()->all() : null,
    ]);
    $structured = ['@context' => 'https://schema.org', '@graph' => [$productLd]];

    $openReviews = session()->has('review_success') || session()->has('review_error') || $errors->hasAny(['rating', 'title', 'review_text']);
@endphp

@section('title', $seoTitle)
@section('meta_description', $metaDescription)

@push('head')
    <link rel="canonical" href="{{ $product['url'] }}">
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="Pooja Go">
    <meta property="og:title" content="{{ $product['name'] }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $product['url'] }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ $mainImage['alt'] ?? $product['name'] }}">
    @if ($product['price_available'])
        <meta property="product:price:amount" content="{{ number_format($product['price'], 2, '.', '') }}">
        <meta property="product:price:currency" content="INR">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $product['name'] }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('store')
<div class="pdp-page pb-5" data-pdp-page>
    <div class="container pt-3 pt-lg-4">

        <div class="row g-4 g-xl-5">

            {{-- ============ Gallery ============ --}}
            <div class="col-12 col-md-6">
                <div class="pdp-gallery position-relative rounded-4 overflow-hidden">
                    <div class="ratio ratio-4x3">
                        @if ($mainImage)
                            <img src="{{ asset($mainImage['path']) }}" alt="{{ $mainImage['alt'] }}" class="w-100 h-100 object-fit-cover" data-gallery-main width="800" height="600" fetchpriority="high">
                        @else
                            <span class="pdp-placeholder d-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi bi-flower2"></i></span>
                        @endif
                    </div>

                    @if ($product['badge'])
                        <span class="pdp-badge {{ $badgeClass }} position-absolute top-0 start-0 m-3 badge rounded-pill fw-semibold">{{ $product['badge'] }}</span>
                    @endif

                    <button type="button" class="pdp-heart position-absolute top-0 end-0 m-3 rounded-circle d-inline-flex align-items-center justify-content-center {{ $saved ? 'is-active' : '' }}"
                            data-wishlist data-product-id="{{ $product['id'] }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}">
                        <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                    </button>

                    @if ($mainImage)
                        <button type="button" class="pdp-zoom position-absolute bottom-0 end-0 m-3 rounded-circle d-inline-flex align-items-center justify-content-center"
                                data-bs-toggle="modal" data-bs-target="#pdpZoom" aria-label="Enlarge image">
                            <i class="bi bi-zoom-in" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>

                @if (count($images) > 1)
                    <div class="row row-cols-5 g-2 mt-1" role="list" aria-label="Product images">
                        @foreach (array_slice($images, 0, 5) as $index => $image)
                            <div class="col" role="listitem">
                                <button type="button" class="pdp-thumb w-100 p-0 rounded-3 overflow-hidden {{ $index === 0 ? 'is-active' : '' }}" data-gallery-thumb
                                        data-src="{{ asset($image['path']) }}" data-alt="{{ $image['alt'] }}" aria-label="Show image {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}">
                                    <span class="ratio ratio-1x1 d-block"><img src="{{ asset($image['path']) }}" alt="" class="w-100 h-100 object-fit-cover" loading="lazy" width="120" height="120" {{ \App\Support\SmallPhoto::attributes($image['path'], '120px') }}></span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ============ Buy box ============ --}}
            <div class="col-12 col-md-6">
                <a href="{{ $product['category_slug'] ? route('store.category', $product['category_slug']) : route('store.index') }}" class="pdp-eyebrow text-uppercase fw-semibold small text-decoration-none">{{ $product['category'] }}</a>
                <h1 class="pdp-title font-serif fw-bold mt-1 mb-2">{{ $product['name'] }}</h1>

                <div class="d-flex flex-wrap align-items-center column-gap-2 row-gap-1 small mb-3">
                    @if ($hasReviews)
                        <a href="#reviews" class="pdp-rating d-inline-flex align-items-center gap-1 text-decoration-none" data-pdp-open-reviews>
                            <i class="bi bi-star-fill" aria-hidden="true"></i><strong>{{ number_format($rating, 1) }}</strong>
                            <span class="pdp-muted">({{ $product['reviews'] }} {{ Str::plural('review', $product['reviews']) }})</span>
                        </a>
                    @else
                        <a href="#reviews" class="pdp-muted text-decoration-none" data-pdp-open-reviews><i class="bi bi-star me-1" aria-hidden="true"></i>No reviews yet</a>
                    @endif
                    @if ($product['sku'])
                        <span class="pdp-dot" aria-hidden="true"></span>
                        <span class="pdp-muted">SKU: {{ $product['sku'] }}</span>
                    @endif
                </div>

                @if ($product['price_available'])
                    <div class="d-flex flex-wrap align-items-center column-gap-2 row-gap-1">
                        <span class="pdp-price fw-bold">{{ $money($product['price']) }}</span>
                        @if ($product['compare_at'])
                            <span class="pdp-was text-decoration-line-through"><span class="visually-hidden">MRP </span>{{ $money($product['compare_at']) }}</span>
                            <span class="pdp-save badge rounded-pill fw-semibold">Save {{ $money($saving) }} ({{ $product['discount_percent'] }}% OFF)</span>
                        @endif
                    </div>
                    <p class="pdp-muted small mt-1 mb-3">
                        @if ($product['tax_inclusive'] || $product['tax_rate'] <= 0)
                            Inclusive of all taxes
                        @else
                            Plus {{ rtrim(rtrim(number_format($product['tax_rate'], 2), '0'), '.') }}% {{ $product['tax_names'] ?: 'tax' }}, shown at checkout
                        @endif
                    </p>
                @else
                    <p class="pdp-price-ask fw-semibold mb-3">Price coming soon</p>
                @endif

                @if ($product['description'])
                    <p class="pdp-lead mb-3">{{ $product['description'] }}</p>
                @endif

                <div class="mb-3">
                    <span class="pdp-status pdp-status-{{ $product['stock_status'] }} d-inline-flex align-items-center gap-2 rounded-pill small fw-semibold">
                        <span class="pdp-status-dot rounded-circle" aria-hidden="true"></span>{{ $product['stock_text'] }}
                    </span>
                </div>

                @if ($canBuy)
                    <label for="productQty" class="form-label small fw-semibold mb-1">Quantity</label>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="st-qty pdp-qty">
                            <button type="button" data-qty-step="-1" aria-label="Decrease quantity"><i class="bi bi-dash" aria-hidden="true"></i></button>
                            <input type="number" id="productQty" value="1" min="1" max="{{ $product['max_quantity'] }}" inputmode="numeric" data-pdp-qty>
                            <button type="button" data-qty-step="1" aria-label="Increase quantity"><i class="bi bi-plus" aria-hidden="true"></i></button>
                        </div>
                        <button type="button" class="pdp-heart-outline ms-auto rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $saved ? 'is-active' : '' }}"
                                data-wishlist data-product-id="{{ $product['id'] }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}">
                            <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="row g-2" data-pdp-cta>
                        <div class="col-6">
                            <button type="button" class="btn btn-pn-outline btn-lg w-100 pdp-btn d-inline-flex align-items-center justify-content-center gap-2"
                                    data-add-to-cart data-product-id="{{ $product['id'] }}" data-slug="{{ $product['slug'] }}" data-qty-input="#productQty">
                                <i class="bi bi-cart3" aria-hidden="true"></i> Add to Cart
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-pn btn-lg w-100 pdp-btn" data-buy-now="{{ route('store.buy-now', $product['slug']) }}" data-qty-input="#productQty">Buy Now</button>
                        </div>
                    </div>
                @else
                    <p class="small mb-3">This product is currently unavailable. Save it to your wishlist and check back soon.</p>
                    <button type="button" class="btn btn-pn-outline px-4 d-inline-flex align-items-center gap-2 {{ $saved ? 'is-active' : '' }}" data-wishlist data-product-id="{{ $product['id'] }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}">
                        <i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i> Wishlist
                    </button>
                @endif
            </div>
        </div>

        {{-- ============ Trust strip ============ --}}
        <div class="pdp-trust rounded-4 mt-4 px-3 py-3">
            <div class="row row-cols-2 row-cols-lg-4 g-3">
                @foreach ([
                    ['bi-box-seam', 'Secure', 'Packaging'],
                    ['bi-shield-check', 'Quality', 'Assured'],
                    ['bi-truck', 'Fast & Reliable', 'Delivery'],
                    ['bi-flower1', 'Trusted', 'Pooja Essentials'],
                ] as [$icon, $l1, $l2])
                    <div class="col">
                        <div class="d-flex align-items-center gap-2">
                            <span class="pdp-trust-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                            <span class="pdp-trust-text small lh-sm">{{ $l1 }}<br>{{ $l2 }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ============ Delivery check ============ --}}
        @unless ($product['is_digital'])
            <section class="pdp-avail rounded-4 mt-3 p-3 p-md-4" aria-labelledby="pdpDeliveryTitle">
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-lg-6">
                        <div class="d-flex align-items-start gap-3">
                            <span class="pdp-avail-icon flex-shrink-0" aria-hidden="true"><i class="bi bi-truck"></i></span>
                            <div>
                                <h2 id="pdpDeliveryTitle" class="h6 fw-bold mb-1">Check delivery availability</h2>
                                <p class="pdp-muted small mb-0">Enter your pincode to see delivery options and estimated delivery date.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-6">
                        <form class="d-flex gap-2" data-pincode-form novalidate>
                            <label for="pincodeCheck" class="visually-hidden">Pincode</label>
                            <div class="input-group">
                                <span class="input-group-text pdp-input-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                                <input type="text" id="pincodeCheck" class="form-control pdp-input" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" placeholder="Enter pincode" autocomplete="postal-code">
                            </div>
                            <button class="btn btn-pn px-4 flex-shrink-0" type="submit">Check</button>
                        </form>
                        <div data-pincode-result class="small pdp-muted mt-2" aria-live="polite">
                            @if ($daysMax > 0) Usually delivered in {{ $daysMin }}–{{ $daysMax }} business days. @endif
                        </div>
                    </div>
                </div>
            </section>
        @endunless

        {{-- ============ Details accordion ============ --}}
        <div class="accordion pdp-accordion rounded-4 mt-3" id="productInfo">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#infoDescription" aria-expanded="false" aria-controls="infoDescription">
                        <i class="bi bi-file-earmark-text pdp-acc-icon" aria-hidden="true"></i> Product Description
                    </button>
                </h2>
                <div id="infoDescription" class="accordion-collapse collapse">
                    <div class="accordion-body pdp-prose">{!! $product['description_html'] ?: '<p>' . e($product['description'] ?: 'Details for this product will be added soon.') . '</p>' !!}</div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#infoSpecs" aria-expanded="false" aria-controls="infoSpecs">
                        <i class="bi bi-box pdp-acc-icon" aria-hidden="true"></i> Product Information
                    </button>
                </h2>
                <div id="infoSpecs" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        <dl class="row small mb-0 pdp-facts">
                            <dt class="col-5 col-sm-4">Category</dt><dd class="col-7 col-sm-8">{{ $product['category'] }}</dd>
                            @if ($product['sku'])<dt class="col-5 col-sm-4">SKU</dt><dd class="col-7 col-sm-8">{{ $product['sku'] }}</dd>@endif
                            @if ($product['brand'])<dt class="col-5 col-sm-4">Brand</dt><dd class="col-7 col-sm-8">{{ $product['brand'] }}</dd>@endif
                            @if ($product['unit'])<dt class="col-5 col-sm-4">Unit</dt><dd class="col-7 col-sm-8">{{ $product['unit'] }}</dd>@endif
                            @if ($product['weight'])<dt class="col-5 col-sm-4">Weight</dt><dd class="col-7 col-sm-8">{{ trim($product['weight']) }}</dd>@endif
                            <dt class="col-5 col-sm-4">Availability</dt><dd class="col-7 col-sm-8 mb-0">{{ $product['stock_text'] }}</dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#infoDelivery" aria-expanded="false" aria-controls="infoDelivery">
                        <i class="bi bi-truck pdp-acc-icon" aria-hidden="true"></i> Delivery Information
                    </button>
                </h2>
                <div id="infoDelivery" class="accordion-collapse collapse">
                    <div class="accordion-body small pdp-muted">
                        <p>Orders are packed with care and usually delivered in {{ $daysMin }}–{{ $daysMax }} business days after dispatch.
                            @if ($delivery['free_threshold'] > 0) Delivery is free on orders over ₹{{ number_format($delivery['free_threshold']) }}@if ($delivery['flat_fee'] > 0); otherwise ₹{{ number_format($delivery['flat_fee'], 2) }}@endif.
                            @elseif ($delivery['flat_fee'] > 0) A delivery charge of ₹{{ number_format($delivery['flat_fee'], 2) }} applies.
                            @else Delivery is free. @endif
                        </p>
                        <p>{{ $delivery['cod'] ? 'Pay online (UPI, cards, net banking) or with cash on delivery.' : 'Pay securely online with UPI, cards or net banking.' }}</p>
                        <p class="mb-0">See our <a href="{{ route('shipping') }}" class="pdp-link">shipping policy</a> and <a href="{{ route('refund') }}" class="pdp-link">refund policy</a>.</p>
                    </div>
                </div>
            </div>

            {{-- Reviews --}}
            <div class="accordion-item" id="reviews">
                <h2 class="accordion-header">
                    <button class="accordion-button {{ $openReviews ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#infoReviews" aria-expanded="{{ $openReviews ? 'true' : 'false' }}" aria-controls="infoReviews">
                        <i class="bi bi-star pdp-acc-icon" aria-hidden="true"></i>
                        <span class="flex-grow-1">Customer Reviews @if ($hasReviews)({{ number_format($rating, 1) }} <i class="bi bi-star-fill pdp-star" aria-hidden="true"></i><span class="visually-hidden"> out of 5</span>)@endif</span>
                        <span class="pdp-muted small fw-normal me-2">{{ $product['reviews'] }} {{ Str::plural('review', $product['reviews']) }}</span>
                    </button>
                </h2>
                <div id="infoReviews" class="accordion-collapse collapse {{ $openReviews ? 'show' : '' }}">
                    <div class="accordion-body">
                        @if (session('review_success'))<div class="alert alert-success small rounded-3" role="status">{{ session('review_success') }}</div>@endif
                        @if (session('review_error'))<div class="alert alert-warning small rounded-3" role="alert">{{ session('review_error') }}</div>@endif

                        <div class="row g-4">
                            @if ($hasReviews)
                            <div class="col-12 col-lg-4">
                                <div class="pdp-review-summary rounded-4 p-3 text-center text-lg-start">
                                    <div class="d-flex align-items-center justify-content-center justify-content-lg-start gap-3">
                                        <span class="pdp-score fw-bold">{{ number_format($rating, 1) }}</span>
                                        <div>
                                            <div class="pdp-stars" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass($rating, $i) }}"></i>@endfor</div>
                                            <span class="pdp-muted small">Based on {{ $product['reviews'] }} {{ Str::plural('review', $product['reviews']) }}</span>
                                        </div>
                                    </div>
                                    @php $totalCounted = max(1, array_sum($ratingCounts)); @endphp
                                    <ul class="list-unstyled small mt-3 mb-0">
                                        @for ($s = 5; $s >= 1; $s--)
                                            @php $n = (int) ($ratingCounts[$s] ?? 0); $pct = (int) round($n / $totalCounted * 100); @endphp
                                            <li class="d-flex align-items-center gap-2 mb-1">
                                                <span class="pdp-bar-label">{{ $s }} <i class="bi bi-star-fill pdp-star" aria-hidden="true"></i></span>
                                                <div class="progress flex-grow-1 pdp-progress" role="progressbar" aria-label="{{ $s }} star reviews" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar pdp-progress-bar pdp-w-{{ (int) (round($pct / 5) * 5) }}"></div>
                                                </div>
                                                <span class="pdp-bar-count pdp-muted text-end">{{ $n }}</span>
                                            </li>
                                        @endfor
                                    </ul>
                                </div>
                            </div>
                            @endif

                            <div class="{{ $hasReviews ? 'col-12 col-lg-8' : 'col-12' }}">
                                @forelse ($reviews as $review)
                                    <article class="pdp-review {{ $loop->last ? '' : 'pb-3 mb-3' }} {{ $loop->index >= 4 ? 'd-none' : '' }}" data-pdp-review-more="{{ $loop->index >= 4 ? '1' : '0' }}">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="pdp-avatar rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ mb_strtoupper(mb_substr($review['name'], 0, 1)) }}</span>
                                            <div class="flex-grow-1 lh-sm">
                                                <strong class="small">{{ $review['name'] }}</strong>
                                                @if ($review['verified'])<span class="pdp-verified small ms-1"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified purchase</span>@endif
                                                <div class="pdp-muted small">{{ $review['date'] }}</div>
                                            </div>
                                            <span class="pdp-stars small flex-shrink-0" aria-label="Rated {{ $review['rating'] }} out of 5">
                                                @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $review['rating'] >= $i ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor
                                            </span>
                                        </div>
                                        @if ($review['title'])<h3 class="h6 fw-semibold mb-1 mt-2">{{ $review['title'] }}</h3>@endif
                                        @if ($review['comment'])<p class="small mb-0 pdp-review-text">{!! nl2br(e($review['comment'])) !!}</p>@endif
                                    </article>
                                @empty
                                    @if (! $hasReviews)<p class="fw-semibold mb-1">No reviews yet</p>@endif
                                    <p class="pdp-muted small mb-0">Reviews from customers who received this product appear here.</p>
                                @endforelse

                                @if ($reviews->count() > 4)
                                    <button type="button" class="btn btn-link pdp-link p-0 small mt-2" data-pdp-more-reviews>Show all {{ $reviews->count() }} reviews</button>
                                @endif

                                <div class="pdp-review-form rounded-4 p-3 mt-4">
                                    @auth
                                        @if ($alreadyReviewed)
                                            <p class="small mb-0"><i class="bi bi-check2-circle pdp-tick me-1" aria-hidden="true"></i>Thank you, you have already reviewed this product. Reviews appear here once approved.</p>
                                        @elseif (! $hasCustomerProfile)
                                            <p class="small mb-0">Please <a href="{{ route('dashboard.profile.edit') }}" class="pdp-link">complete your profile</a> to write a review.</p>
                                        @elseif (! $hasReceived)
                                            <p class="small mb-0"><i class="bi bi-bag-heart pdp-tick me-1" aria-hidden="true"></i>Only customers who have bought this product can write a review. You can share your experience here after it is delivered.</p>
                                        @else
                                            <form action="{{ route('store.product.reviews.store', $product['slug']) }}" method="POST" novalidate>
                                                @csrf
                                                <h3 class="h6 fw-bold mb-2">Write a review</h3>
                                                <fieldset class="mb-2">
                                                    <legend class="form-label small fw-semibold mb-1">Your rating <span class="text-danger">*</span></legend>
                                                    <div class="pdp-star-input d-inline-flex flex-row-reverse">
                                                        @for ($star = 5; $star >= 1; $star--)
                                                            <input type="radio" class="visually-hidden" name="rating" id="pdpRate{{ $star }}" value="{{ $star }}" @checked((string) old('rating') === (string) $star) required>
                                                            <label for="pdpRate{{ $star }}" title="{{ $star }} {{ Str::plural('star', $star) }}"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">{{ $star }} {{ Str::plural('star', $star) }}</span></label>
                                                        @endfor
                                                    </div>
                                                    @error('rating')<div class="text-danger small">{{ $message }}</div>@enderror
                                                </fieldset>
                                                <div class="mb-2">
                                                    <label for="pdpReviewTitle" class="form-label small fw-semibold mb-1">Title <span class="pdp-muted fw-normal">(optional)</span></label>
                                                    <input type="text" id="pdpReviewTitle" name="title" maxlength="150" value="{{ old('title') }}" class="form-control pdp-input @error('title') is-invalid @enderror" placeholder="Sum up your experience">
                                                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="mb-3">
                                                    <label for="pdpReviewText" class="form-label small fw-semibold mb-1">Your review <span class="pdp-muted fw-normal">(optional)</span></label>
                                                    <textarea id="pdpReviewText" name="review_text" rows="3" maxlength="2000" class="form-control pdp-input @error('review_text') is-invalid @enderror" placeholder="How is the quality, finish and packaging?">{{ old('review_text') }}</textarea>
                                                    @error('review_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <button type="submit" class="btn btn-pn px-4">Submit Review</button>
                                                <p class="pdp-muted small mt-2 mb-0">Reviews are checked by our team before they appear.</p>
                                            </form>
                                        @endif
                                    @else
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <p class="small mb-0">Bought this product? Log in to write a review after it is delivered.</p>
                                            <a href="{{ route('store.product.reviews.write', $product['slug']) }}" class="btn btn-pn-outline btn-sm px-3" rel="nofollow">Log in to review</a>
                                        </div>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ You May Also Like ============ --}}
        @if ($related->isNotEmpty())
            <section class="mt-5" aria-labelledby="pdpRelatedTitle">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                    <h2 id="pdpRelatedTitle" class="pdp-section-title font-serif fw-bold mb-0 d-flex align-items-center gap-3">
                        You May Also Like <span class="pdp-ornament d-none d-sm-inline-block" aria-hidden="true"></span>
                    </h2>
                    <a href="{{ route('store.index') }}" class="btn btn-pn-outline btn-sm rounded-pill px-3 flex-shrink-0">View All<span class="d-none d-sm-inline"> Products</span> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>

                <div class="row flex-nowrap flex-md-wrap overflow-x-auto pdp-related g-3 pb-2" role="list">
                    @foreach ($related as $item)
                        @php $itemSaved = in_array($item['id'], $wishlistIds ?? [], true); @endphp
                        <div class="col-6 col-sm-5 col-md-3 pdp-related-col" role="listitem">
                            <article class="pdp-card h-100 bg-white rounded-4 overflow-hidden position-relative">
                                <a href="{{ $item['url'] }}" class="ratio ratio-4x3 d-block pdp-card-media" tabindex="-1" aria-hidden="true">
                                    @if ($item['image'])
                                        <img src="{{ asset($item['image']) }}" class="w-100 h-100 object-fit-cover" alt="" loading="lazy" width="400" height="300" {{ \App\Support\SmallPhoto::attributes($item['image'], '(max-width: 767.98px) 50vw, 320px') }}>
                                    @else
                                        <span class="pdp-placeholder d-flex align-items-center justify-content-center"><i class="bi bi-flower2"></i></span>
                                    @endif
                                </a>
                                <button type="button" class="pdp-card-heart position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center {{ $itemSaved ? 'is-active' : '' }}"
                                        data-wishlist data-product-id="{{ $item['id'] }}" aria-pressed="{{ $itemSaved ? 'true' : 'false' }}" aria-label="{{ $itemSaved ? 'Remove from wishlist' : 'Save to wishlist' }}">
                                    <i class="bi {{ $itemSaved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                </button>
                                <div class="p-2 p-sm-3">
                                    <h3 class="pdp-card-name font-serif fw-semibold mb-1 text-truncate"><a href="{{ $item['url'] }}" class="stretched-link text-decoration-none">{{ $item['name'] }}</a></h3>
                                    <div class="small mb-1">
                                        @if ($item['reviews'] > 0)
                                            <i class="bi bi-star-fill pdp-star" aria-hidden="true"></i> <span class="fw-semibold">{{ number_format($item['rating'], 1) }}</span> <span class="pdp-muted">({{ $item['reviews'] }})</span>
                                        @else
                                            <span class="pdp-muted">No reviews yet</span>
                                        @endif
                                        @if ($item['stock_status'] !== 'in_stock')<span class="pdp-muted d-block">{{ $item['stock_text'] }}</span>@endif
                                    </div>
                                    <div class="d-flex flex-wrap align-items-baseline column-gap-2">
                                        <strong class="pdp-card-price">{{ $item['currency_symbol'] }}{{ number_format($item['price'], 2) }}</strong>
                                        @if ($item['compare_at'])
                                            <span class="pdp-was small text-decoration-line-through"><span class="visually-hidden">Was </span>{{ $item['currency_symbol'] }}{{ number_format($item['compare_at'], 2) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

{{-- ============ Sticky buy bar ============ --}}
@if ($canBuy)
    <div class="pdp-bar fixed-bottom bg-white" data-pdp-bar aria-hidden="true">
        <div class="container d-flex align-items-center gap-2 gap-sm-3 py-2">
            @if ($mainImage)
                <img src="{{ asset($mainImage['path']) }}" class="pdp-bar-thumb rounded-3 object-fit-cover flex-shrink-0 d-none d-sm-block" alt="" width="52" height="52" loading="lazy">
            @endif
            <div class="flex-sm-grow-1 flex-shrink-0 flex-sm-shrink-1 pdp-minw-0 lh-sm">
                <div class="pdp-bar-name fw-semibold text-truncate d-none d-sm-block">{{ $product['name'] }}</div>
                <div class="d-flex align-items-center flex-wrap column-gap-2">
                    <strong class="pdp-bar-price">{{ $money($product['price']) }}</strong>
                    @if ($product['compare_at'])
                        <span class="pdp-was small text-decoration-line-through d-none d-sm-inline">{{ $money($product['compare_at']) }}</span>
                        <span class="pdp-off badge rounded-pill d-none d-sm-inline-block">{{ $product['discount_percent'] }}% OFF</span>
                    @endif
                </div>
            </div>
            <div class="st-qty pdp-qty st-qty-sm d-none d-lg-inline-flex flex-shrink-0">
                <button type="button" data-qty-step="-1" aria-label="Decrease quantity" tabindex="-1"><i class="bi bi-dash" aria-hidden="true"></i></button>
                <label for="productQtyBar" class="visually-hidden">Quantity</label>
                <input type="number" id="productQtyBar" value="1" min="1" max="{{ $product['max_quantity'] }}" inputmode="numeric" tabindex="-1" data-pdp-qty>
                <button type="button" data-qty-step="1" aria-label="Increase quantity" tabindex="-1"><i class="bi bi-plus" aria-hidden="true"></i></button>
            </div>
            <div class="col col-sm-6 col-lg-4 d-flex gap-1 gap-sm-2">
                <button type="button" class="btn btn-pn-outline pdp-bar-btn w-50 px-1 text-nowrap" tabindex="-1" data-add-to-cart data-product-id="{{ $product['id'] }}" data-slug="{{ $product['slug'] }}" data-qty-input="#productQty">
                    <i class="bi bi-cart3 me-1 d-none d-md-inline" aria-hidden="true"></i>Add to Cart
                </button>
                <button type="button" class="btn btn-pn pdp-bar-btn w-50 px-1 text-nowrap" tabindex="-1" data-buy-now="{{ route('store.buy-now', $product['slug']) }}" data-qty-input="#productQty">Buy Now</button>
            </div>
        </div>
    </div>
@endif

@if ($mainImage)
    <div class="modal fade" id="pdpZoom" tabindex="-1" aria-label="{{ $product['name'] }} image" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-transparent border-0">
                <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" aria-label="Close"></button>
                <img src="{{ asset($mainImage['path']) }}" class="img-fluid rounded-4" alt="{{ $mainImage['alt'] }}" data-pdp-zoom-img loading="lazy">
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        if (!document.querySelector('[data-pdp-page]')) return;

        // Zoom shows whichever photo is on screen.
        var main = document.querySelector('[data-gallery-main]');
        var zoom = document.querySelector('[data-pdp-zoom-img]');
        var modal = document.getElementById('pdpZoom');
        if (main && zoom && modal) modal.addEventListener('show.bs.modal', function () { zoom.src = main.src; zoom.alt = main.alt; });

        // The bar's quantity and the main quantity stay the same.
        var qtys = document.querySelectorAll('[data-pdp-qty]');
        qtys.forEach(function (input) {
            input.addEventListener('change', function () {
                var v = Math.min(Number(input.max || 999), Math.max(1, parseInt(input.value, 10) || 1));
                qtys.forEach(function (other) {
                    other.value = v;
                    var wrap = other.closest('.st-qty');
                    if (!wrap) return;
                    wrap.querySelector('[data-qty-step="-1"]').disabled = v <= Number(other.min || 1);
                    wrap.querySelector('[data-qty-step="1"]').disabled = v >= Number(other.max || 999);
                });
            });
        });

        // Rating link / #reviews -> open the reviews panel (Bootstrap is bundled, so use its toggle).
        var openReviews = function () {
            var panel = document.getElementById('infoReviews');
            var toggle = document.querySelector('[data-bs-target="#infoReviews"]');
            if (panel && toggle && !panel.classList.contains('show') && !panel.classList.contains('collapsing')) toggle.click();
        };
        document.querySelectorAll('[data-pdp-open-reviews]').forEach(function (a) { a.addEventListener('click', openReviews); });
        // Arriving at #reviews: Bootstrap loads after this script, so show the panel directly.
        if (window.location.hash === '#reviews') {
            var reviewsPanel = document.getElementById('infoReviews');
            var reviewsToggle = document.querySelector('[data-bs-target="#infoReviews"]');
            if (reviewsPanel && reviewsToggle) {
                reviewsPanel.classList.add('show');
                reviewsToggle.classList.remove('collapsed');
                reviewsToggle.setAttribute('aria-expanded', 'true');
            }
        }

        var more = document.querySelector('[data-pdp-more-reviews]');
        if (more) more.addEventListener('click', function () {
            document.querySelectorAll('[data-pdp-review-more="1"]').forEach(function (r) { r.classList.remove('d-none'); });
            more.remove();
        });

        // Sticky buy bar: shown once the main buttons scroll out of view.
        var bar = document.querySelector('[data-pdp-bar]');
        var cta = document.querySelector('[data-pdp-cta]');
        if (bar && cta && 'IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                var show = !entries[0].isIntersecting && entries[0].boundingClientRect.top < 0;
                bar.classList.toggle('is-visible', show);
                bar.setAttribute('aria-hidden', show ? 'false' : 'true');
                bar.querySelectorAll('button, input').forEach(function (el) { el.tabIndex = show ? 0 : -1; });
                document.body.classList.toggle('pdp-bar-on', show);
            }).observe(cta);
        }
    })();
</script>
@endpush
