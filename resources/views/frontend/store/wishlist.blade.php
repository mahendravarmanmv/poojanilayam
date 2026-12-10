@extends('frontend.store.layout')

@section('title', 'My wishlist | Pooja Go Store')

@push('head')<meta name="robots" content="noindex">@endpush

@section('store')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
        <div>
            <p class="st-eyebrow mb-1">Saved for later</p>
            <h1 class="st-title h2 mb-0">My wishlist</h1>
        </div>
        @if ($wishlistProducts->isNotEmpty())
            <span class="small st-muted">{{ $wishlistProducts->count() }} {{ \Illuminate\Support\Str::plural('product', $wishlistProducts->count()) }}</span>
        @endif
    </div>

    @if ($wishlistProducts->isEmpty())
        <div class="st-card st-empty">
            <div class="st-empty-icon"><i class="bi bi-heart" aria-hidden="true"></i></div>
            <h2 class="st-title h4">Your wishlist is empty</h2>
            <p class="st-muted mb-4">Tap the heart on any product to save it here.</p>
            <a href="{{ route('store.index') }}" class="btn st-btn st-btn-primary px-4">Explore the store</a>
        </div>
    @else
        <div class="row g-3 g-lg-4">
            @foreach ($wishlistProducts as $product)
                <div class="col-6 col-md-4 col-lg-3">
                    @include('frontend.store.partials.product-card', ['product' => $product, 'wishlistCard' => true])
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
