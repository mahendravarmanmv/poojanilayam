@extends('frontend.account.layout')

@php [$icon, $tone] = \App\Http\Controllers\Web\Customer\CustomerNotificationController::look($notification->event_type); @endphp

@section('account_nav', 'notifications')
@section('account_title', 'Notification')
@section('account_heading', 'Notification')
@section('account_lead', $notification->created_at?->timezone(\App\Services\Account\CustomerAccount::TZ)->format('j M Y, g:i A') . ' IST')

@section('account_actions')
    <a href="{{ route('dashboard.notifications') }}" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>All notifications</a>
@endsection

@section('account_content')
    <article class="ac-card rounded-4 p-4 p-md-5">
        <div class="d-flex align-items-start gap-3 mb-3">
            <span class="ac-notice-icon ac-notice-icon-lg ac-tone-{{ $tone }} rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
            <div class="min-w-0">
                <h2 class="font-serif ac-h2 mb-1 text-break">{{ $notification->title }}</h2>
                <p class="small ac-muted mb-0"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $notification->created_at?->timezone(\App\Services\Account\CustomerAccount::TZ)->format('l, j M Y · g:i A') }} IST</p>
            </div>
        </div>

        @if ($notification->body)
            <div class="ac-ink lh-lg text-break">{!! nl2br(e($notification->body)) !!}</div>
        @endif

        <div class="d-flex flex-wrap gap-2 border-top ac-sep pt-4 mt-4">
            @if ($actionUrl)
                <a href="{{ $actionUrl }}" class="btn ac-btn rounded-pill px-4">View details <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
            @endif
            <a href="{{ route('dashboard.notifications') }}" class="btn ac-btn-outline rounded-pill px-4">Back to notifications</a>
        </div>
    </article>
@endsection
