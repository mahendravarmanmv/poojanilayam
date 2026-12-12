@extends('layouts.app')

@section('title', 'Page not found | Pooja Go')
@section('meta_description', 'The page you were looking for could not be found. Browse poojas, priests and more on Pooja Go.')

@push('head')
    <meta name="robots" content="noindex, follow">
@endpush

@section('content')
<section class="pd-hero py-5">
    <div class="container py-lg-4">
        <div class="row justify-content-center">
            <div class="col-12 col-md-10 col-lg-7 text-center">
                <span class="pg-kicker">Error 404</span>
                <h1 class="pd-title font-serif fw-bold mb-3">This page could not be found</h1>
                <div class="pg-rule mx-auto mb-4" aria-hidden="true"></div>
                <p class="pd-lead mb-4">The link may be old, or the pooja may have moved to a new address. You can find it again from the list below.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('pooja.index') }}" class="btn pg-btn-maroon btn-lg rounded-pill px-4">Browse poojas <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                    <a href="{{ route('home') }}" class="btn pd-btn-soft btn-lg rounded-pill px-4">Go to home</a>
                </div>
                <p class="small pd-muted mt-4 mb-0">Need help? <a href="{{ route('support.contact') }}" class="pd-link">Contact us</a></p>
            </div>
        </div>
    </div>
</section>
@endsection
