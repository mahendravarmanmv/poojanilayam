@extends('frontend.account.layout')

@section('account_nav', 'wishlist')
@section('account_title', 'My Wishlist')
@section('account_heading', 'My Wishlist')
@section('account_lead', 'Poojas, priests and sacred items you have saved with a heart, ready when you are.')

@php
    $show = fn (string $group) => $tab === 'all' || $tab === $group;
    $sections = [
        'poojas' => ['Poojas', 'bi-flower1', 'Saved poojas'],
        'priests' => ['Priests', 'bi-person-heart', 'Saved priests'],
        'products' => ['Products', 'bi-bag-heart', 'Saved sacred items'],
    ];
@endphp

@section('account_content')
    @includeWhen($groups['priests']->isNotEmpty(), 'frontend.priests._mandala')
    @if ($counts['all'] === 0)
        <section class="ac-card rounded-4">
            <x-account.empty icon="bi-heart" title="Your wishlist is waiting" text="Tap the heart on any pooja, priest or store item to keep it here for later.">
                <a href="{{ route('pooja.index') }}" class="btn ac-btn rounded-pill px-4"><i class="bi bi-flower1 me-1" aria-hidden="true"></i>Explore poojas</a>
                <a href="{{ route('priest.index') }}" class="btn ac-btn-outline rounded-pill px-4">Find a priest</a>
                <a href="{{ route('store.index') }}" class="btn ac-btn-outline rounded-pill px-4">Visit the store</a>
            </x-account.empty>
        </section>
    @else
        <div class="ac-scroll-x d-flex gap-2 overflow-auto pb-1 mb-3" role="tablist" aria-label="Filter wishlist">
            @foreach ($tabs as $key => $label)
                @continue($key !== 'all' && $counts[$key] === 0)
                <a href="{{ route('dashboard.wishlist', $key === 'all' ? [] : ['tab' => $key]) }}" @class(['ac-tab rounded-pill px-3 py-2 small text-decoration-none d-inline-flex align-items-center gap-2 text-nowrap flex-shrink-0', 'active' => $tab === $key]) role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}">
                    {{ $label }} <span class="ac-tab-count rounded-pill px-2">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>

        @if ($tab !== 'all' && $counts[$tab] === 0)
            <section class="ac-card rounded-4">
                <x-account.empty icon="bi-heart" title="Nothing saved here yet" text="You have no saved {{ strtolower($tabs[$tab]) }} at the moment.">
                    <a href="{{ route('dashboard.wishlist') }}" class="btn ac-btn-outline rounded-pill px-4">See everything you saved</a>
                </x-account.empty>
            </section>
        @endif

        @foreach ($sections as $group => [$label, $icon, $heading])
            @continue(! $show($group) || $groups[$group]->isEmpty())
            <section class="mb-4" aria-labelledby="acWish{{ $group }}">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="ac-type-icon rounded-circle d-inline-flex align-items-center justify-content-center" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                    <h2 id="acWish{{ $group }}" class="font-serif ac-h2 mb-0">{{ $heading }}</h2>
                    <span class="ac-tab-count rounded-pill px-2 small">{{ $groups[$group]->count() }}</span>
                </div>

                <div class="row g-3">
                    @foreach ($groups[$group] as $item)
                        <div class="col-6 col-md-4">
                            <article class="ac-card ac-lift ac-wish rounded-4 overflow-hidden h-100 d-flex flex-column">
                                <a href="{{ $item['url'] }}" class="ac-wish-media d-block position-relative" aria-label="{{ $item['name'] }}">
                                    @if ($item['image'])
                                        <img src="{{ filter_var($item['image'], FILTER_VALIDATE_URL) ? $item['image'] : asset($item['image']) }}" alt="" class="w-100 h-100 object-fit-cover" loading="lazy" width="320" height="240">
                                    @elseif ($group === 'priests')
                                        <span class="d-block position-absolute top-0 start-0 w-100 h-100">@include('frontend.priests._no-photo', ['name' => $item['name'], 'lotus' => true])</span>
                                    @else
                                        <span class="w-100 h-100 d-flex align-items-center justify-content-center ac-gold fs-1" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                                    @endif
                                    @if ($group === 'products' && $item['discount_percent'])
                                        <span class="badge rounded-pill ac-badge-gold position-absolute top-0 start-0 m-2">{{ $item['discount_percent'] }}% off</span>
                                    @endif
                                    @if ($group === 'priests' && $item['verified'])
                                        <span class="badge rounded-pill ac-badge-gold position-absolute top-0 start-0 m-2"><i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i>Verified</span>
                                    @endif
                                </a>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <p class="ac-kicker text-uppercase fw-semibold mb-1 text-truncate">
                                        @if ($group === 'products'){{ $item['category'] }}@elseif ($group === 'poojas'){{ $item['category'] }}@else{{ $item['experience'] ?? 'Vedic priest' }}@endif
                                    </p>
                                    <h3 class="h6 fw-semibold mb-1 ac-wish-title"><a href="{{ $item['url'] }}" class="ac-maroon text-decoration-none">{{ $item['name'] }}</a></h3>

                                    @if ($group === 'products')
                                        <p class="mb-1">
                                            <span class="fw-bold ac-ink">{{ $item['currency_symbol'] ?: '₹' }}{{ number_format((float) $item['price'], 2) }}</span>
                                            @if ($item['compare_at'] && $item['compare_at'] > $item['price'])
                                                <span class="small ac-muted text-decoration-line-through ms-1">{{ $item['currency_symbol'] ?: '₹' }}{{ number_format((float) $item['compare_at'], 2) }}</span>
                                            @endif
                                        </p>
                                        <p @class(['small mb-3', 'text-danger' => ! $item['in_stock'], 'text-success' => $item['in_stock']])>{{ $item['stock_text'] }}</p>
                                    @elseif ($group === 'poojas')
                                        <p class="small ac-muted mb-3">
                                            @if ($item['price'])From <span class="fw-bold ac-ink">{{ $item['symbol'] }}{{ number_format($item['price'], 0) }}</span>@endif
                                            @if ($item['price'] && $item['duration']) · @endif{{ $item['duration'] }}
                                        </p>
                                    @else
                                        <p class="small ac-muted mb-3 text-truncate">
                                            @if ($item['price'])From <span class="fw-bold ac-ink">₹{{ number_format($item['price'], 0) }}</span>@endif
                                            @if ($item['price'] && $item['location']) · @endif{{ $item['location'] }}
                                        </p>
                                    @endif

                                    <div class="d-flex gap-2 mt-auto">
                                        @if ($group === 'products')
                                            <form method="POST" action="{{ route('dashboard.wishlist.cart', ['product' => $item['id']] + ($tab !== 'all' ? ['tab' => $tab] : [])) }}" class="flex-grow-1 m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-sm ac-btn rounded-pill w-100" @disabled(! $item['in_stock'] || ! $item['price_available'])><i class="bi bi-bag-plus me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Move to </span>cart</button>
                                            </form>
                                        @elseif ($group === 'poojas')
                                            <a href="{{ $item['url'] }}" class="btn btn-sm ac-btn rounded-pill flex-grow-1"><i class="bi bi-calendar2-plus me-1" aria-hidden="true"></i>Book</a>
                                        @else
                                            <a href="{{ $item['book_url'] }}" class="btn btn-sm ac-btn rounded-pill flex-grow-1"><i class="bi bi-calendar2-plus me-1" aria-hidden="true"></i>Book</a>
                                        @endif
                                        <form method="POST" action="{{ route('dashboard.wishlist.remove', ['kind' => $group, 'id' => $item['id']] + ($tab !== 'all' ? ['tab' => $tab] : [])) }}" class="m-0" data-ac-confirm="Remove {{ $item['name'] }} from your wishlist?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm ac-btn-danger-soft rounded-pill px-2" title="Remove from wishlist"><i class="bi bi-heartbreak" aria-hidden="true"></i><span class="visually-hidden">Remove {{ $item['name'] }} from wishlist</span></button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
@endsection
