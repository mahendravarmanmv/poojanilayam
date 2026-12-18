<?php

namespace App\Mail;

use App\Models\Order;

/**
 * Sent once per store order: when a Cash on Delivery order is placed, or when the online
 * payment for it is verified.
 */
class StoreOrderConfirmedMail extends TransactionalMail
{
    public function __construct(public Order $order)
    {
    }

    public function isCod(): bool
    {
        return $this->order->payment_status !== 'paid';
    }

    public function subjectLine(): string
    {
        return ($this->isCod() ? 'Order placed: ' : 'Order confirmed: ') . $this->order->order_id;
    }

    protected function preheader(): string
    {
        return $this->isCod()
            ? 'Thank you for your order. Please keep ' . self::money($this->order->total_amount) . ' ready for Cash on Delivery.'
            : 'We have received your payment of ' . self::money($this->order->total_amount) . '. We will let you know when it ships.';
    }

    protected function template(): string
    {
        return 'emails.store.order-confirmed';
    }

    protected function templateData(): array
    {
        $o = $this->order->loadMissing(['items', 'addresses', 'customerProfile.user']);
        $shipping = $o->addresses->firstWhere('address_type', 'shipping') ?? $o->addresses->first();

        return [
            'name' => self::firstName($shipping?->name ?: $o->customerProfile?->user?->name),
            'isCod' => $this->isCod(),
            'details' => self::details($o),
            'items' => $o->items->map(fn ($item) => [
                'name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'total' => self::money($item->line_total),
            ])->all(),
            'amounts' => self::amounts($o),
            'total' => self::money($o->total_amount),
            'address' => $shipping ? collect([$shipping->name, $shipping->address_line_1, $shipping->address_line_2, $shipping->landmark,
                trim($shipping->city . ', ' . $shipping->state . ' ' . $shipping->postal_code, ', '), $shipping->phone])
                ->filter(fn ($line) => filled($line))->implode("\n") : null,
            'url' => route('store.order.confirmation', $o->order_id),
        ];
    }

    /** @return array<string, ?string> */
    public static function details(Order $o): array
    {
        return [
            'Order number' => $o->order_id,
            'Placed on' => self::istTimestamp($o->placed_at ?? $o->created_at),
            'Payment' => $o->payment_status === 'paid' ? 'Paid online' : 'Cash on Delivery',
        ];
    }

    /** @return array<string, string> */
    public static function amounts(Order $o): array
    {
        $rows = ['Items subtotal' => self::money($o->subtotal)];
        if ((float) $o->discount_amount > 0) {
            $rows['Discount'] = '- ' . self::money($o->discount_amount);
        }
        $rows['Delivery'] = (float) $o->shipping_amount > 0 ? self::money($o->shipping_amount) : 'Free';
        if ((float) $o->tax_amount > 0) {
            $rows['Taxes'] = self::money($o->tax_amount);
        }

        return $rows;
    }
}
