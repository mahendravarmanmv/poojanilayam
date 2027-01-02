<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Store\StoreCartCalculator;
use App\Services\Store\StoreInventory;
use App\Services\Store\StorePricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StoreCartController extends Controller
{
    public function __construct(
        private readonly StoreCartCalculator $calculator,
        private readonly StorePricing $pricing,
        private readonly StoreInventory $inventory,
    ) {
    }

    public function index(Request $request): View
    {
        $cart = $this->cart($request);
        $calculation = $this->calculator->calculate($cart, null, strict: false);

        return view('frontend.store.shopping-cart', [
            'cart' => $calculation,
            'maxQuantity' => $this->pricing->settings()->maxQuantityPerItem(),
        ]);
    }

    /**
     * Add to cart tapped while logged out: login (or sign-up) brings the customer back here,
     * the product goes into the cart and they return to its page.
     */
    public function addAfterLogin(Request $request, string $slug): RedirectResponse
    {
        $product = Product::query()->where('slug', $slug)->where('active', true)->whereHas('category', fn ($q) => $q->where('active', true))->first();
        if (! $product) {
            return redirect()->route('store.index')->with('error', 'This product is no longer available.');
        }

        $quantity = filter_var($request->query('quantity', 1), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $this->pricing->settings()->maxQuantityPerItem()]]);
        $request->merge(['product_id' => $product->id, 'quantity' => $quantity ?: 1]);
        $answer = $this->add($request)->getData(true);

        return redirect()->route('store.product', $product->slug)->with($answer['success'] ? 'success' : 'error', $answer['message']);
    }

    public function add(Request $request): JsonResponse
    {
        $max = $this->pricing->settings()->maxQuantityPerItem();
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', "max:{$max}"],
        ]);

        $product = Product::query()
            ->where('active', true)
            ->whereHas('category', fn ($q) => $q->where('active', true))
            ->with(['prices' => fn ($q) => $q->where('active', true)->with('currency'), 'inventories' => fn ($q) => $q->where('active', true)])
            ->find($validated['product_id']);

        if (! $product) {
            return $this->error('This product is no longer available.', 404);
        }

        $price = $this->pricing->activePrice($product);
        if (! $price) {
            return $this->error('This product does not have a current price.');
        }

        $cart = $this->cart($request);

        try {
            DB::transaction(function () use ($cart, $product, $price, $validated, $max) {
                Cart::query()->whereKey($cart->id)->lockForUpdate()->first();
                $existing = $cart->items()->where('product_id', $product->id)->first();
                $quantity = ($existing?->quantity ?? 0) + (int) $validated['quantity'];

                if ($quantity > $max) {
                    throw ValidationException::withMessages(['quantity' => "You can add up to {$max} units of this product per order."]);
                }

                $this->inventory->assertAvailable($product, $quantity, 'quantity');

                $cart->items()->updateOrCreate(['product_id' => $product->id], [
                    'product_name' => $product->name,
                    'sku' => $product->sku ?: ($product->product_code ?: (string) $product->id),
                    'quantity' => $quantity,
                    'unit_price' => $price->amount,
                    'line_total' => round((float) $price->amount * $quantity, 2),
                ]);

                if (! $cart->currency_code && $price->currency?->code) {
                    $cart->update(['currency_code' => $price->currency->code]);
                }
            });
        } catch (ValidationException $exception) {
            return $this->error(collect($exception->errors())->flatten()->first());
        }

        return response()->json([
            'success' => true,
            'message' => "{$product->name} added to your cart.",
            'cart_count' => $this->count($cart),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $max = $this->pricing->settings()->maxQuantityPerItem();
        $validated = $request->validate([
            'item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', "max:{$max}"],
        ]);

        $cart = $this->cart($request);
        /** @var CartItem|null $item */
        $item = $cart->items()->with(['product' => fn ($q) => $q->withTrashed()->with(['inventories' => fn ($i) => $i->where('active', true)])])->find($validated['item_id']);

        if (! $item) {
            return $this->error('This item is no longer in your cart.', 404);
        }

        try {
            if ($item->product) {
                $this->inventory->assertAvailable($item->product, (int) $validated['quantity'], 'quantity');
            }
        } catch (ValidationException $exception) {
            return $this->error(collect($exception->errors())->flatten()->first());
        }

        $item->update([
            'quantity' => (int) $validated['quantity'],
            'line_total' => round((float) $item->unit_price * (int) $validated['quantity'], 2),
        ]);

        return $this->summary($cart, 'Cart updated.');
    }

    public function remove(Request $request): JsonResponse
    {
        $validated = $request->validate(['item_id' => ['required', 'integer']]);
        $cart = $this->cart($request);
        $cart->items()->whereKey($validated['item_id'])->delete();

        return $this->summary($cart, 'Item removed from your cart.');
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->cart($request);
        $cart->items()->delete();

        return $this->summary($cart, 'Your cart is now empty.');
    }

    public function count(Cart $cart): int
    {
        return (int) $cart->items()->sum('quantity');
    }

    private function summary(Cart $cart, string $message): JsonResponse
    {
        $calculation = $this->calculator->calculate($cart->fresh(), null, strict: false);
        $money = fn (float $amount) => $calculation['currency_symbol'] . number_format($amount, 2);

        return response()->json([
            'success' => true,
            'message' => $message,
            'cart_count' => $calculation['item_count'],
            'summary' => [
                'subtotal' => $money($calculation['subtotal']),
                'tax' => $money($calculation['tax']),
                'shipping' => $calculation['shipping'] > 0 ? $money($calculation['shipping']) : 'Free',
                'total' => $money($calculation['total']),
                'amount_to_free_shipping' => $calculation['amount_to_free_shipping'] > 0 ? $money($calculation['amount_to_free_shipping']) : null,
                'has_problems' => ! empty($calculation['problems']),
                'lines' => collect($calculation['lines'])->mapWithKeys(fn ($line) => [$line['cart_item_id'] => [
                    'line_subtotal' => $money($line['line_subtotal']),
                    'problem' => $line['problem'],
                ]]),
            ],
        ]);
    }

    private function error(?string $message, int $status = 422): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message ?: 'Something went wrong. Please try again.'], $status);
    }

    private function cart(Request $request): Cart
    {
        return Cart::query()->firstOrCreate(
            ['user_id' => $request->user()->id, 'status' => 'active'],
            ['cart_token' => bin2hex(random_bytes(32)), 'currency_code' => null]
        );
    }
}
