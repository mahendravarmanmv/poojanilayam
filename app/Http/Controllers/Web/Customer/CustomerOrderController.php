<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Account\CustomerAccount;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public const TABS = [
        'all' => 'All orders',
        'active' => 'In progress',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public function index(Request $request, CustomerAccount $account): View
    {
        $base = $account->ordersQuery();
        $statusSql = "LOWER(COALESCE(NULLIF(fulfillment_status, ''), status, 'pending'))";

        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'all';
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        $scoped = fn (string $key) => match ($key) {
            'active' => (clone $base)->whereRaw("$statusSql NOT IN ('delivered', 'completed', 'cancelled', 'canceled', 'returned', 'refunded')"),
            'delivered' => (clone $base)->whereRaw("$statusSql IN ('delivered', 'completed')"),
            'cancelled' => (clone $base)->whereRaw("$statusSql IN ('cancelled', 'canceled', 'returned', 'refunded')"),
            default => clone $base,
        };

        $counts = collect(self::TABS)->map(fn ($label, $key) => $scoped($key)->count());

        $query = $scoped($tab);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_id', 'like', '%' . addcslashes($search, '%_\\') . '%')
                    ->orWhereHas('items', fn ($items) => $items->where('product_name', 'like', '%' . addcslashes($search, '%_\\') . '%'));
            });
        }

        $orders = $query
            ->with(['items.product.images' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'), 'addresses', 'shipments'])
            ->latest('id')
            ->paginate(6)
            ->withQueryString();

        return view('frontend.account.orders.index', [
            'orders' => $orders,
            'tab' => $tab,
            'tabs' => self::TABS,
            'counts' => $counts,
            'search' => $search,
            'totalSpent' => (float) (clone $base)->where('payment_status', 'paid')->sum('total_amount'),
            'itemsBought' => (int) \App\Models\OrderItem::query()->whereIn('order_id', (clone $base)->select('id'))->sum('quantity'),
        ]);
    }

    public function show(Request $request, string $order, ReviewEligibility $reviews): View
    {
        $order = $this->ownedOrder($request, $order);

        return view('frontend.account.orders.show', ['order' => $order, 'reviewable' => $reviews->reviewableProducts($order)]);
    }

    public function track(Request $request, string $order): View
    {
        return view('frontend.orders.track', [
            'order' => $this->ownedOrder($request, $order),
            'trackingLookup' => false,
        ]);
    }

    public function invoice(Request $request, string $order): View
    {
        return view('frontend.orders.invoice', ['order' => $this->ownedOrder($request, $order)]);
    }

    /** Public lookup requires both the exact order number and registered account email. */
    public function trackLookup(Request $request): View|RedirectResponse
    {
        // No details yet: show the lookup form instead of bouncing back with errors.
        if (! $request->filled('order_number') && ! $request->filled('email')) {
            return view('frontend.orders.track', ['order' => null, 'trackingLookup' => true]);
        }

        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:254'],
        ]);

        $order = Order::query()
            ->where('order_id', trim($validated['order_number']))
            ->whereHas('customerProfile.user', function ($query) use ($validated) {
                $query->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($validated['email']))]);
            })
            ->with(['items', 'addresses', 'statusHistories' => fn ($q) => $q->orderBy('changed_at')->orderBy('id'), 'shipments.trackingEvents'])
            ->first();

        if (! $order) {
            return redirect()->route('store.track-order')
                ->withInput($request->only('order_number', 'email'))
                ->withErrors(['order_number' => 'We could not find an order matching those details. Please check the order number and registered email.']);
        }

        return view('frontend.orders.track', ['order' => $order, 'trackingLookup' => true]);
    }

    private function ownedOrder(Request $request, string $orderId): Order
    {
        $customerProfileId = $request->user()->customerProfile?->id;
        abort_unless($customerProfileId, 403, 'Customer profile not found.');

        return Order::query()
            ->where('order_id', $orderId)
            ->where('customer_profile_id', $customerProfileId)
            ->with([
                'currency', 'items', 'addresses',
                'statusHistories' => fn ($q) => $q->orderBy('changed_at')->orderBy('id'),
                'shipments.trackingEvents',
            ])
            ->firstOrFail();
    }
}
