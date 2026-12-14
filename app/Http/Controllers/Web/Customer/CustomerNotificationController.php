<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        $base = Notification::query()->where('user_id', $request->user()->id);

        $notifications = (clone $base)
            ->when($filter === 'unread', fn ($q) => $q->where('is_read', false))
            ->latest('created_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $unreadCount = (clone $base)->where('is_read', false)->count();
        $totalCount = (clone $base)->count();

        return view('frontend.account.notifications.index', compact('notifications', 'unreadCount', 'totalCount', 'filter'));
    }

    public function show(Request $request, Notification $notification): View
    {
        $this->ensureOwner($request, $notification);
        $this->markRead($notification);

        return view('frontend.account.notifications.show', [
            'notification' => $notification,
            'actionUrl' => self::actionUrl($notification),
        ]);
    }

    public function markAsRead(Request $request, Notification $notification): RedirectResponse
    {
        $this->ensureOwner($request, $notification);
        $this->markRead($notification);

        return redirect()->route('dashboard.notifications', $request->only('filter', 'page'))
            ->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $count = Notification::query()
            ->where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return redirect()->route('dashboard.notifications')
            ->with('success', $count ? 'All notifications marked as read.' : 'You are all caught up.');
    }

    /** Link carried by the notification, only when it points inside this site. */
    public static function actionUrl(Notification $notification): ?string
    {
        $url = is_array($notification->data) ? ($notification->data['url'] ?? $notification->data['action_url'] ?? null) : null;

        if (! is_string($url) || $url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $scheme = parse_url($url, PHP_URL_SCHEME);

        return in_array($scheme, ['http', 'https'], true) && $host === request()->getHost() ? $url : null;
    }

    /** [icon, tone] for a notification by its event type. */
    public static function look(?string $event): array
    {
        $event = strtolower((string) $event);

        return match (true) {
            str_contains($event, 'cancel') => ['bi-x-circle', 'danger'],
            str_contains($event, 'refund') => ['bi-arrow-counterclockwise', 'success'],
            str_contains($event, 'order') || str_contains($event, 'ship') => ['bi-bag-heart', 'info'],
            str_contains($event, 'donation') => ['bi-gift', 'success'],
            str_contains($event, 'payment') => ['bi-credit-card', 'warning'],
            str_contains($event, 'booking') || str_contains($event, 'pooja') => ['bi-calendar2-heart', 'success'],
            str_contains($event, 'offer') || str_contains($event, 'promo') => ['bi-stars', 'warning'],
            default => ['bi-bell', 'secondary'],
        };
    }

    private function markRead(Notification $notification): void
    {
        if (! $notification->is_read) {
            $notification->forceFill([
                'is_read' => true,
                'read_at' => now(),
            ])->save();
        }
    }

    private function ensureOwner(Request $request, Notification $notification): void
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
    }
}
