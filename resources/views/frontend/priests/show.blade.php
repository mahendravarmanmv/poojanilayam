@extends('layouts.app')

@php
    $money = \App\Services\Priests\PriestProfilePage::money(...);
    $imageUrl = \App\Services\Priests\PriestProfilePage::imageUrl(...);
    $starClass = \App\Services\Priests\PriestProfilePage::starClass(...);

    $hasReviews = $priest['reviews'] > 0;
    $rating = $priest['rating_value'];
    $bioParagraphs = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $priest['bio']))));

    $sections = array_values(array_filter([
        ['ppAbout', 'About'],
        ['ppServices', 'Services'],
        ['availability', 'Availability'],
        ['reviews', 'Reviews'],
    ]));
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)

@push('head')
    @include('frontend.priests._seo')
@endpush

@section('content')
<div class="pd-page pp-page" data-pd-page>

    {{-- ============================ HERO ============================ --}}
    @include('frontend.priests._mandala')
    <section class="pp-hero position-relative overflow-hidden">
        @include('frontend.priests._oms')
        <div class="container position-relative pp-site-hero">

            @if (session('success'))
                <div class="alert pd-flash d-flex align-items-center gap-2 rounded-pill py-2 px-3 small mb-4" role="status">
                    <i class="bi bi-heart-fill" aria-hidden="true"></i> {{ session('success') }}
                </div>
            @endif

            <div class="row g-4 g-lg-5 align-items-center">
                {{-- Portrait in the golden lotus, as on the personal page --}}
                <div class="col-12 col-md-5">
                    <div class="pp-portrait-wrap position-relative mx-auto">
                        @include('frontend.priests._portrait', ['name' => $priest['name']])

                        <div class="position-absolute top-0 end-0 d-flex flex-column gap-2 pp-tools">
                            @auth
                                <button type="button"
                                        class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center {{ $isSaved ? 'is-active' : '' }}"
                                        data-pd-wish="{{ route('priest.wishlist.toggle', $priest['id']) }}"
                                        aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                        aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"
                                        title="{{ $isSaved ? 'Saved to wishlist' : 'Save to wishlist' }}">
                                    <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                </button>
                            @else
                                <a href="{{ route('priest.wishlist.save', ['priest' => $priest['id'], 'from' => 'profile']) }}"
                                   class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center"
                                   aria-label="Log in to save {{ $priest['name'] }} to your wishlist" title="Log in to save" rel="nofollow">
                                    <i class="bi bi-heart" aria-hidden="true"></i>
                                </a>
                            @endauth
                            <button type="button" class="pd-round rounded-circle d-inline-flex align-items-center justify-content-center"
                                    data-pd-share data-title="{{ $priest['name'] }}" data-url="{{ $personalUrl ?? $profileUrl }}" aria-label="Share this profile" title="Share">
                                <i class="bi bi-share" aria-hidden="true"></i>
                            </button>
                        </div>

                        <span class="pp-seal position-absolute start-50 translate-middle-x d-inline-flex align-items-center gap-2 rounded-pill fw-semibold text-nowrap">
                            <i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified Priest
                        </span>
                    </div>
                </div>

                {{-- Summary --}}
                <div class="col-12 col-md-7 text-center text-md-start">
                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2 mb-3">
                        <span class="bk-badge badge rounded-pill text-uppercase">{{ $priest['title'] }}</span>
                        @if ($nextSlot)
                            <span class="pp-live small fw-semibold d-inline-flex align-items-center gap-2"><span class="pd-live-dot rounded-circle" aria-hidden="true"></span>Taking bookings</span>
                        @endif
                    </div>

                    <h1 class="pp-name font-serif fw-bold mb-2">{{ $priest['name'] }}</h1>

                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start column-gap-3 row-gap-1 mb-3">
                        @if ($hasReviews)
                            <a href="#reviews" class="pp-rating d-inline-flex align-items-center gap-1">
                                <span class="pp-stars" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $starClass($rating, $i) }}"></i>@endfor</span>
                                <strong>{{ number_format($rating, 1) }}</strong>
                                <span class="pp-soft">({{ $priest['reviews'] }} {{ Str::plural('review', $priest['reviews']) }})</span>
                            </a>
                        @else
                            <a href="#reviews" class="pp-new rounded-pill small fw-semibold"><i class="bi bi-star me-1" aria-hidden="true"></i>No reviews yet</a>
                        @endif
                        @if ($priest['experience'])
                            <span class="pp-soft small"><i class="bi bi-award me-1" aria-hidden="true"></i>{{ $priest['experience'] }} experience</span>
                        @endif
                    </div>

                    <p class="pp-lead mb-4 mx-auto mx-md-0">{{ $lead }}</p>

                    @if ($priest['languages'])
                        <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2 mb-4">
                            <span class="pp-soft small me-1"><i class="bi bi-translate me-1" aria-hidden="true"></i>Speaks</span>
                            @foreach ($priest['languages'] as $language)
                                <span class="pp-chip rounded-pill">{{ $language }}</span>
                            @endforeach
                        </div>
                    @endif

                    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center justify-content-md-start gap-2 gap-sm-3" data-pd-cta>
                        <a href="{{ $bookUrl }}" class="btn pg-btn-gold btn-lg rounded-pill px-4 position-relative overflow-hidden d-inline-flex align-items-center gap-2" rel="nofollow">
                            <i class="bi bi-calendar2-check" aria-hidden="true"></i> Book {{ $firstName }}
                        </a>
                        <a href="#ppServices" class="btn pg-btn-ghost btn-lg rounded-pill px-4" data-pd-jump>View Services</a>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center justify-content-md-start column-gap-4 row-gap-2 mt-4 small">
                        @if ($fromPrice)
                            <span class="pp-soft">Services from <strong class="pp-gold">{{ $money($fromPrice) }}</strong></span>
                        @endif
                        @if ($nextLabel)
                            <span class="pp-soft"><i class="bi bi-calendar-check me-1 pp-gold" aria-hidden="true"></i>Next open: <strong class="text-white">{{ $nextLabel }}</strong></span>
                        @endif
                        @if ($personalUrl)
                            <a href="{{ $personalUrl }}" class="pp-soft"><i class="bi bi-globe2 me-1 pp-gold" aria-hidden="true"></i>Personal page</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ Stats (overlap the hero) ============================ --}}
    <div class="container position-relative pp-stats-wrap">
        <div class="pp-stats bg-white rounded-4 px-2 py-3 py-md-4">
            <div class="row row-cols-2 row-cols-md-4 g-0">
                @foreach ($stats as [$icon, $value, $label])
                    <div class="col pp-stat text-center px-2 py-2">
                        <i class="bi {{ $icon }} pp-stat-icon d-block mb-1" aria-hidden="true"></i>
                        <strong class="pp-stat-value font-serif d-block">{{ $value }}</strong>
                        <span class="pp-stat-label small">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ============================ Details + sidebar ============================ --}}
    <div class="container py-4 py-lg-5">
        <div class="row g-4 g-xl-5">

            {{-- Sidebar (after the content on phones; the sticky bar carries the Book button there) --}}
            <aside class="col-12 col-lg-4 order-2">
                <div class="pd-side vstack gap-3">
                    <section class="pd-buy rounded-4 p-3 p-sm-4" aria-labelledby="ppBookTitle">
                        <h2 id="ppBookTitle" class="h6 fw-bold pd-ink mb-3"><i class="bi bi-calendar2-heart pd-gold me-2" aria-hidden="true"></i>Book {{ $firstName }}</h2>
                        @if ($fromPrice)
                            <span class="pd-label text-uppercase fw-semibold d-block mb-1">Services from</span>
                            <span class="pd-price font-serif fw-bold d-block">{{ $money($fromPrice) }}</span>
                            <span class="pd-muted small d-block mb-3">{{ $taxNote }}</span>
                        @endif
                        <ul class="list-unstyled small vstack gap-2 mb-4">
                            <li class="d-flex gap-2"><i class="bi bi-calendar-check pd-gold" aria-hidden="true"></i><span>{!! $nextLabel ? 'Next open slot <strong class="pd-ink">' . e($nextLabel) . '</strong>' : 'No open slots in the next 30 days' !!}</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-house-heart pd-gold" aria-hidden="true"></i><span>Performed online, as per your tradition</span></li>
                            <li class="d-flex gap-2"><i class="bi bi-shield-lock pd-gold" aria-hidden="true"></i><span>Secure online payment, instant confirmation</span></li>
                        </ul>
                        @if ($services->isNotEmpty())
                            <a href="{{ $bookUrl }}" class="btn pg-btn-maroon btn-lg w-100 rounded-pill d-inline-flex align-items-center justify-content-center gap-2" rel="nofollow">
                                Choose a Slot <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <a href="{{ route('support.contact') }}" class="btn pg-btn-maroon btn-lg w-100 rounded-pill">Ask us to arrange</a>
                        @endif
                    </section>

                    @if ($weeklyHours)
                        <section class="pd-card-box rounded-4 p-3 p-sm-4" aria-labelledby="ppHoursTitle">
                            <h2 id="ppHoursTitle" class="h6 fw-bold pd-ink mb-3"><i class="bi bi-clock-history pd-gold me-2" aria-hidden="true"></i>Weekly hours <span class="pd-muted fw-normal small">(IST)</span></h2>
                            <ul class="list-unstyled small mb-0 vstack gap-2">
                                @foreach ($weeklyHours as [$day, $hours])
                                    <li class="d-flex justify-content-between gap-3 {{ $loop->last ? '' : 'pb-2 border-bottom pp-line' }}">
                                        <span class="fw-semibold pd-ink">{{ $day }}</span>
                                        <span class="pd-muted text-end">{{ $hours }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <section class="pd-help rounded-4 p-3 p-sm-4">
                        <h2 class="h6 fw-bold mb-1">Not sure which service?</h2>
                        <p class="small mb-3">Tell us the occasion and we will suggest the right ritual, muhurtham and priest.</p>
                        <a href="{{ route('support.contact') }}" class="btn pg-btn-gold btn-sm rounded-pill px-3 position-relative overflow-hidden">Talk to us <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                    </section>
                </div>
            </aside>

            {{-- Content --}}
            <div class="col-12 col-lg-8 order-1">
                <nav class="pd-tabs sticky-top mb-2" aria-label="On this page">
                    <ul class="nav flex-nowrap overflow-x-auto gap-1 p-1 rounded-pill">
                        @foreach ($sections as [$anchor, $label])
                            <li class="nav-item flex-shrink-0"><a class="nav-link rounded-pill {{ $loop->first ? 'active' : '' }}" href="#{{ $anchor }}" data-pd-tab>{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                {{-- About --}}
                <section id="ppAbout" class="pd-section mb-5" aria-labelledby="ppAboutTitle">
                    <span class="pg-kicker">Meet your priest</span>
                    <h2 id="ppAboutTitle" class="pd-h2 font-serif fw-bold mb-2">About {{ $priest['name'] }}</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>
                    <div class="pd-prose mb-4">
                        @forelse ($bioParagraphs as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @empty
                            <p>{{ $priest['name'] }} is a verified Vedic priest on Pooja Go{{ $priest['experience'] ? ' with ' . $priest['experience'] . ' of practice' : '' }}. Every ritual is performed with the proper vidhi and the sankalpam in your family's name and gotram.</p>
                        @endforelse
                        @if ($priest['experience_details'] !== '')
                            <p>{!! nl2br(e($priest['experience_details'])) !!}</p>
                        @endif
                    </div>

                    <div class="row row-cols-1 row-cols-sm-2 g-3">
                        @if ($priest['specializations'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-fire"></i></span>
                                        <h3 class="h6 fw-bold pd-ink mb-0">Specializes in</h3>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($priest['specializations'] as $specialization)
                                            <span class="pd-chip rounded-pill">{{ $specialization }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if ($priest['languages'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-translate"></i></span>
                                        <h3 class="h6 fw-bold pd-ink mb-0">Chants &amp; speaks</h3>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($priest['languages'] as $language)
                                            <span class="pd-chip rounded-pill">{{ $language }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if ($priest['temple'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3 d-flex align-items-center gap-3">
                                    <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-bank"></i></span>
                                    <span class="lh-sm"><span class="pd-muted small d-block">Serves at</span><strong class="pd-ink">{{ $priest['temple'] }}</strong></span>
                                </div>
                            </div>
                        @endif
                        @if ($priest['member_since'])
                            <div class="col">
                                <div class="pd-benefit h-100 rounded-4 p-3 d-flex align-items-center gap-3">
                                    <span class="pd-benefit-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi bi-patch-check"></i></span>
                                    <span class="lh-sm"><span class="pd-muted small d-block">Verified by Pooja Go</span><strong class="pd-ink">Member since {{ $priest['member_since'] }}</strong></span>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Services --}}
                <section id="ppServices" class="pd-section mb-5" aria-labelledby="ppServicesTitle">
                    <span class="pg-kicker">Rituals &amp; ceremonies</span>
                    <h2 id="ppServicesTitle" class="pd-h2 font-serif fw-bold mb-2">Services by {{ $firstName }}</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>

                    @include('frontend.priests._services')
                </section>

                {{-- Availability --}}
                <section id="availability" class="pd-section mb-5" aria-labelledby="ppAvailTitle">
                    <span class="pg-kicker">Plan your ritual</span>
                    <h2 id="ppAvailTitle" class="pd-h2 font-serif fw-bold mb-2">Open dates in the next two weeks</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>

                    @include('frontend.priests._availability')
                </section>

                {{-- Reviews --}}
                <section id="reviews" class="pd-section" aria-labelledby="ppReviewsTitle">
                    <span class="pg-kicker">Devotee experiences</span>
                    <h2 id="ppReviewsTitle" class="pd-h2 font-serif fw-bold mb-2">Reviews &amp; ratings</h2>
                    <div class="pg-rule mb-4" aria-hidden="true"></div>

                    @if (session('review_success'))
                        <div class="alert alert-success small rounded-4" role="status">{{ session('review_success') }}</div>
                    @endif
                    @if (session('review_error'))
                        <div class="alert alert-warning small rounded-4" role="alert">{{ session('review_error') }}</div>
                    @endif

                    <div class="row g-4">
                        <div class="col-12 col-md-5">
                            @include('frontend.priests._score')
                        </div>

                        <div class="col-12 col-md-7">
                            <div class="pd-review-form rounded-4 p-3 p-sm-4 h-100">
                                @auth
                                    @if ($alreadyReviewed)
                                        <p class="small mb-0"><i class="bi bi-check2-circle pd-gold me-1" aria-hidden="true"></i>Thank you, you have already reviewed {{ $firstName }}. Reviews appear here once approved.</p>
                                    @elseif (! $hasCustomerProfile)
                                        <p class="small mb-0">Please complete your profile to write a review.</p>
                                    @elseif (! $hasBooked)
                                        <div class="h-100 d-flex flex-column justify-content-center text-center text-md-start">
                                            <i class="bi bi-calendar-heart pd-gold fs-2 mb-2" aria-hidden="true"></i>
                                            <p class="small mb-0">Only customers who have booked {{ $firstName }} can write a review. After you book, you can share your experience here.</p>
                                            @if ($services->isNotEmpty())
                                                <div class="mt-3"><a href="{{ $bookUrl }}" class="btn pd-btn-soft rounded-pill px-4" rel="nofollow">Book {{ $firstName }}</a></div>
                                            @endif
                                        </div>
                                    @else
                                        <form action="{{ route('priest.reviews.store', ['slug' => $priest['slug']]) }}" method="POST" novalidate>
                                            @csrf
                                            <h3 class="h6 fw-bold pd-ink mb-2">Share your experience</h3>
                                            <fieldset class="mb-2">
                                                <legend class="form-label small fw-semibold mb-1">Your rating <span class="text-danger">*</span></legend>
                                                <div class="pd-star-input d-inline-flex flex-row-reverse">
                                                    @for ($star = 5; $star >= 1; $star--)
                                                        <input type="radio" class="visually-hidden" name="rating" id="ppRate{{ $star }}" value="{{ $star }}" @checked((string) old('rating') === (string) $star) required>
                                                        <label for="ppRate{{ $star }}" title="{{ $star }} {{ Str::plural('star', $star) }}"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">{{ $star }} {{ Str::plural('star', $star) }}</span></label>
                                                    @endfor
                                                </div>
                                                @error('rating')<div class="text-danger small">{{ $message }}</div>@enderror
                                            </fieldset>
                                            <div class="mb-2">
                                                <label for="ppReviewTitle" class="form-label small fw-semibold mb-1">Title <span class="pd-muted fw-normal">(optional)</span></label>
                                                <input type="text" id="ppReviewTitle" name="title" maxlength="150" value="{{ old('title') }}" class="form-control pd-input @error('title') is-invalid @enderror" placeholder="Sum up your experience">
                                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="mb-3">
                                                <label for="ppReviewText" class="form-label small fw-semibold mb-1">Your review <span class="pd-muted fw-normal">(optional)</span></label>
                                                <textarea id="ppReviewText" name="review_text" rows="3" maxlength="2000" class="form-control pd-input @error('review_text') is-invalid @enderror" placeholder="How were the rituals, the chanting and the guidance?">{{ old('review_text') }}</textarea>
                                                @error('review_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-3">
                                                <button type="submit" class="btn pg-btn-maroon rounded-pill px-4">Submit Review</button>
                                                <span class="pd-muted small">Reviews are checked before they appear.</span>
                                            </div>
                                        </form>
                                    @endif
                                @else
                                    <div class="h-100 d-flex flex-column justify-content-center text-center text-md-start">
                                        <i class="bi bi-chat-heart pd-gold fs-2 mb-2" aria-hidden="true"></i>
                                        <h3 class="h6 fw-bold pd-ink mb-1">Had a ritual with {{ $firstName }}?</h3>
                                        <p class="small pd-muted mb-3">Customers who booked {{ $firstName }} can log in to write a review and help other devotees.</p>
                                        <div><a href="{{ route('priest.reviews.write', ['slug' => $priest['slug']]) }}" class="btn pd-btn-soft rounded-pill px-4" rel="nofollow">Log in to review</a></div>
                                    </div>
                                @endauth
                            </div>
                        </div>
                    </div>

                    @include('frontend.priests._review-list')
                </section>
            </div>
        </div>
    </div>

    {{-- ============================ More priests ============================ --}}
    @if ($related)
        <section class="pd-related-band py-5" aria-labelledby="ppRelatedTitle">
            <div class="container">
                <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
                    <div>
                        <span class="pg-kicker">Explore more</span>
                        <h2 id="ppRelatedTitle" class="pd-h2 font-serif fw-bold mb-0">Other trusted priests</h2>
                    </div>
                    <a href="{{ route('priest.index') }}" class="btn pd-btn-soft btn-sm rounded-pill px-3 flex-shrink-0">View all<span class="d-none d-sm-inline"> priests</span> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>

                <div class="row flex-nowrap flex-md-wrap overflow-x-auto pd-related g-3 pb-2" role="list">
                    @foreach ($related as $other)
                        @php $otherPhoto = $imageUrl($other['image']); @endphp
                        <div class="col-8 col-sm-5 col-md-6 col-lg-3" role="listitem">
                            <article class="pd-rel-card h-100 bg-white rounded-4 overflow-hidden position-relative">
                                <div class="ratio ratio-4x3 pd-rel-media">
                                    @if ($otherPhoto)
                                        <img src="{{ $otherPhoto }}" class="w-100 h-100 object-fit-cover pp-rel-img" alt="" loading="lazy" width="400" height="300">
                                    @else
                                        @include('frontend.priests._no-photo', ['name' => $other['name'], 'lotus' => true])
                                    @endif
                                </div>
                                @auth
                                    <button type="button" class="pd-round pd-round-sm position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center {{ $other['saved'] ? 'is-active' : '' }}"
                                            data-pd-wish="{{ route('priest.wishlist.toggle', $other['id']) }}"
                                            aria-pressed="{{ $other['saved'] ? 'true' : 'false' }}"
                                            aria-label="{{ $other['saved'] ? 'Remove ' . $other['name'] . ' from wishlist' : 'Save ' . $other['name'] . ' to wishlist' }}">
                                        <i class="bi {{ $other['saved'] ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <a href="{{ route('priest.wishlist.save', $other['id']) }}" class="pd-round pd-round-sm position-absolute top-0 end-0 m-2 rounded-circle d-inline-flex align-items-center justify-content-center"
                                       aria-label="Log in to save {{ $other['name'] }} to your wishlist" rel="nofollow"><i class="bi bi-heart" aria-hidden="true"></i></a>
                                @endauth
                                <div class="p-3">
                                    <span class="pd-rel-cat small d-block mb-1 text-truncate">{{ $other['title'] }}</span>
                                    <h3 class="pd-rel-name font-serif fw-bold mb-1 text-truncate"><a href="{{ route('priest.show', ['slug' => $other['slug']]) }}" class="stretched-link">{{ $other['name'] }}</a></h3>
                                    <div class="d-flex align-items-center justify-content-between gap-2 small">
                                        <span class="pd-muted text-truncate">{{ $other['experience'] ?: 'Verified priest' }}</span>
                                        @if ($other['reviews'] > 0)
                                            <span class="text-nowrap"><i class="bi bi-star-fill pd-star" aria-hidden="true"></i> {{ $other['rating'] }}</span>
                                        @else
                                            <span class="pd-muted text-nowrap">No reviews yet</span>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>

{{-- ============================ Sticky booking bar ============================ --}}
<div class="pd-bar fixed-bottom" data-pd-bar aria-hidden="true">
    <div class="container d-flex align-items-center gap-2 gap-sm-3 py-2">
        @if ($photo)
            <img src="{{ $photo }}" class="pd-bar-thumb rounded-circle object-fit-cover flex-shrink-0 d-none d-sm-block" alt="" width="48" height="48" loading="lazy">
        @else
            <span class="pd-bar-thumb pp-site-initials rounded-circle d-none d-sm-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" aria-hidden="true">{{ $initials }}</span>
        @endif
        <div class="flex-grow-1 pd-minw-0 lh-sm">
            <div class="pd-bar-name fw-semibold text-truncate">{{ $priest['name'] }}</div>
            @if ($fromPrice)
                <div class="small pd-bar-was text-decoration-none">From <strong class="pd-bar-price">{{ $money($fromPrice) }}</strong></div>
            @endif
        </div>
        <a href="#ppServices" class="btn pg-btn-ghost rounded-pill d-none d-md-inline-flex align-items-center gap-2 flex-shrink-0" tabindex="-1" data-pd-jump>
            <i class="bi bi-list-check" aria-hidden="true"></i> Services
        </a>
        <a href="{{ $bookUrl }}" class="btn pg-btn-gold rounded-pill flex-shrink-0 px-3 px-sm-4 position-relative overflow-hidden" tabindex="-1" rel="nofollow">Book Now</a>
    </div>
</div>

@endsection

@push('scripts')
@include('frontend.priests._script')
@endpush
