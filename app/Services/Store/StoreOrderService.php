<?php

namespace App\Services\Store;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartCheckoutSnapshot;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentStatusHistory;
use App\Models\User;
use App\Services\CashfreePaymentService;
use App\Services\Email\TransactionalEmails;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Creates Store orders and keeps order, payment and stock in step.
 *
 * Order lifecycle
 *   COD:      pending (payment pending)                → processing → dispatched → delivered
 *   Online:   awaiting_payment (stock held)  ─ paid ─→ pending → processing → ...
 *                                            └ expired/failed for good → cancelled (stock released)
 */
class StoreOrderService
{
    public const METHOD_COD = 'cod';
    public const METHOD_ONLINE = 'cashfree';

    public function __construct(
        private readonly StoreCartCalculator $calculator,
        private readonly StoreInventory $inventory,
        private readonly StorePricing $pricing,
    ) {
    }

    /**
     * Turn a checkout snapshot into an order. Safe to call twice: one snapshot can only ever
     * produce one order (orders.reference_id is unique and derived from the snapshot).
     */
    public function placeOrder(User $user, string $checkoutToken, int $addressId, string $method, ?string $notes): Order
    {
        $user->loadMissing(['profile', 'customerProfile']);
        $settings = $this->pricing->settings();

        if (! in_array($method, [self::METHOD_COD, self::METHOD_ONLINE], true)) {
            throw ValidationException::withMessages(['payment_method' => 'Please choose a payment method.']);
        }
        if ($method === self::METHOD_COD && ! $settings->codEnabled()) {
            throw ValidationException::withMessages(['payment_method' => 'Cash on Delivery is not available right now.']);
        }
        if ($method === self::METHOD_ONLINE && ! $settings->onlinePaymentEnabled()) {
            throw ValidationException::withMessages(['payment_method' => 'Online payment is not available right now.']);
        }

        // True only when this call created the order (not for a double submit returning the existing one).
        $created = false;

        try {
            $order = DB::transaction(function () use ($user, $checkoutToken, $addressId, $method, $notes, &$created) {
                $snapshot = CartCheckoutSnapshot::query()
                    ->where('checkout_token', $checkoutToken)
                    ->where('customer_profile_id', $user->customerProfile?->id)
                    ->lockForUpdate()
                    ->first();

                if (! $snapshot) {
                    throw ValidationException::withMessages(['checkout' => 'Your checkout session has expired. Please review your cart again.']);
                }

                // Double submit, back button or refresh: return the order this checkout already created.
                $existing = Order::query()->where('reference_id', $this->referenceFor($snapshot))->first();
                if ($existing) {
                    return $existing;
                }

                if ($snapshot->status !== 'active' || ($snapshot->expires_at && $snapshot->expires_at->isPast())) {
                    throw ValidationException::withMessages(['checkout' => 'This checkout has already been completed or has expired. Please review your cart again.']);
                }

                /** @var Address|null $address */
                $address = $user->addresses()->with(['city', 'state', 'country'])->find($addressId);
                if (! $address) {
                    throw ValidationException::withMessages(['delivery_address' => 'Please select a valid delivery address.']);
                }

                $serviceability = $this->pricing->serviceability($address->postal_code);
                if (! $serviceability['serviceable']) {
                    throw ValidationException::withMessages(['delivery_address' => $serviceability['message']]);
                }
                if ($method === self::METHOD_COD && ! $serviceability['cod_available']) {
                    throw ValidationException::withMessages(['payment_method' => 'Cash on Delivery is not available for this pincode. Please pay online.']);
                }

                $cart = Cart::query()
                    ->whereKey($snapshot->cart_id)
                    ->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (! $cart) {
                    throw ValidationException::withMessages(['cart' => 'Your cart is empty. Please add products before placing an order.']);
                }

                $calculation = $this->calculator->calculate($cart, $serviceability, strict: true);
                if (! $calculation['lines']) {
                    throw ValidationException::withMessages(['cart' => 'Your cart is empty. Please add products before placing an order.']);
                }

                // The amount shown on the review page must still be the amount charged.
                if (abs((float) $snapshot->total_amount - $calculation['total']) > 0.009) {
                    $snapshot->update(['status' => 'superseded']);
                    throw ValidationException::withMessages(['cart' => 'Prices or delivery charges changed since you reviewed your order. Please review the updated total.']);
                }

                $currency = Currency::query()->where('code', $calculation['currency_code'])->first();
                $online = $method === self::METHOD_ONLINE;
                $dueAt = $online ? now()->addMinutes($this->pricing->settings()->paymentWindowMinutes()) : null;

                $order = Order::create([
                    'customer_profile_id' => $user->customerProfile->id,
                    'order_id' => $this->uniqueOrderNumber(),
                    'reference_id' => $this->referenceFor($snapshot),
                    'status' => $online ? 'awaiting_payment' : 'pending',
                    'fulfillment_status' => $online ? 'awaiting_payment' : 'pending',
                    'currency_code' => $calculation['currency_code'],
                    'currency_id' => $currency?->id,
                    'subtotal' => $calculation['subtotal'],
                    'discount_amount' => $calculation['discount'],
                    'tax_amount' => $calculation['tax'],
                    'shipping_amount' => $calculation['shipping'],
                    'total_amount' => $calculation['total'],
                    'payment_status' => 'pending',
                    'payment_method' => $method,
                    'payment_due_at' => $dueAt,
                    'placed_at' => now(),
                    'customer_notes' => $notes,
                ]);

                foreach ($calculation['lines'] as $line) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $line['product_id'],
                        'product_name' => $line['name'],
                        'product_sku' => $line['sku'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'discount_amount' => 0,
                        'tax_percentage' => $line['tax_percentage'],
                        'tax_amount' => $line['tax_amount'],
                        'shipping_amount' => 0,
                        'line_total' => $line['line_total'],
                        'product_snapshot' => [
                            'name' => $line['name'],
                            'slug' => $line['slug'],
                            'sku' => $line['sku'],
                            'category' => $line['category'],
                            'image' => $line['image'],
                            'currency_code' => $calculation['currency_code'],
                            'taxes' => $line['tax_lines'],
                            'tax_inclusive' => $line['tax_inclusive'],
                        ],
                    ]);
                }

                OrderAddress::create([
                    'order_id' => $order->id,
                    'address_type' => 'shipping',
                    'name' => $address->name ?: ($user->profile?->display_name ?: $user->name),
                    'phone' => $address->phone ?: $user->mobile,
                    'address_line_1' => $address->address_line_1,
                    'address_line_2' => $address->address_line_2,
                    'landmark' => $address->landmark,
                    'city' => $address->city?->name ?? '',
                    'state' => $address->state?->name ?? '',
                    'country' => $address->country?->name ?? 'India',
                    'postal_code' => $address->postal_code,
                ]);

                $stockLines = collect($calculation['lines'])->map(fn ($l) => ['product_id' => $l['product_id'], 'quantity' => $l['quantity'], 'name' => $l['name']])->all();

                if ($online) {
                    $this->inventory->reserve($order, $stockLines, $dueAt);
                } else {
                    $this->inventory->deduct($order, $stockLines, $user->id, 'Stock deducted when order was placed (Cash on Delivery).');
                }

                $payment = Payment::create([
                    'payment_id' => 'PAY-' . strtoupper(Str::random(16)),
                    'reference_id' => 'PAYREF-' . strtoupper(Str::random(16)),
                    'payable_type' => Order::class,
                    'payable_id' => $order->id,
                    'customer_profile_id' => $user->customerProfile->id,
                    'gateway_name' => $online ? 'cashfree' : 'cod',
                    'currency_code' => $calculation['currency_code'],
                    'currency_id' => $currency?->id,
                    'amount' => $calculation['total'],
                    'net_amount' => $calculation['total'],
                    'status' => 'pending',
                    'payment_context' => 'store_order',
                    'initiated_at' => now(),
                    'metadata' => ['method' => $method],
                ]);
                $order->update(['payment_reference' => $payment->reference_id]);

                $this->paymentHistory($payment, null, 'pending', $user->id, 'customer', $online
                    ? 'Online payment started.'
                    : 'Cash on Delivery selected; payment is collected on delivery.');

                $this->orderHistory($order, null, $order->status, $user->id, 'customer', $online
                    ? 'Order created. Waiting for online payment.'
                    : 'Order placed with Cash on Delivery.');

                $cart->update(['status' => 'converted']);
                $snapshot->update(['status' => 'completed', 'completed_at' => now()]);
                $created = true;

                return $order;
            });
        } catch (QueryException $exception) {
            // A concurrent request created the order for this snapshot first.
            $snapshot = CartCheckoutSnapshot::query()->where('checkout_token', $checkoutToken)->first();
            $order = $snapshot ? Order::query()->where('reference_id', $this->referenceFor($snapshot))->first() : null;
            if ($order) {
                return $order;
            }
            throw $exception;
        }

        // Cash on Delivery orders are confirmed now; online orders when the payment is verified (markPaid).
        if ($created && $order->payment_method === self::METHOD_COD) {
            TransactionalEmails::storeOrderConfirmed($order);
        }

        return $order;
    }

    /**
     * Start (or restart) a Cashfree payment for an order awaiting payment.
     * Each attempt is a new Cashfree order id: <order number>-<attempt>.
     */
    public function startOnlinePayment(Order $order, User $user, CashfreePaymentService $cashfree): Payment
    {
        $order = $this->expireIfOverdue($order);

        if ($order->payment_status === 'paid') {
            throw ValidationException::withMessages(['payment' => 'This order has already been paid.']);
        }
        if ($order->status !== 'awaiting_payment') {
            throw ValidationException::withMessages(['payment' => 'This order can no longer be paid online. Please place a new order.']);
        }

        $payment = DB::transaction(function () use ($order) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            $payment = Payment::query()
                ->where('payable_type', Order::class)
                ->where('payable_id', $locked->id)
                ->where('gateway_name', 'cashfree')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $attempt = (int) data_get($payment?->metadata, 'attempt', 0) + 1;
            $metadata = array_merge($payment?->metadata ?? [], [
                'method' => self::METHOD_ONLINE,
                'attempt' => $attempt,
                'gateway_order_id' => $locked->order_id . '-' . $attempt,
            ]);

            if (! $payment || in_array($payment->status, ['paid', 'refunded'], true)) {
                throw ValidationException::withMessages(['payment' => 'This order cannot be paid again.']);
            }

            $payment->update([
                'gateway_reference' => $metadata['gateway_order_id'],
                'status' => 'pending',
                'failure_reason' => null,
                'metadata' => $metadata,
            ]);

            return $payment;
        });

        $customerPhone = preg_replace('/\D/', '', (string) ($user->mobile ?: $order->addresses()->value('phone')));
        $customerPhone = strlen($customerPhone) > 10 ? substr($customerPhone, -10) : $customerPhone;

        $response = $cashfree->createOrder(
            $payment->gateway_reference,
            (float) $payment->amount,
            [
                'customer_id' => 'CUST-' . $user->id,
                'customer_name' => $user->profile?->display_name ?: $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $customerPhone ?: '9999999999',
            ],
            route('store.payment.return', ['order' => $order->order_id]),
            route('store.cashfree.webhook'),
        );

        $payment->update(['metadata' => array_merge($payment->metadata ?? [], [
            'payment_session_id' => $response['payment_session_id'],
            'cf_order_id' => $response['cf_order_id'] ?? null,
        ])]);

        return $payment->fresh();
    }

    /**
     * Verify the latest Cashfree attempt directly with Cashfree and update order, payment and stock.
     * Never trusts query strings or webhook bodies for the result.
     */
    public function syncCashfreePayment(Payment $payment, CashfreePaymentService $cashfree): Payment
    {
        $gatewayOrderId = (string) $payment->gateway_reference;
        if ($gatewayOrderId === '') {
            return $payment;
        }

        $remote = $cashfree->fetchOrder($gatewayOrderId);

        if (($remote['order_id'] ?? null) !== $gatewayOrderId) {
            throw new RuntimeException('Cashfree order ID mismatch.');
        }
        if (abs((float) ($remote['order_amount'] ?? 0) - (float) $payment->amount) > 0.009
            || strtoupper((string) ($remote['order_currency'] ?? '')) !== strtoupper((string) $payment->currency_code)) {
            throw new RuntimeException('Cashfree order amount or currency mismatch.');
        }

        $status = strtoupper((string) ($remote['order_status'] ?? ''));

        if ($status === 'PAID') {
            $attempts = $cashfree->fetchPayments($gatewayOrderId);
            $success = collect($attempts)->first(fn ($item) => ($item['payment_status'] ?? null) === 'SUCCESS'
                && abs((float) ($item['payment_amount'] ?? 0) - (float) $payment->amount) <= 0.009
                && strtoupper((string) ($item['payment_currency'] ?? '')) === strtoupper((string) $payment->currency_code));

            if (! $success) {
                throw new RuntimeException('No matching successful Cashfree payment was found.');
            }

            $this->markPaid($payment, (string) ($success['cf_payment_id'] ?? ''), $success);
        } elseif (in_array($status, ['EXPIRED', 'TERMINATED', 'TERMINATION_REQUESTED'], true)) {
            $this->markAttemptFailed($payment, 'Payment session ' . strtolower($status) . '.');
        } else {
            $attempts = $cashfree->fetchPayments($gatewayOrderId);
            $latest = collect($attempts)->sortByDesc(fn ($item) => $item['payment_time'] ?? '')->first();
            if ($latest && in_array($latest['payment_status'] ?? null, ['FAILED', 'USER_DROPPED', 'CANCELLED'], true)) {
                $this->markAttemptFailed($payment, (string) ($latest['payment_message'] ?? 'Payment was not completed.'));
            }
        }

        return $payment->fresh();
    }

    /** Idempotent: a second success callback for the same payment does nothing. */
    public function markPaid(Payment $payment, string $gatewayPaymentId, array $details = []): void
    {
        $paidOrderId = null;

        DB::transaction(function () use ($payment, $gatewayPaymentId, $details, &$paidOrderId) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($payment->payable_id);

            if ($payment->status === 'paid') {
                return;
            }

            $from = $payment->status;
            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'failure_reason' => null,
                'metadata' => array_merge($payment->metadata ?? [], [
                    'cf_payment_id' => $gatewayPaymentId ?: null,
                    'payment_group' => $details['payment_group'] ?? null,
                ]),
            ]);
            $this->paymentHistory($payment, $from, 'paid', null, 'gateway', 'Payment verified with Cashfree.');

            $lines = $order->items()->get()->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity, 'name' => $item->product_name])->all();
            $shortfalls = $this->inventory->commit($order, $lines, null);

            $fromStatus = $order->status;
            $wasCancelled = $fromStatus === 'cancelled';
            $order->update([
                'payment_status' => 'paid',
                'status' => $wasCancelled ? 'cancelled' : 'pending',
                'fulfillment_status' => $wasCancelled ? 'cancelled' : 'pending',
                'confirmed_at' => $order->confirmed_at ?? now(),
                'payment_due_at' => null,
                'admin_notes' => trim(($order->admin_notes ?? '') . ($shortfalls || $wasCancelled
                    ? "\nPayment received after the order " . ($wasCancelled ? 'was cancelled' : 'stock hold expired') . '. '
                        . ($shortfalls ? 'Short on stock: ' . implode(', ', $shortfalls) . '. ' : '') . 'Review and refund if needed.'
                    : '')) ?: null,
            ]);

            $this->orderHistory($order, $fromStatus, $order->status, null, 'gateway', 'Online payment received.');
            $paidOrderId = $order->id;
        });

        // Only the call that moved the payment to "paid" emails, so repeated callbacks send nothing.
        if ($paidOrderId && ($paidOrder = Order::query()->find($paidOrderId))) {
            TransactionalEmails::storeOrderConfirmed($paidOrder);
        }
    }

    /** A failed attempt keeps the order open (and stock held) until payment_due_at, so the customer can retry. */
    public function markAttemptFailed(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if (in_array($payment->status, ['paid', 'failed'], true)) {
                return;
            }

            $payment->update(['status' => 'failed', 'failed_at' => now(), 'failure_reason' => Str::limit($reason, 250)]);
            $this->paymentHistory($payment, 'pending', 'failed', null, 'gateway', $reason);
            Order::query()->whereKey($payment->payable_id)->where('payment_status', '!=', 'paid')->update(['payment_status' => 'failed']);
        });
    }

    /** Cancel an unpaid online order whose payment window has passed, releasing held stock. */
    public function expireIfOverdue(Order $order): Order
    {
        if ($order->status !== 'awaiting_payment' || ! $order->payment_due_at || $order->payment_due_at->isFuture()) {
            return $order;
        }

        return $this->cancelUnpaid($order, 'Payment was not completed in time. Reserved stock released.', 'Payment window expired.');
    }

    /** Close an unpaid online order (expired, or the customer chose to change it) and release held stock. */
    public function cancelUnpaid(Order $order, string $remarks, string $paymentReason, string $source = 'system'): Order
    {
        DB::transaction(function () use ($order, $remarks, $paymentReason, $source) {
            $locked = Order::query()->lockForUpdate()->find($order->id);
            if (! $locked || $locked->status !== 'awaiting_payment' || $locked->payment_status === 'paid') {
                return;
            }

            $this->inventory->release($locked, 'expired');
            $locked->update([
                'status' => 'cancelled',
                'fulfillment_status' => 'cancelled',
                'payment_status' => 'failed',
                'cancelled_at' => now(),
            ]);
            Payment::query()->where('payable_type', Order::class)->where('payable_id', $locked->id)
                ->whereNotIn('status', ['paid', 'refunded'])
                ->update(['status' => 'cancelled', 'cancelled_at' => now(), 'failure_reason' => $paymentReason]);
            $this->orderHistory($locked, 'awaiting_payment', 'cancelled', null, $source, $remarks);
        });

        return $order->fresh();
    }

    public function expireOverdueOrders(): int
    {
        $count = 0;
        Order::query()
            ->where('status', 'awaiting_payment')
            ->where('payment_due_at', '<=', now())
            ->orderBy('id')
            ->each(function (Order $order) use (&$count) {
                try {
                    if ($this->expireIfOverdue($order)->status === 'cancelled') {
                        $count++;
                    }
                } catch (\Throwable $exception) {
                    Log::error('Store order expiry failed', ['order' => $order->order_id, 'error' => $exception->getMessage()]);
                }
            });

        return $count;
    }

    /** Put an order's products back in the customer's cart (buy again / retry after a failed payment). */
    public function reorder(Order $order, User $user): array
    {
        $cart = Cart::query()->firstOrCreate(
            ['user_id' => $user->id, 'status' => 'active'],
            ['cart_token' => bin2hex(random_bytes(32)), 'currency_code' => $order->currency_code]
        );

        $added = [];
        $skipped = [];

        foreach ($order->items()->with(['product' => fn ($q) => $q->with(['prices' => fn ($p) => $p->where('active', true)->with('currency'), 'inventories'])])->get() as $item) {
            $product = $item->product;
            $price = $product && $product->active ? $this->pricing->activePrice($product) : null;
            $available = $product ? $this->inventory->available($product) : 0;

            if (! $price || ($available !== null && $available <= 0)) {
                $skipped[] = $item->product_name;
                continue;
            }

            $existing = $cart->items()->where('product_id', $product->id)->first();
            $quantity = min(
                ($existing?->quantity ?? 0) + (int) $item->quantity,
                $available ?? PHP_INT_MAX,
                $this->pricing->settings()->maxQuantityPerItem()
            );

            $cart->items()->updateOrCreate(['product_id' => $product->id], [
                'product_name' => $product->name,
                'sku' => $product->sku ?: (string) $product->id,
                'quantity' => $quantity,
                'unit_price' => $price->amount,
                'line_total' => round((float) $price->amount * $quantity, 2),
            ]);
            $added[] = $product->name;
        }

        return ['added' => $added, 'skipped' => $skipped];
    }

    private function referenceFor(CartCheckoutSnapshot $snapshot): string
    {
        return 'CHK-' . $snapshot->id;
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $number = 'PN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Order::withTrashed()->where('order_id', $number)->exists());

        return $number;
    }

    private function orderHistory(Order $order, ?string $from, string $to, ?int $userId, string $source, string $remarks): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'changed_by_user_id' => $userId,
            'from_status' => $from,
            'to_status' => $to,
            'source' => $source,
            'remarks' => $remarks,
            'changed_at' => now(),
        ]);
    }

    private function paymentHistory(Payment $payment, ?string $from, string $to, ?int $userId, string $source, string $remarks): void
    {
        PaymentStatusHistory::create([
            'payment_id' => $payment->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by_user_id' => $userId,
            'source' => $source,
            'remarks' => Str::limit($remarks, 250),
            'changed_at' => now(),
        ]);
    }
}
