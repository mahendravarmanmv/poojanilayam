<?php

namespace App\Services\Store;

use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\StoreServiceablePincode;
use App\Models\Tax;
use Illuminate\Support\Collection;

/**
 * Single source of truth for what a product costs, which taxes apply and what delivery costs.
 * The catalog, cart, checkout and payment steps all use this, so the price a customer sees
 * is always the price they are charged.
 */
class StorePricing
{
    private ?Collection $productTaxes = null;

    public function __construct(private readonly StoreSettings $settings)
    {
    }

    /**
     * The price that applies right now: an active sale price inside its dates wins,
     * then the default regular price, then any other active price.
     * Expects prices to be loaded with their currency.
     */
    public function activePrice(Product $product): ?ProductPrice
    {
        $now = now();

        return $product->prices
            ->filter(fn (ProductPrice $price) => $price->active
                && $price->currency
                && $price->currency->is_active !== false
                && (! $price->effective_from || $price->effective_from <= $now)
                && (! $price->effective_until || $price->effective_until >= $now))
            ->sortBy(fn (ProductPrice $price) => [
                $price->pricing_type === 'sale' ? 0 : 1,
                $price->is_default ? 0 : 1,
                (float) $price->amount,
            ])
            ->first();
    }

    /**
     * Price details for display. "compare_at" is the struck-through price, which for an
     * active sale is the regular price unless the sale row sets its own compare-at amount.
     */
    public function priceDetails(Product $product): array
    {
        $price = $this->activePrice($product);

        if (! $price) {
            return ['available' => false, 'amount' => 0.0, 'compare_at' => null, 'symbol' => '₹', 'code' => 'INR', 'on_sale' => false, 'discount_percent' => 0];
        }

        $amount = (float) $price->amount;
        $compareAt = $price->compare_at_amount !== null ? (float) $price->compare_at_amount : null;

        if ($price->pricing_type === 'sale' && $compareAt === null) {
            $regular = $product->prices->first(fn ($item) => $item->active && $item->is_default && $item->pricing_type !== 'sale');
            $compareAt = $regular ? (float) ($regular->compare_at_amount ?? $regular->amount) : null;
        }

        if ($compareAt !== null && $compareAt <= $amount) {
            $compareAt = null;
        }

        return [
            'available' => true,
            'amount' => $amount,
            'compare_at' => $compareAt,
            'symbol' => $price->currency?->symbol ?: '₹',
            'code' => strtoupper($price->currency?->code ?: 'INR'),
            'on_sale' => $compareAt !== null,
            'discount_percent' => $compareAt ? (int) round((($compareAt - $amount) / $compareAt) * 100) : 0,
        ];
    }

    /**
     * Taxes for a product. Product-specific rules (product_tax_rules) override the
     * store-wide taxes an admin assigns to the "products" module on the Taxes screen.
     *
     * @return array{rate: float, inclusive: bool, lines: array<int, array{code: ?string, name: string, rate: float}>}
     */
    public function taxFor(Product $product): array
    {
        $now = now();
        $rules = $product->relationLoaded('taxRules') ? $product->taxRules : $product->taxRules()->get();
        $rules = $rules->filter(fn ($rule) => $rule->active
            && (! $rule->effective_from || $rule->effective_from <= $now)
            && (! $rule->effective_until || $rule->effective_until >= $now));

        if ($rules->isNotEmpty()) {
            return [
                'rate' => round((float) $rules->sum('tax_percentage'), 3),
                'inclusive' => (bool) $rules->first()->is_inclusive,
                'lines' => $rules->map(fn ($rule) => ['code' => $rule->tax_code, 'name' => $rule->tax_name, 'rate' => (float) $rule->tax_percentage])->values()->all(),
            ];
        }

        $taxes = $this->productTaxes();

        return [
            'rate' => round((float) $taxes->sum('percentage'), 3),
            'inclusive' => false,
            'lines' => $taxes->map(fn (Tax $tax) => ['code' => $tax->code, 'name' => $tax->name, 'rate' => (float) $tax->percentage])->values()->all(),
        ];
    }

    /** Tax on a line. Inclusive taxes are already inside the price, so nothing is added. */
    public function lineTax(float $lineSubtotal, array $tax): float
    {
        if ($tax['inclusive'] || $tax['rate'] <= 0) {
            return 0.0;
        }

        return round($lineSubtotal * $tax['rate'] / 100, 2);
    }

    /** Store-wide taxes, active and enabled for the "products" module. */
    public function productTaxes(): Collection
    {
        return $this->productTaxes ??= Tax::query()
            ->where('is_active', true)
            ->whereHas('modules', fn ($query) => $query->where('module', 'products')->where('is_enabled', true))
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'percentage']);
    }

    /**
     * Delivery check for a pincode. Valid Indian pincodes are 6 digits and never start with 0.
     *
     * @return array{serviceable: bool, message: string, cod_available: bool, shipping_fee: ?float, days: array{0:int,1:int}, pincode: string}
     */
    public function serviceability(?string $pincode): array
    {
        $pincode = preg_replace('/\D/', '', (string) $pincode);
        $days = $this->settings->defaultDeliveryDays();
        $base = ['pincode' => $pincode, 'cod_available' => $this->settings->codEnabled(), 'shipping_fee' => null, 'days' => $days];

        if (! preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
            return $base + ['serviceable' => false, 'message' => 'Please enter a valid 6-digit pincode.'];
        }

        $row = StoreServiceablePincode::query()->where('pincode', $pincode)->first();

        if ($row && ! $row->is_active) {
            return $base + ['serviceable' => false, 'message' => "Sorry, we do not deliver to {$pincode} yet."];
        }

        if (! $row && $this->settings->restrictToServiceablePincodes()) {
            return $base + ['serviceable' => false, 'message' => "Sorry, we do not deliver to {$pincode} yet."];
        }

        if ($row) {
            $days = [
                $row->delivery_days_min ?? $days[0],
                $row->delivery_days_max ?? $row->delivery_days_min ?? $days[1],
            ];

            return [
                'pincode' => $pincode,
                'serviceable' => true,
                'cod_available' => $this->settings->codEnabled() && $row->cod_available,
                'shipping_fee' => $row->shipping_fee !== null ? (float) $row->shipping_fee : null,
                'days' => $days,
                'message' => 'Delivery available' . ($row->city ? " to {$row->city}" : '') . ".",
            ];
        }

        return $base + ['serviceable' => true, 'message' => 'Delivery available.'];
    }

    /**
     * Shipping for a cart subtotal. Free above the threshold (when set), otherwise the
     * pincode's own fee or the store flat fee. Digital-only carts ship free.
     */
    public function shipping(float $subtotal, bool $hasPhysicalItems, ?array $serviceability = null): float
    {
        if (! $hasPhysicalItems || $subtotal <= 0) {
            return 0.0;
        }

        $threshold = $this->settings->freeShippingThreshold();
        if ($threshold > 0 && $subtotal >= $threshold) {
            return 0.0;
        }

        $fee = $serviceability['shipping_fee'] ?? null;

        return round($fee !== null ? (float) $fee : $this->settings->shippingFlatFee(), 2);
    }

    public function settings(): StoreSettings
    {
        return $this->settings;
    }
}
