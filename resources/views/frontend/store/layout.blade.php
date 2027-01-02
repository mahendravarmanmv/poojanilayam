{{-- Shared wrapper for every Store page: endpoints for resources/js/store.js and flash messages. --}}
@extends('layouts.app')

@section('content')
<div class="st-page"
     data-store
     data-authenticated="{{ auth()->check() ? '1' : '0' }}"
     data-login-url="{{ route('auth.login') }}"
     data-cart-url="{{ route('store.cart') }}"
     data-cart-add-url="{{ route('store.cart.add') }}"
     data-cart-add-login-url="{{ route('store.cart.add-after-login', '__slug__') }}"
     data-cart-update-url="{{ route('store.cart.update') }}"
     data-cart-remove-url="{{ route('store.cart.remove') }}"
     data-checkout-url="{{ route('store.checkout') }}"
     data-wishlist-add-url="{{ route('store.wishlist.add') }}"
     data-wishlist-remove-url="{{ route('store.wishlist.remove') }}"
     data-serviceability-url="{{ route('store.serviceability') }}">

    @if (session('success') || session('error') || $errors->any())
        <div class="container pt-4">
            @if (session('success'))
                <div class="alert alert-success border-0 rounded-3 d-flex gap-2 mb-0" role="status">
                    <i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-warning border-0 rounded-3 d-flex gap-2 mb-0" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i><div>{{ session('error') }}</div>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger border-0 rounded-3 d-flex gap-2 mb-0 mt-2" role="alert">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <div>@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
                </div>
            @endif
        </div>
    @endif

    @yield('store')
</div>
@endsection
