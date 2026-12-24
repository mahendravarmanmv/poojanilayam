<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartCheckoutSnapshot;
use App\Models\City;
use App\Models\Country;
use App\Models\Product;
use App\Models\State;
use App\Services\Store\StoreCartCalculator;
use App\Services\Store\StoreInventory;
use App\Services\Store\StoreOrderService;
use App\Services\Store\StorePricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * One-page checkout: address, delivery check, payment method and review on the same page.
 * Each visit issues a checkout token; one token can create at most one order.
 */
class StoreCheckoutController extends Controller
{
    public function __construct(
        private readonly StoreCartCalculator $calculator,
        private readonly StorePricing $pricing,
        private readonly StoreOrderService $orders,
        private readonly StoreInventory $inventory,
    ) {
    }

    /**
     * Buy Now: check out one product by itself. It gets a small cart of its own, so whatever is in the
     * shopping cart stays there. Opened with GET so a guest comes straight back here after signing in.
     */
    public function buyNow(Request $request, string $slug): RedirectResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('active', true)
            ->whereHas('category', fn ($q) => $q->where('active', true))
            ->with(['prices' => fn ($q) => $q->where('active', true)->with('currency'), 'inventories' => fn ($q) => $q->where('active', true)])
            ->first();

        if (! $product) {
            return redirect()->route('store.index')->with('error', 'This product is no longer available.');
        }

        $back = redirect()->route('store.product', $product->slug);
        $quantity = filter_var($request->query('quantity', 1), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $max = $this->pricing->settings()->maxQuantityPerItem();

        if ($quantity === false) {
            return $back->with('error', 'Please choose a valid quantity.');
        }
        if ($quantity > $max) {
            return $back->with('error', "You can buy up to {$max} units of this product per order.");
        }

        $price = $this->pricing->activePrice($product);
        if (! $price) {
            return $back->with('error', 'This product does not have a current price.');
        }

        try {
            $this->inventory->assertAvailable($product, $quantity, 'quantity');
        } catch (ValidationException $exception) {
            return $back->with('error', collect($exception->errors())->flatten()->first());
        }

        $userId = $request->user()->id;
        $cart = DB::transaction(function () use ($userId, $product, $price, $quantity) {
            // One per product, so Buy Now on another product in a second tab does not change this checkout.
            $cart = Cart::query()
                ->where('user_id', $userId)
                ->where('status', Cart::STATUS_BUY_NOW)
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->latest('id')
                ->lockForUpdate()
                ->first()
                ?? Cart::create([
                    'user_id' => $userId,
                    'status' => Cart::STATUS_BUY_NOW,
                    'cart_token' => bin2hex(random_bytes(32)),
                    'currency_code' => $price->currency?->code,
                ]);

            $cart->items()->updateOrCreate(['product_id' => $product->id], [
                'product_name' => $product->name,
                'sku' => $product->sku ?: ($product->product_code ?: (string) $product->id),
                'quantity' => $quantity,
                'unit_price' => $price->amount,
                'line_total' => round((float) $price->amount * $quantity, 2),
            ]);

            return $cart;
        });

        return redirect()->route('store.checkout', ['buy' => $cart->id]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user()->loadMissing(['profile', 'customerProfile']);

        if (! $user->customerProfile) {
            return redirect()->route('dashboard.profile')
                ->with('error', 'Please complete your profile before checkout.');
        }

        $buyNow = $request->filled('buy');
        $cart = $buyNow ? $this->buyNowCart($request) : $this->activeCart($request);
        if ($buyNow && ! $cart) {
            return redirect()->route('store.index')->with('error', 'This Buy Now checkout has ended. Please choose the product again.');
        }
        if (! $cart || $cart->items()->doesntExist()) {
            return redirect()->route('store.cart')->with('error', 'Your cart is empty. Add a product to check out.');
        }

        $addresses = $user->addresses()->with(['city', 'state', 'country'])->orderByDesc('is_default')->latest('id')->get();
        $selectedId = (int) ($request->integer('address') ?: $request->session()->get('store_checkout.address_id'));
        $selected = $addresses->firstWhere('id', $selectedId) ?? $addresses->firstWhere('is_default', true) ?? $addresses->first();
        $serviceability = $selected ? $this->pricing->serviceability($selected->postal_code) : null;

        try {
            $calculation = $this->calculator->calculate($cart, $serviceability, strict: true);
        } catch (ValidationException $exception) {
            return $buyNow
                ? $this->backToProduct($cart, $exception)
                : redirect()->route('store.cart')->withErrors($exception->errors());
        }

        $snapshot = $this->snapshot($cart, $user->customerProfile->id, $calculation);
        $request->session()->put('store_checkout.checkout_token', $snapshot->checkout_token);

        $settings = $this->pricing->settings();

        return view('frontend.store.checkout', [
            'customer' => [
                'name' => $user->profile?->display_name ?: $user->name,
                'email' => $user->email,
                'phone' => $user->mobile,
            ],
            'addresses' => $addresses->map(fn (Address $address) => $this->addressCard($address, $user, $selected?->id, $cart))->values(),
            'selectedAddressId' => $selected?->id,
            'serviceability' => $serviceability,
            'cart' => $calculation,
            'buyNowCartId' => $buyNow ? $cart->id : null,
            'checkoutToken' => $snapshot->checkout_token,
            'paymentOptions' => [
                'cod' => $settings->codEnabled() && ($serviceability['cod_available'] ?? true),
                'cod_shown' => $settings->codEnabled(), // off in admin: not shown at all; on: greyed out where the pincode has no COD
                'online' => $settings->onlineMethods(),
            ],
            'states' => State::query()->where('is_active', true)->orderBy('name')->pluck('name'),
        ]);
    }

    /** Save a new address from checkout and select it. */
    public function storeCheckoutAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_type' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^(\+91[\-\s]?)?[6-9]\d{9}$/'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:150'],
            'postal_code' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
        ], [
            'phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'postal_code.regex' => 'Please enter a valid 6-digit pincode.',
        ]);

        $country = Country::query()->where('name', 'India')->where('is_active', true)->first();
        if (! $country) {
            return response()->json(['success' => false, 'message' => 'Delivery addresses are not available right now. Please contact support.'], 422);
        }

        $state = State::query()->where('country_id', $country->id)->where('is_active', true)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($validated['state']))])->first();
        if (! $state) {
            return response()->json(['success' => false, 'message' => 'Please choose your state from the list.', 'errors' => ['state' => ['Please choose your state from the list.']]], 422);
        }

        // Cities are a reference list; add a city the customer types if it is missing for that state.
        $cityName = trim(preg_replace('/\s+/', ' ', $validated['city']));
        $city = City::query()->where('state_id', $state->id)->whereRaw('LOWER(name) = ?', [mb_strtolower($cityName)])->first()
            ?? City::create(['state_id' => $state->id, 'name' => mb_convert_case($cityName, MB_CASE_TITLE), 'is_active' => true]);

        $serviceability = $this->pricing->serviceability($validated['postal_code']);

        $user = $request->user();
        $address = DB::transaction(function () use ($user, $validated, $country, $state, $city) {
            $type = mb_strtolower(trim($validated['address_type']));

            return $user->addresses()->create([
                'address_type' => in_array($type, ['home', 'office', 'other'], true) ? $type : 'other',
                'name' => trim($validated['name']),
                'phone' => preg_replace('/[\s\-]/', '', $validated['phone']),
                'address_line_1' => trim($validated['address_line_1']),
                'address_line_2' => $validated['address_line_2'] ?? null,
                'landmark' => $validated['landmark'] ?? null,
                'country_id' => $country->id,
                'state_id' => $state->id,
                'city_id' => $city->id,
                'postal_code' => $validated['postal_code'],
                'is_default' => ! $user->addresses()->exists(),
            ]);
        });

        $request->session()->put('store_checkout.address_id', $address->id);

        return response()->json([
            'success' => true,
            'message' => $serviceability['serviceable'] ? 'Address saved.' : 'Address saved. ' . $serviceability['message'],
            'redirect' => $this->checkoutUrl($address->id, $this->buyNowCart($request)),
        ]);
    }

    /** Place the order. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'checkout_token' => ['required', 'string', 'size:64'],
            'delivery_address' => ['required', 'integer'],
            'payment_method' => ['required', Rule::in([StoreOrderService::METHOD_COD, ...StoreOrderService::ONLINE_METHODS])],
            'expected_total' => ['required', 'numeric'],
            'order_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'delivery_address.required' => 'Please choose a delivery address.',
            'payment_method.required' => 'Please choose how you would like to pay.',
        ]);

        $user = $request->user()->loadMissing(['profile', 'customerProfile']);
        if (! $user->customerProfile) {
            return redirect()->route('dashboard.profile')->with('error', 'Please complete your profile before checkout.');
        }

        $request->session()->put('store_checkout.address_id', (int) $validated['delivery_address']);

        try {
            $this->refreshSnapshotForAddress($user, $validated);

            $order = $this->orders->placeOrder(
                $user,
                $validated['checkout_token'],
                (int) $validated['delivery_address'],
                $validated['payment_method'],
                $validated['order_notes'] ?? null,
            );
        } catch (ValidationException $exception) {
            $cart = Cart::query()
                ->where('user_id', $user->id)
                ->whereIn('id', CartCheckoutSnapshot::query()->where('checkout_token', $validated['checkout_token'])->select('cart_id'))
                ->first();

            return redirect($this->checkoutUrl((int) $validated['delivery_address'], $cart))
                ->withErrors($exception->errors())
                ->withInput($request->only('payment_method', 'order_notes'));
        }

        $request->session()->forget(['store_checkout.checkout_token']);

        if ($order->payment_method !== StoreOrderService::METHOD_COD && $order->payment_status !== 'paid') {
            return redirect()->route('store.payment.pay', $order->order_id);
        }

        return redirect()->route('store.order.confirmation', $order->order_id);
    }

    /** Old two-step URLs now land on the one-page checkout. */
    public function legacyPayment(): RedirectResponse
    {
        return redirect()->route('store.checkout');
    }

    /** Old success URL: show the most recent order placed in this session. */
    public function success(Request $request): RedirectResponse
    {
        $orderId = $request->session()->get('store_checkout.last_order');

        return $orderId
            ? redirect()->route('store.order.confirmation', $orderId)
            : redirect()->route('dashboard.orders');
    }

    /**
     * Recalculate with the address the customer chose. The snapshot total becomes the amount
     * they agreed to; if it differs from what the page showed, they review it first.
     */
    private function refreshSnapshotForAddress($user, array $validated): void
    {
        $snapshot = CartCheckoutSnapshot::query()
            ->where('checkout_token', $validated['checkout_token'])
            ->where('customer_profile_id', $user->customerProfile->id)
            ->first();

        if (! $snapshot || $snapshot->status !== 'active') {
            return; // placeOrder handles completed (duplicate submit) and missing snapshots.
        }

        $address = $user->addresses()->find($validated['delivery_address']);
        if (! $address) {
            throw ValidationException::withMessages(['delivery_address' => 'Please choose a valid delivery address.']);
        }

        $this->assertAddressComplete($address->loadMissing(['city', 'state', 'country']));

        $serviceability = $this->pricing->serviceability($address->postal_code);
        if (! $serviceability['serviceable']) {
            throw ValidationException::withMessages(['delivery_address' => $serviceability['message']]);
        }

        $cart = Cart::query()->whereKey($snapshot->cart_id)->where('user_id', $user->id)->whereIn('status', Cart::OPEN_STATUSES)->first();
        if (! $cart) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $calculation = $this->calculator->calculate($cart, $serviceability, strict: true);

        if (abs($calculation['total'] - (float) $validated['expected_total']) > 0.009) {
            throw ValidationException::withMessages(['cart' => 'Your order total changed to ' . $calculation['currency_symbol'] . number_format($calculation['total'], 2) . '. Please review it and place the order again.']);
        }

        $snapshot->update($this->snapshotPayload($calculation));
    }

    private function snapshot(Cart $cart, int $customerProfileId, array $calculation): CartCheckoutSnapshot
    {
        $snapshot = CartCheckoutSnapshot::query()
            ->where('cart_id', $cart->id)
            ->where('customer_profile_id', $customerProfileId)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        $payload = $this->snapshotPayload($calculation) + [
            'customer_profile_id' => $customerProfileId,
            'status' => 'active',
            'expires_at' => now()->addHours(2),
        ];

        if ($snapshot) {
            $snapshot->update($payload);

            return $snapshot;
        }

        return CartCheckoutSnapshot::create($payload + [
            'cart_id' => $cart->id,
            'checkout_token' => bin2hex(random_bytes(32)),
        ]);
    }

    private function snapshotPayload(array $calculation): array
    {
        return [
            'currency_code' => $calculation['currency_code'],
            'subtotal' => $calculation['subtotal'],
            'discount_amount' => $calculation['discount'],
            'tax_amount' => $calculation['tax'],
            'shipping_amount' => $calculation['shipping'],
            'total_amount' => $calculation['total'],
        ] + $this->calculator->snapshots($calculation);
    }

    private function addressCard(Address $address, $user, ?int $selectedId, Cart $cart): array
    {
        $serviceability = $this->pricing->serviceability($address->postal_code);

        return [
            'id' => $address->id,
            'type' => str($address->address_type)->replace('_', ' ')->title()->toString(),
            'name' => $address->name ?: ($user->profile?->display_name ?: $user->name),
            'phone' => $address->phone ?: $user->mobile,
            'line' => collect([$address->address_line_1, $address->address_line_2, $address->landmark])->filter()->implode(', '),
            'city' => $address->city?->name,
            'state' => $address->state?->name,
            'pincode' => $address->postal_code,
            'selected' => (int) $address->id === (int) $selectedId,
            'serviceable' => $serviceability['serviceable'],
            'serviceability_message' => $serviceability['message'],
            'url' => $this->checkoutUrl($address->id, $cart),
        ];
    }

    private function assertAddressComplete(Address $address): void
    {
        $missing = collect([
            'address' => filled($address->address_line_1),
            'pincode' => filled($address->postal_code),
            'city' => (bool) $address->city,
            'state' => (bool) $address->state,
        ])->reject()->keys();

        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'delivery_address' => 'This address is missing its ' . $missing->implode(', ') . '. Please add a complete address.',
            ]);
        }
    }

    private function activeCart(Request $request): ?Cart
    {
        return Cart::query()->where('user_id', $request->user()->id)->where('status', Cart::STATUS_ACTIVE)->latest('id')->first();
    }

    /** The customer's own Buy Now cart named by ?buy=, while it is still open. */
    private function buyNowCart(Request $request): ?Cart
    {
        $id = $request->integer('buy');

        return $id > 0
            ? Cart::query()->whereKey($id)->where('user_id', $request->user()->id)->where('status', Cart::STATUS_BUY_NOW)->first()
            : null;
    }

    /** The checkout page for this address, staying in Buy Now when that is what is being checked out. */
    private function checkoutUrl(int $addressId, ?Cart $cart): string
    {
        return route('store.checkout', ['address' => $addressId] + ($cart?->status === Cart::STATUS_BUY_NOW ? ['buy' => $cart->id] : []));
    }

    /** A Buy Now product that can no longer be bought: say why on its own page, not in the cart. */
    private function backToProduct(Cart $cart, ValidationException $exception): RedirectResponse
    {
        $product = $cart->items()->with('product.category')->first()?->product;
        $message = str_replace(' Please remove it from your cart.', '', (string) collect($exception->errors())->flatten()->first());

        return ($product?->active && $product->category?->active
            ? redirect()->route('store.product', $product->slug)
            : redirect()->route('store.index'))->with('error', $message);
    }
}
