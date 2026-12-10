<?php

namespace App\Services\Store;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schema;

/**
 * Store-wide settings managed from the admin panel (system_settings, group "store").
 * Every value has a safe default, so the Store behaves as before until an admin changes it.
 */
class StoreSettings
{
    public const GROUP = 'store';

    public const DEFAULTS = [
        'store.shipping_flat_fee' => 0.0,
        'store.free_shipping_threshold' => 0.0,
        'store.cod_enabled' => true,
        'store.online_payment_enabled' => true,
        'store.restrict_to_serviceable_pincodes' => false,
        'store.low_stock_threshold' => 5,
        'store.payment_window_minutes' => 30,
        'store.max_quantity_per_item' => 10,
        'store.default_delivery_days_min' => 3,
        'store.default_delivery_days_max' => 7,
    ];

    private ?array $values = null;

    public function get(string $key): mixed
    {
        $values = $this->all();

        return $values[$key] ?? self::DEFAULTS[$key] ?? null;
    }

    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $values = self::DEFAULTS;

        if (Schema::hasTable('system_settings')) {
            $rows = SystemSetting::query()
                ->where('group', self::GROUP)
                ->where('is_active', true)
                ->whereIn('key', array_keys(self::DEFAULTS))
                ->get(['key', 'value']);

            foreach ($rows as $row) {
                $values[$row->key] = $this->cast($row->key, $row->value);
            }
        }

        return $this->values = $values;
    }

    public function shippingFlatFee(): float
    {
        return max(0, (float) $this->get('store.shipping_flat_fee'));
    }

    public function freeShippingThreshold(): float
    {
        return max(0, (float) $this->get('store.free_shipping_threshold'));
    }

    public function codEnabled(): bool
    {
        return (bool) $this->get('store.cod_enabled');
    }

    public function onlinePaymentEnabled(): bool
    {
        return (bool) $this->get('store.online_payment_enabled')
            && filled(config('services.cashfree.client_id'))
            && filled(config('services.cashfree.client_secret'));
    }

    public function restrictToServiceablePincodes(): bool
    {
        return (bool) $this->get('store.restrict_to_serviceable_pincodes');
    }

    public function lowStockThreshold(): int
    {
        return max(0, (int) $this->get('store.low_stock_threshold'));
    }

    public function paymentWindowMinutes(): int
    {
        return min(1440, max(10, (int) $this->get('store.payment_window_minutes')));
    }

    public function maxQuantityPerItem(): int
    {
        return min(999, max(1, (int) $this->get('store.max_quantity_per_item')));
    }

    public function defaultDeliveryDays(): array
    {
        return [
            max(0, (int) $this->get('store.default_delivery_days_min')),
            max(0, (int) $this->get('store.default_delivery_days_max')),
        ];
    }

    /** Forget cached values (used after admin updates and in tests). */
    public function refresh(): void
    {
        $this->values = null;
    }

    private function cast(string $key, ?string $value): mixed
    {
        $default = self::DEFAULTS[$key];

        return match (true) {
            is_bool($default) => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            is_int($default) => (int) $value,
            is_float($default) => (float) $value,
            default => $value,
        };
    }
}
