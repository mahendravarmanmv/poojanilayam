@extends('frontend.account.layout')

@section('account_nav', 'notifications')
@section('account_title', 'Notifications')
@section('account_heading', 'Notifications')
@section('account_lead', 'Updates about your bookings, orders, refunds and offerings, all in one place.')

@section('account_actions')
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('dashboard.notifications.read-all') }}" class="m-0">
            @csrf
            <button type="submit" class="btn ac-hero-btn rounded-pill px-4"><i class="bi bi-check2-all me-1" aria-hidden="true"></i>Mark all as read</button>
        </form>
    @endif
@endsection

@section('account_content')
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3" role="tablist" aria-label="Filter notifications">
        @foreach (['all' => ['All', $totalCount], 'unread' => ['Unread', $unreadCount]] as $key => [$label, $count])
            <a href="{{ route('dashboard.notifications', $key === 'all' ? [] : ['filter' => $key]) }}" @class(['ac-tab rounded-pill px-3 py-2 small text-decoration-none d-inline-flex align-items-center gap-2', 'active' => $filter === $key]) role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}">
                {{ $label }} <span class="ac-tab-count rounded-pill px-2">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    @if ($notifications->isEmpty())
        <section class="ac-card rounded-4">
            @if ($filter === 'unread' && $totalCount > 0)
                <x-account.empty icon="bi-check2-circle" title="You're all caught up" text="There are no unread notifications. Peace be with you.">
                    <a href="{{ route('dashboard.notifications') }}" class="btn ac-btn-outline rounded-pill px-4">See all notifications</a>
                </x-account.empty>
            @else
                <x-account.empty icon="bi-bell" title="No notifications yet" text="When something happens with your bookings, orders or refunds, you'll find it here.">
                    <a href="{{ route('dashboard.bookings') }}" class="btn ac-btn rounded-pill px-4">View my bookings</a>
                </x-account.empty>
            @endif
        </section>
    @else
        <section class="ac-card rounded-4 overflow-hidden">
            <ul class="list-unstyled mb-0">
                @foreach ($notifications as $notification)
                    @php [$icon, $tone] = \App\Http\Controllers\Web\Customer\CustomerNotificationController::look($notification->event_type); @endphp
                    <li @class(['ac-notice d-flex gap-3 p-3 p-md-4', 'is-unread' => ! $notification->is_read, 'border-top ac-sep' => ! $loop->first])>
                        <span class="ac-notice-icon ac-tone-{{ $tone }} rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <a href="{{ route('dashboard.notifications.show', $notification) }}" class="fw-semibold ac-maroon text-decoration-none text-break">{{ $notification->title }}</a>
                                @unless ($notification->is_read)<span class="badge rounded-pill text-bg-danger">New</span>@endunless
                            </div>
                            @if ($notification->body)
                                <p class="small ac-muted mb-1 text-break">{{ \Illuminate\Support\Str::limit($notification->body, 160) }}</p>
                            @endif
                            <p class="small ac-muted mb-0"><i class="bi bi-clock me-1" aria-hidden="true"></i><time datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->timezone(\App\Services\Account\CustomerAccount::TZ)->diffForHumans() }}</time></p>
                        </div>
                        @unless ($notification->is_read)
                            <form method="POST" action="{{ route('dashboard.notifications.read', $notification) }}" class="m-0 flex-shrink-0 align-self-center">
                                @csrf
                                <input type="hidden" name="filter" value="{{ $filter }}">
                                <button type="submit" class="btn btn-sm ac-btn-outline rounded-pill" title="Mark as read"><i class="bi bi-check2" aria-hidden="true"></i><span class="d-none d-md-inline ms-1">Mark read</span><span class="visually-hidden d-md-none">Mark as read</span></button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($notifications->hasPages())
            <div class="mt-4 d-flex justify-content-center">{{ $notifications->links() }}</div>
        @endif
    @endif
@endsection
