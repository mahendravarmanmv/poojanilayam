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
use App\Services\Payments\PayuPaymentService;
use App\Services\Payments\RazorpayPaymentService;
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
    public const METHOD_PAYU = 'payu';
    public const METHOD_RAZORPAY = 'razorpay';

    /** Online methods a customer can choose; the method name is also the payment's gateway_name. */
    public const ONLINE_METHODS = [self::METHOD_PAYU, self::METHOD_RAZORPAY];

    /** Every online gateway an order may carry ('cashfree' only on old orders). */
    public const ONLINE_GATEWAYS = ['payu', 'razorpay', 'cashfree'];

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

        if (! in_array($method, [self::METHOD_COD, ...self::ONLINE_METHODS], true)) {
            throw ValidationException::withMessages(['payment_method' => 'Please choose a payment method.']);
        }
        if ($method === self::METHOD_COD && ! $settings->codEnabled()) {
            throw ValidationException::withMessages(['payment_method' => 'Cash on Delivery is not available right now.']);
        }
        if ($method !== self::METHOD_COD && ! $settings->onlineMethodEnabled($method)) {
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
                    ->whereIn('status', Cart::OPEN_STATUSES)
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
                $online = $method !== self::METHOD_COD;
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
                    'gateway_name' => $method,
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
     * Start (or restart) a PayU payment for an order awaiting payment.
     * Each attempt is a new PayU transaction id: <order number>-<attempt>.
     *
     * @return array{payment: Payment, form: array{action: string, fields: array<string, string>}}
     */
    public function startOnlinePayment(Order $order, User $user, PayuPaymentService $payu): array
    {
        $order = $this->ensurePayable($order);
        $payment = $this->startAttempt($order, self::METHOD_PAYU, fn (int $attempt) => $order->order_id . '-' . $attempt);

        $form = $payu->checkoutForm(
            (string) $payment->gateway_reference,
            (float) $payment->amount,
            'Pooja Go store order ' . $order->order_id,
            [
                'name' => $user->profile?->display_name ?: $user->name,
                'email' => $user->email,
                'phone' => $user->mobile ?: $order->addresses()->value('phone'),
            ],
            'store'
        );

        return ['payment' => $payment->fresh(), 'form' => $form];
    }

    /**
     * Start (or continue) a Razorpay payment. One Razorpay order takes any number of tries but only one
     * successful payment, so it is used again on a refresh or retry instead of opening a second one.
     */
    public function startRazorpayPayment(Order $order, RazorpayPaymentService $razorpay): Payment
    {
        $order = $this->ensurePayable($order);
        $payment = $this->onlinePayment($order);

        if ($payment?->gateway_name === self::METHOD_RAZORPAY && $payment->gateway_reference && in_array($payment->status, ['pending', 'failed'], true)) {
            $payment->update(['status' => 'pending', 'failure_reason' => null]);

            return $payment;
        }

        $razorpayOrderId = $razorpay->createOrder(
            $order->order_id . '-' . strtolower(Str::random(6)),
            (float) $order->total_amount,
            $order->currency_code,
            ['store_order' => $order->order_id],
            $this->pricing->settings()->paymentWindowMinutes(),
        );

        return $this->startAttempt($order, self::METHOD_RAZORPAY, fn () => $razorpayOrderId);
    }

    private function ensurePayable(Order $order): Order
    {
        $order = $this->expireIfOverdue($order);

        if ($order->payment_status === 'paid') {
            throw ValidationException::withMessages(['payment' => 'This order has already been paid.']);
        }
        if ($order->status !== 'awaiting_payment') {
            throw ValidationException::withMessages(['payment' => 'This order can no longer be paid online. Please place a new order.']);
        }

        return $order;
    }

    /** The order's online payment row. An order has one; it moves between gateways when the customer switches. */
    public function onlinePayment(Order $order): ?Payment
    {
        return Payment::query()
            ->where('payable_type', Order::class)
            ->where('payable_id', $order->id)
            ->whereIn('gateway_name', self::ONLINE_GATEWAYS)
            ->latest('id')
            ->first();
    }

    /**
     * Point the order's payment at a new attempt. Earlier attempts stay listed in metadata.attempts, so
     * money that arrives late on one of them is still recognised.
     *
     * @param  \Closure(int): string  $reference  gives the gateway's id for this attempt number
     */
    private function startAttempt(Order $order, string $gateway, \Closure $reference): Payment
    {
        return DB::transaction(function () use ($order, $gateway, $reference) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $this->onlinePayment($locked);
            $payment = $payment ? Payment::query()->lockForUpdate()->find($payment->id) : null;

            if (! $payment || $locked->status !== 'awaiting_payment' || in_array($payment->status, ['paid', 'refunded'], true)) {
                throw ValidationException::withMessages(['payment' => 'This order cannot be paid again.']);
            }

            $attempt = (int) data_get($payment->metadata, 'attempt', 0) + 1;
            $id = $reference($attempt);
            $attempts = (array) data_get($payment->metadata, 'attempts', []);
            if (! $attempts && $payment->gateway_reference) {
                $attempts[] = ['gateway' => $payment->gateway_name, 'reference' => $payment->gateway_reference]; // started before attempts were listed
            }

            $payment->update([
                'gateway_name' => $gateway,
                'gateway_reference' => $id,
                'status' => 'pending',
                'failure_reason' => null,
                'metadata' => array_merge($payment->metadata ?? [], [
                    'method' => $gateway,
                    'attempt' => $attempt,
                    'gateway_order_id' => $id,
                    'attempts' => [...$attempts, ['gateway' => $gateway, 'reference' => $id]],
                ]),
            ]);
            $locked->update(['payment_method' => $gateway]);

            return $payment;
        });
    }

    /** True when this gateway id belongs to one of the payment's attempts, the current one included. */
    public function hasAttempt(Payment $payment, string $gateway, string $reference): bool
    {
        return ($payment->gateway_name === $gateway && $payment->gateway_reference === $reference)
            || collect(data_get($payment->metadata, 'attempts', []))
                ->contains(fn ($a) => ($a['gateway'] ?? null) === $gateway && ($a['reference'] ?? null) === $reference);
    }

    /** The payment for a PayU transaction id (<order number>-<attempt>), also when a newer attempt has started. */
    public function findPayuPayment(string $txnid): ?Payment
    {
        $payment = Payment::query()
            ->where('gateway_name', self::METHOD_PAYU)
            ->where('gateway_reference', $txnid)
            ->where('payable_type', Order::class)
            ->first();

        return $payment ?? $this->paymentWithAttempt(Str::beforeLast($txnid, '-'), self::METHOD_PAYU, $txnid);
    }

    /** The payment for a Razorpay order id, also when the customer has switched to another gateway since. */
    public function findRazorpayPayment(string $razorpayOrderId, RazorpayPaymentService $razorpay): ?Payment
    {
        $payment = Payment::query()
            ->where('gateway_name', self::METHOD_RAZORPAY)
            ->where('gateway_reference', $razorpayOrderId)
            ->where('payable_type', Order::class)
            ->first();
        if ($payment) {
            return $payment;
        }

        $orderNumber = $razorpay->orderNotes($razorpayOrderId)['store_order'] ?? null;

        return is_string($orderNumber) ? $this->paymentWithAttempt($orderNumber, self::METHOD_RAZORPAY, $razorpayOrderId) : null;
    }

    private function paymentWithAttempt(string $orderNumber, string $gateway, string $reference): ?Payment
    {
        $order = Order::query()->where('order_id', $orderNumber)->first();
        $payment = $order ? $this->onlinePayment($order) : null;

        return $payment && $this->hasAttempt($payment, $gateway, $reference) ? $payment : null;
    }

    /**
     * Verify a PayU attempt (the latest one unless $txnid is given) directly with PayU and update order,
     * payment and stock. Never trusts query strings or posted bodies for the result.
     */
    public function syncPayuPayment(Payment $payment, PayuPaymentService $payu, ?string $txnid = null): Payment
    {
        $current = $payment->gateway_name === self::METHOD_PAYU ? (string) $payment->gateway_reference : '';
        $txnid ??= $current;
        if ($txnid === '' || ($txnid === $current && in_array($payment->status, ['paid', 'refunded'], true))) {
            return $payment;
        }

        $verified = $payu->verifyPayment($txnid);

        if ($verified['status'] === 'success') {
            if (! PayuPaymentService::isPaid($verified, (float) $payment->amount)) {
                throw new RuntimeException('PayU amount mismatch for ' . $txnid . '.');
            }

            $this->markPaid($payment, $verified['mihpayid'], ['payment_group' => $verified['mode'], 'gateway' => self::METHOD_PAYU, 'reference' => $txnid]);
        } elseif ($verified['status'] === 'failure' && $txnid === $current) {
            $this->markAttemptFailed($payment, $verified['message'] ?: 'Payment was not completed.');
        }

        return $payment->fresh();
    }

    /**
     * Read a Razorpay order (the latest one unless $razorpayOrderId is given) from Razorpay and bring order,
     * payment, stock and refunds in step with it. Safe to call any number of times.
     */
    public function syncRazorpayPayment(Payment $payment, RazorpayPaymentService $razorpay, ?string $razorpayOrderId = null): Payment
    {
        $current = $payment->gateway_name === self::METHOD_RAZORPAY ? (string) $payment->gateway_reference : '';
        $razorpayOrderId ??= $current;
        if ($razorpayOrderId === '') {
            return $payment;
        }

        $verified = $razorpay->verifyOrder($razorpayOrderId);

        if ($verified['status'] === 'success') {
            if (! RazorpayPaymentService::isPaid($verified, (float) $payment->amount, $payment->currency_code)) {
                throw new RuntimeException('Razorpay amount mismatch for ' . $razorpayOrderId . '.');
            }

            $this->markPaid($payment, $verified['payment_id'], ['payment_group' => $verified['mode'], 'gateway' => self::METHOD_RAZORPAY, 'reference' => $razorpayOrderId]);
            if ($verified['refunded'] > 0) {
                $this->recordRefund($payment, $verified['payment_id'], $verified['refunded'] / 100, $verified['refunded'] >= $verified['amount']);
            }
        } elseif ($verified['status'] === 'failure' && $razorpayOrderId === $current) {
            $this->markAttemptFailed($payment, $verified['message'] ?: 'Payment was not completed.');
        }

        return $payment->fresh();
    }

    /**
     * Before an unpaid order is closed or moved to another gateway: ask about the attempts already made, in
     * case one was paid without the customer coming back to the site.
     */
    public function syncOpenAttempts(Order $order): Order
    {
        $payment = $this->onlinePayment($order);
        $attempts = collect(data_get($payment?->metadata, 'attempts', []))->where('gateway', self::METHOD_RAZORPAY);

        if (RazorpayPaymentService::configured()) {
            foreach ($attempts as $attempt) {
                $payment = $this->syncRazorpayPayment($payment, app(RazorpayPaymentService::class), $attempt['reference']);
            }
        }

        return $order->fresh();
    }

    /** Checkout gave us a payment id with a valid Razorpay signature: remember it until Razorpay confirms the money. */
    public function rememberSignedPayment(Payment $payment, string $razorpayPaymentId): void
    {
        DB::transaction(function () use ($payment, $razorpayPaymentId) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $locked->update(['metadata' => array_merge($locked->metadata ?? [], ['signed_payment_id' => $razorpayPaymentId])]);
        });
    }

    /** The customer has paid by Razorpay's word, but the money is not confirmed yet: they must not pay again. */
    public function isConfirming(?Payment $payment): bool
    {
        return $payment?->status === 'pending'
            && $payment->gateway_name === self::METHOD_RAZORPAY
            && filled(data_get($payment->metadata, 'signed_payment_id'));
    }

    /**
     * Idempotent: a second success callback for the same payment does nothing. A different successful
     * payment for an order that is already paid is written down for the team to refund.
     */
    public function markPaid(Payment $payment, string $gatewayPaymentId, array $details = []): void
    {
        $paidOrderId = null;

        DB::transaction(function () use ($payment, $gatewayPaymentId, $details, &$paidOrderId) {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->payable_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (in_array($payment->status, ['paid', 'refunded'], true)) {
                $this->recordSecondPayment($payment, $order, $gatewayPaymentId, $details);

                return;
            }

            $from = $payment->status;
            $gateway = $details['gateway'] ?? $payment->gateway_name;
            $payment->update([
                'gateway_name' => $gateway,
                'gateway_reference' => $details['reference'] ?? $payment->gateway_reference,
                'status' => 'paid',
                'paid_at' => now(),
                'failure_reason' => null,
                'metadata' => array_merge($payment->metadata ?? [], [
                    'gateway_payment_id' => $gatewayPaymentId ?: null,
                    'payment_group' => $details['payment_group'] ?? null,
                ]),
            ]);
            $this->paymentHistory($payment, $from, 'paid', null, 'gateway', 'Payment verified with ' . self::gatewayName($gateway) . '.');

            $lines = $order->items()->get()->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity, 'name' => $item->product_name])->all();
            $shortfalls = $this->inventory->commit($order, $lines, null);

            $fromStatus = $order->status;
            $wasCancelled = $fromStatus === 'cancelled';
            $order->update([
                'payment_method' => $gateway,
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

    /** Called inside markPaid's transaction, with both rows locked. */
    private function recordSecondPayment(Payment $payment, Order $order, string $gatewayPaymentId, array $details): void
    {
        $metadata = $payment->metadata ?? [];
        $known = (string) ($metadata['gateway_payment_id'] ?? '');
        if ($gatewayPaymentId === '' || $known === '' || $known === $gatewayPaymentId || isset($metadata['second_payments'][$gatewayPaymentId])) {
            return;
        }

        $gateway = self::gatewayName($details['gateway'] ?? $payment->gateway_name);
        $metadata['second_payments'][$gatewayPaymentId] = ['gateway' => $details['gateway'] ?? $payment->gateway_name, 'refunded' => false];
        $payment->update(['metadata' => $metadata]);

        $note = 'The customer paid twice. Refund ₹' . number_format((float) $payment->amount, 2) . ' from the ' . $gateway . ' dashboard, payment ' . $gatewayPaymentId . '.';
        $order->update(['admin_notes' => trim(($order->admin_notes ?? '') . "\n" . $note)]);
        $this->orderHistory($order, $order->status, $order->status, null, 'gateway', $note);
        Log::warning('Store order paid twice', ['order' => $order->order_id, 'gateway' => $gateway]);
    }

    /** A refund made in the Razorpay dashboard. $amount is the total refunded so far for this payment. */
    private function recordRefund(Payment $payment, string $gatewayPaymentId, float $amount, bool $full): void
    {
        DB::transaction(function () use ($payment, $gatewayPaymentId, $amount, $full) {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->payable_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $metadata = $payment->metadata ?? [];

            // The extra payment of an order paid twice: the order itself stays paid.
            if (isset($metadata['second_payments'][$gatewayPaymentId])) {
                if ($full && ! $metadata['second_payments'][$gatewayPaymentId]['refunded']) {
                    $metadata['second_payments'][$gatewayPaymentId]['refunded'] = true;
                    $payment->update(['metadata' => $metadata]);
                    $note = 'The second payment ' . $gatewayPaymentId . ' has been refunded.';
                    $order->update(['admin_notes' => trim(($order->admin_notes ?? '') . "\n" . $note)]);
                    $this->orderHistory($order, $order->status, $order->status, null, 'gateway', $note);
                }

                return;
            }

            if (($metadata['gateway_payment_id'] ?? null) !== $gatewayPaymentId || (float) ($metadata['refunded_amount'] ?? 0) >= $amount) {
                return;
            }

            $from = $payment->status;
            $payment->update([
                'status' => $full ? 'refunded' : $from,
                'refunded_at' => $full ? now() : $payment->refunded_at,
                'metadata' => array_merge($metadata, ['refunded_amount' => $amount]),
            ]);
            if ($full) {
                $order->update(['payment_status' => 'refunded']);
            }

            $note = 'Refund of ₹' . number_format($amount, 2) . ($full ? '' : ' in total (part of the payment)') . ' made in Razorpay.';
            $this->paymentHistory($payment, $from, $payment->status, null, 'gateway', $note);
            $this->orderHistory($order, $order->status, $order->status, null, 'gateway', $note);
        });
    }

    public static function gatewayName(?string $gateway): string
    {
        return match ($gateway) {
            'razorpay' => 'Razorpay',
            'cashfree' => 'Cashfree',
            default => 'PayU',
        };
    }

    /** A failed attempt keeps the order open (and stock held) until payment_due_at, so the customer can retry. */
    public function markAttemptFailed(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            Order::query()->lockForUpdate()->findOrFail($payment->payable_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'pending') {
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

        try {
            $order = $this->syncOpenAttempts($order);
        } catch (\Throwable $exception) {
            // Razorpay did not answer: keep the hold and ask again soon, but not for ever. Money that is
            // confirmed after the order is closed is still recorded, with a note for the team.
            report($exception);
            if ($order->payment_due_at->gt(now()->subHours(2))) {
                return $order;
            }
        }
        if ($order->status !== 'awaiting_payment') {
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
