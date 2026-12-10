<?php

namespace App\Services\Store;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Validation\ValidationException;

/**
 * Prices a cart from current catalog data. Browser totals are never trusted.
 */
class StoreCartCalculator
{
    public function __construct(
        private readonly StorePricing $pricing,
        private readonly StoreInventory $inventory,
    ) {
    }

    public static function relations(): array
    {
        return [
            'items' => fn ($query) => $query->orderBy('id'),
            'items.product' => fn ($query) => $query->withTrashed(),
            'items.product.category',
            'items.product.images' => fn ($query) => $query->where('active', true)->orderBy('sort_order')->orderBy('id'),
            'items.product.prices' => fn ($query) => $query->where('active', true)->with('currency'),
            'items.product.taxRules' => fn ($query) => $query->where('active', true),
            'items.product.inventories' => fn ($query) => $query->where('active', true),
        ];
    }

    /**
     * @param  bool  $strict  throw on the first problem (checkout); otherwise report problems per line (cart page)
     */
    public function calculate(Cart $cart, ?array $serviceability = null, bool $strict = true): array
    {
        $cart->loadMissing(self::relations());

        $lines = [];
        $problems = [];
        $subtotal = 0.0;
        $tax = 0.0;
        $currencyCode = null;
        $currencySymbol = '₹';
        $hasPhysical = false;
        $taxLabels = [];

        foreach ($cart->items as $item) {
            $line = $this->line($item, $problem);

            if ($problem) {
                if ($strict) {
                    throw ValidationException::withMessages(['cart' => $problem]);
                }
                $problems[$item->id] = $problem;
            }

            if (! $line) {
                continue;
            }

            if ($currencyCode && $line['currency_code'] !== $currencyCode) {
                throw ValidationException::withMessages(['cart' => 'The products in your cart use different currencies. Please remove one of them.']);
            }

            $currencyCode ??= $line['currency_code'];
            $currencySymbol = $line['currency_symbol'];
            $hasPhysical = $hasPhysical || ! $line['is_digital'];

            if (! $problem) {
                $subtotal += $line['line_subtotal'];
                $tax += $line['tax_amount'];
                foreach ($line['tax_lines'] as $taxLine) {
                    $taxLabels[$taxLine['name']] = $taxLine['rate'];
                }
            }

            $lines[] = $line + ['problem' => $problem];
        }

        $subtotal = round($subtotal, 2);
        $tax = round($tax, 2);
        $discount = 0.0;
        $shipping = $this->pricing->shipping($subtotal, $hasPhysical, $serviceability);
        $threshold = $this->pricing->settings()->freeShippingThreshold();

        return [
            'lines' => $lines,
            'problems' => $problems,
            'item_count' => (int) collect($lines)->sum('quantity'),
            'currency_code' => $currencyCode ?? 'INR',
            'currency_symbol' => $currencySymbol,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'tax_labels' => $taxLabels,
            'shipping' => $shipping,
            'total' => round($subtotal - $discount + $tax + $shipping, 2),
            'has_physical_items' => $hasPhysical,
            'free_shipping_threshold' => $threshold,
            'amount_to_free_shipping' => $threshold > 0 && $hasPhysical && $subtotal < $threshold ? round($threshold - $subtotal, 2) : 0.0,
        ];
    }

    /** Snapshots stored with the checkout for audit. */
    public function snapshots(array $calculation): array
    {
        $lines = collect($calculation['lines']);

        return [
            'cart_snapshot' => $lines->map(fn ($l) => ['cart_item_id' => $l['cart_item_id'], 'product_id' => $l['product_id'], 'name' => $l['name'], 'sku' => $l['sku'], 'quantity' => $l['quantity']])->values()->all(),
            'pricing_snapshot' => $lines->map(fn ($l) => ['product_id' => $l['product_id'], 'currency_code' => $calculation['currency_code'], 'unit_price' => $l['unit_price'], 'line_subtotal' => $l['line_subtotal'], 'line_total' => $l['line_total']])->values()->all(),
            'tax_snapshot' => $lines->map(fn ($l) => ['product_id' => $l['product_id'], 'tax_percentage' => $l['tax_percentage'], 'is_inclusive' => $l['tax_inclusive'], 'tax_amount' => $l['tax_amount'], 'taxes' => $l['tax_lines']])->values()->all(),
        ];
    }

    private function line(CartItem $item, ?string &$problem): ?array
    {
        $problem = null;
        $product = $item->product;

        if (! $product || $product->trashed() || ! $product->active) {
            $problem = "'{$item->product_name}' is no longer available. Please remove it from your cart.";

            return $product ? $this->shape($item, $product, (float) $item->unit_price, null, ['rate' => 0, 'inclusive' => false, 'lines' => []]) : null;
        }

        $price = $this->pricing->activePrice($product);
        if (! $price) {
            $problem = "'{$product->name}' does not have a current price. Please remove it from your cart.";

            return $this->shape($item, $product, (float) $item->unit_price, null, ['rate' => 0, 'inclusive' => false, 'lines' => []]);
        }

        $available = $this->inventory->available($product);
        if ($available !== null && $available < (int) $item->quantity) {
            $problem = $available > 0
                ? "Only {$available} unit(s) of '{$product->name}' are available. Please reduce the quantity."
                : "'{$product->name}' is out of stock. Please remove it from your cart.";
        }

        return $this->shape($item, $product, (float) $price->amount, $price, $this->pricing->taxFor($product), $available);
    }

    private function shape(CartItem $item, $product, float $unitPrice, $price, array $tax, ?int $available = null): array
    {
        $quantity = (int) $item->quantity;
        $lineSubtotal = round($unitPrice * $quantity, 2);
        $taxAmount = $this->pricing->lineTax($lineSubtotal, $tax);
        $details = $this->pricing->priceDetails($product);
        $image = $product->images->first()?->file_path;

        return [
            'cart_item' => $item,
            'cart_item_id' => $item->id,
            'product_id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'sku' => $product->sku ?: ($product->product_code ?: (string) $product->id),
            'category' => $product->category?->name ?? 'Devotional Products',
            'image' => $image,
            'is_digital' => (bool) $product->is_digital,
            'quantity' => $quantity,
            'available' => $available,
            'unit_price' => $unitPrice,
            'compare_at' => $details['compare_at'],
            'line_subtotal' => $lineSubtotal,
            'tax_percentage' => (float) $tax['rate'],
            'tax_inclusive' => (bool) $tax['inclusive'],
            'tax_lines' => $tax['lines'],
            'tax_amount' => $taxAmount,
            'line_total' => round($lineSubtotal + $taxAmount, 2),
            'currency_code' => strtoupper($price?->currency?->code ?: 'INR'),
            'currency_symbol' => $price?->currency?->symbol ?: '₹',
        ];
    }
}
