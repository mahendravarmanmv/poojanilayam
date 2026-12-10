<?php

namespace App\Services\Store;

use App\Models\Inventory;
use App\Models\InventoryReservation;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Stock rules for the Store.
 *
 * quantity_on_hand   = physical units in the store
 * quantity_reserved  = units held for orders waiting for online payment
 * quantity_available = units a customer can buy now (on_hand - reserved)
 *
 * Every change writes an inventory_transactions row so stock history explains the current number.
 * Methods that change stock must run inside a DB transaction; they lock inventory rows.
 */
class StoreInventory
{
    /**
     * Units a customer can buy, or null when stock is not tracked (digital product,
     * no tracked inventory row, or backorders allowed).
     */
    public function available(Product $product): ?int
    {
        if ($product->is_digital) {
            return null;
        }

        $inventories = $product->relationLoaded('inventories')
            ? $product->inventories->where('active', true)
            : $product->inventories()->where('active', true)->get();

        $tracked = $inventories->where('track_inventory', true);

        if ($tracked->isEmpty() || $tracked->contains('allow_backorder', true)) {
            return null;
        }

        return (int) $tracked->sum('quantity_available');
    }

    public function status(Product $product, int $lowStockThreshold): string
    {
        $available = $this->available($product);

        return match (true) {
            $available === null => 'in_stock',
            $available <= 0 => 'out_of_stock',
            $available <= $lowStockThreshold => 'low_stock',
            default => 'in_stock',
        };
    }

    public function assertAvailable(Product $product, int $quantity, string $field = 'cart'): void
    {
        $available = $this->available($product);

        if ($available !== null && $available < $quantity) {
            throw ValidationException::withMessages([
                $field => $available > 0
                    ? "Only {$available} unit(s) of '{$product->name}' are available. Please reduce the quantity."
                    : "'{$product->name}' is currently out of stock.",
            ]);
        }
    }

    /**
     * Deduct stock immediately (Cash on Delivery). Locks rows, so overselling is impossible
     * even when two customers check out the last unit at the same time.
     *
     * @param  array<int, array{product_id:int, quantity:int, name:string}>  $lines
     */
    public function deduct(Order $order, array $lines, ?int $userId, string $reason): void
    {
        foreach ($lines as $line) {
            $inventories = $this->lockedTracked($line['product_id']);
            if ($inventories === null) {
                continue;
            }

            $remaining = $this->ensureEnough($inventories, (int) $line['quantity'], $line['name']);

            foreach ($inventories as $inventory) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min((int) $inventory->quantity_available, $remaining);
                if ($take <= 0) {
                    continue;
                }

                $before = (int) $inventory->quantity_on_hand;
                $inventory->quantity_on_hand = max(0, $before - $take);
                $inventory->quantity_available = max(0, (int) $inventory->quantity_available - $take);
                $inventory->save();

                $this->log($inventory, $order, 'sale', -$take, $before, $userId, $reason);
                $remaining -= $take;
            }
        }
    }

    /**
     * Hold stock for an order that is waiting for online payment.
     */
    public function reserve(Order $order, array $lines, \DateTimeInterface $expiresAt): void
    {
        foreach ($lines as $line) {
            $inventories = $this->lockedTracked($line['product_id']);
            if ($inventories === null) {
                continue;
            }

            $remaining = $this->ensureEnough($inventories, (int) $line['quantity'], $line['name']);

            foreach ($inventories as $inventory) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min((int) $inventory->quantity_available, $remaining);
                if ($take <= 0) {
                    continue;
                }

                $inventory->quantity_available = (int) $inventory->quantity_available - $take;
                $inventory->quantity_reserved = (int) $inventory->quantity_reserved + $take;
                $inventory->save();

                InventoryReservation::create([
                    'inventory_id' => $inventory->id,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'quantity' => $take,
                    'status' => 'reserved',
                    'reserved_at' => now(),
                    'expires_at' => $expiresAt,
                ]);

                $remaining -= $take;
            }
        }
    }

    /**
     * Payment succeeded: turn held units into a sale. If the hold already lapsed
     * (released by the expiry job) the units are deducted again from available stock.
     * Returns the names of products that could not be fully covered.
     *
     * @return array<int, string>
     */
    public function commit(Order $order, array $lines, ?int $userId): array
    {
        $reservations = $this->reservations($order, 'reserved');
        $shortfalls = [];

        if ($reservations->isEmpty()) {
            foreach ($lines as $line) {
                try {
                    $this->deduct($order, [$line], $userId, 'Stock deducted after online payment (hold had expired).');
                } catch (ValidationException) {
                    $shortfalls[] = $line['name'];
                }
            }

            return $shortfalls;
        }

        foreach ($reservations as $reservation) {
            $inventory = Inventory::query()->lockForUpdate()->find($reservation->inventory_id);
            if (! $inventory) {
                continue;
            }

            $quantity = (int) $reservation->quantity;
            $before = (int) $inventory->quantity_on_hand;
            $inventory->quantity_on_hand = max(0, $before - $quantity);
            $inventory->quantity_reserved = max(0, (int) $inventory->quantity_reserved - $quantity);
            $inventory->save();

            $reservation->update(['status' => 'converted', 'converted_at' => now()]);
            $this->log($inventory, $order, 'sale', -$quantity, $before, $userId, 'Stock deducted after online payment.');
        }

        return $shortfalls;
    }

    /** Payment failed, expired or the order was cancelled before payment: give held units back. */
    public function release(Order $order, string $status = 'released'): void
    {
        foreach ($this->reservations($order, 'reserved') as $reservation) {
            $inventory = Inventory::query()->lockForUpdate()->find($reservation->inventory_id);
            if ($inventory) {
                $quantity = (int) $reservation->quantity;
                $inventory->quantity_reserved = max(0, (int) $inventory->quantity_reserved - $quantity);
                $inventory->quantity_available = (int) $inventory->quantity_available + $quantity;
                $inventory->save();
            }

            $reservation->update(['status' => $status, 'released_at' => now()]);
        }
    }

    public function hasActiveReservation(Order $order): bool
    {
        return InventoryReservation::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('status', 'reserved')
            ->exists();
    }

    private function reservations(Order $order, string $status): Collection
    {
        return InventoryReservation::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('status', $status)
            ->lockForUpdate()
            ->orderBy('id')
            ->get();
    }

    /** Tracked inventory rows for a product, locked; null when stock is not tracked. */
    private function lockedTracked(int $productId): ?Collection
    {
        $product = Product::query()->withTrashed()->find($productId);
        if (! $product || $product->is_digital) {
            return null;
        }

        $inventories = Inventory::query()
            ->where('product_id', $productId)
            ->where('active', true)
            ->where('track_inventory', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($inventories->isEmpty() || $inventories->contains('allow_backorder', true)) {
            return null;
        }

        return $inventories;
    }

    private function ensureEnough(Collection $inventories, int $quantity, string $name): int
    {
        $available = (int) $inventories->sum('quantity_available');

        if ($available < $quantity) {
            throw ValidationException::withMessages([
                'cart' => $available > 0
                    ? "Only {$available} unit(s) of '{$name}' are left. Please update your cart."
                    : "'{$name}' just sold out. Please remove it from your cart.",
            ]);
        }

        return $quantity;
    }

    private function log(Inventory $inventory, Order $order, string $type, int $change, int $before, ?int $userId, string $reason): void
    {
        InventoryTransaction::create([
            'inventory_id' => $inventory->id,
            'performed_by_user_id' => $userId,
            'transaction_type' => $type,
            'quantity_change' => $change,
            'quantity_before' => $before,
            'quantity_after' => (int) $inventory->quantity_on_hand,
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'reference_number' => $order->order_id,
            'reason' => $reason,
        ]);
    }
}
