<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\PayuPaymentService;
use App\Services\Payments\RazorpayPaymentService;
use App\Services\Store\StoreOrderService;
use App\Services\Store\StoreSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * PayU and Razorpay payments for Store orders, plus the order confirmation and payment-failed pages.
 * Results are always verified with the gateway server to server; the browser return and the
 * webhooks (PayuController, RazorpayWebhookController) only tell us when to check.
 */
class StorePaymentController extends Controller
{
    public function __construct(private readonly StoreOrderService $orders, private readonly StoreSettings $settings)
    {
    }

    /** Start a payment for the order and show the "Pay securely" page. ?method= switches to the other gateway. */
    public function pay(Request $request, string $order, PayuPaymentService $payu, RazorpayPaymentService $razorpay): View|RedirectResponse
    {
        $order = $this->ownedOrder($request, $order);

        if ($order->payment_status === 'paid') {
            return redirect()->route('store.order.confirmation', $order->order_id);
        }

        $method = $this->methodFor($order, (string) $request->query('method'));
        $user = $request->user()->loadMissing('profile');

        try {
            // A payment already made (or still being confirmed) must be found before a new one is offered.
            $order = $this->checkEarlierAttempt($order, $method, $payu);
            if ($order->payment_status === 'paid') {
                return redirect()->route('store.order.confirmation', $order->order_id);
            }
            if ($this->orders->isConfirming($this->orders->onlinePayment($order))) {
                return redirect()->route('store.payment.failed', $order->order_id);
            }

            $view = $method === StoreOrderService::METHOD_RAZORPAY
                ? ['razorpay' => $this->razorpayCheckout($order, $user, $razorpay)]
                : ['payuForm' => $this->orders->startOnlinePayment($order, $user, $payu)['form']];
        } catch (ValidationException $exception) {
            return redirect()->route('store.payment.failed', $order->order_id)
                ->with('error', collect($exception->errors())->flatten()->first());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('store.payment.failed', $order->order_id)
                ->with('error', 'We could not reach the payment gateway. Please try again in a moment.');
        }

        return view('frontend.store.payment', $view + [
            'order' => $order->fresh(['items', 'addresses']),
            'currencySymbol' => '₹',
        ]);
    }

    /**
     * Razorpay Checkout finished in the browser. The signature proves the payment belongs to this order;
     * whether the money was really taken is then read from Razorpay by paymentReturn().
     */
    public function verifyRazorpay(Request $request, string $order, PayuPaymentService $payu, RazorpayPaymentService $razorpay): RedirectResponse
    {
        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:64', 'regex:/^pay_[A-Za-z0-9]+$/'],
            'razorpay_order_id' => ['required', 'string', 'max:64', 'regex:/^order_[A-Za-z0-9]+$/'],
            'razorpay_signature' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
        ]);

        $owned = $this->ownedOrder($request, $order);
        $payment = $this->orders->onlinePayment($owned);

        if (! $payment
            || ! $this->orders->hasAttempt($payment, StoreOrderService::METHOD_RAZORPAY, $data['razorpay_order_id'])
            || ! $razorpay->verifyCheckoutSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            Log::warning('Razorpay checkout: signature check failed', ['order' => $owned->order_id]);

            return redirect()->route('store.payment.failed', $owned->order_id)
                ->with('error', 'We could not verify this payment. If money left your account, please contact support with your order number.');
        }

        $this->orders->rememberSignedPayment($payment, $data['razorpay_payment_id']);

        // Paid in one tab after switching to PayU in another: settle that attempt by its own id.
        if ($payment->gateway_reference !== $data['razorpay_order_id']) {
            try {
                $this->orders->syncRazorpayPayment($payment, $razorpay, $data['razorpay_order_id']);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $this->paymentReturn($request, $order, $payu, $razorpay);
    }

    /** Customer is back from the gateway: PayU through PayuController::return, Razorpay through verifyRazorpay(). */
    public function paymentReturn(Request $request, string $order, PayuPaymentService $payu, RazorpayPaymentService $razorpay): RedirectResponse
    {
        $order = $this->ownedOrder($request, $order);
        $payment = $this->orders->onlinePayment($order);

        if ($payment && ! in_array($payment->status, ['paid', 'refunded'], true)) {
            try {
                $payment->gateway_name === StoreOrderService::METHOD_RAZORPAY
                    ? $this->orders->syncRazorpayPayment($payment, $razorpay)
                    : $this->orders->syncPayuPayment($payment, $payu);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $order->refresh();

        if ($order->payment_status === 'paid') {
            return redirect()->route('store.order.confirmation', $order->order_id);
        }

        return redirect()->route('store.payment.failed', $order->order_id);
    }

    public function confirmation(Request $request, string $order): View|RedirectResponse
    {
        $order = $this->ownedOrder($request, $order);

        if ($order->status === 'awaiting_payment') {
            return redirect()->route('store.payment.failed', $order->order_id);
        }

        $request->session()->put('store_checkout.last_order', $order->order_id);

        return view('frontend.store.order-success', ['order' => $order->load(['items', 'addresses'])]);
    }

    public function failed(Request $request, string $order): View|RedirectResponse
    {
        $order = $this->orders->expireIfOverdue($this->ownedOrder($request, $order));

        if ($order->payment_status === 'paid') {
            return redirect()->route('store.order.confirmation', $order->order_id);
        }

        $payment = $this->orders->onlinePayment($order);
        $canRetry = $order->status === 'awaiting_payment';
        $current = $this->methodFor($order);

        return view('frontend.store.order-failed', [
            'order' => $order->load(['items', 'addresses']),
            'reason' => session('error') ?: ($payment?->failure_reason),
            'canRetry' => $canRetry,
            'confirming' => $canRetry && $this->orders->isConfirming($payment),
            'gateway' => StoreOrderService::gatewayName($payment?->gateway_name),
            'retryMethod' => $current,
            'otherMethods' => array_values(array_diff($this->settings->onlineMethods(), [$current])),
        ]);
    }

    public function reorder(Request $request, string $order): RedirectResponse
    {
        $order = $this->ownedOrder($request, $order);

        // Changing an unpaid online order closes it first so its held stock is free again.
        if ($order->status === 'awaiting_payment' && $order->payment_status !== 'paid') {
            try {
                $order = $this->orders->syncOpenAttempts($order);
            } catch (Throwable $exception) {
                report($exception);
            }
            if ($order->payment_status === 'paid') {
                return redirect()->route('store.order.confirmation', $order->order_id);
            }
            if ($this->orders->isConfirming($this->orders->onlinePayment($order))) {
                return redirect()->route('store.payment.failed', $order->order_id);
            }
            $order = $this->orders->cancelUnpaid($order, 'Customer chose to change the order before paying. Reserved stock released.', 'Cancelled by customer before payment.', 'customer');
        }

        $result = $this->orders->reorder($order, $request->user());

        $message = $result['added']
            ? 'Added to your cart: ' . implode(', ', $result['added']) . '.'
            : 'None of these products are available right now.';
        if ($result['skipped']) {
            $message .= ' Not available: ' . implode(', ', $result['skipped']) . '.';
        }

        return redirect()->route('store.cart')->with($result['added'] ? 'success' : 'error', $message);
    }

    private function ownedOrder(Request $request, string $orderNumber): Order
    {
        $profileId = $request->user()->customerProfile?->id;
        abort_unless($profileId, 404);

        return Order::query()
            ->where('order_id', $orderNumber)
            ->where('customer_profile_id', $profileId)
            ->firstOrFail();
    }

    /** The gateway to use: the one asked for, else the order's own, else whichever is switched on. */
    private function methodFor(Order $order, string $wanted = ''): string
    {
        $enabled = $this->settings->onlineMethods();

        foreach ([$wanted, $order->payment_method] as $method) {
            if (in_array($method, $enabled, true)) {
                return $method;
            }
        }

        return $enabled[0] ?? StoreOrderService::METHOD_PAYU;
    }

    private function checkEarlierAttempt(Order $order, string $method, PayuPaymentService $payu): Order
    {
        $payment = $this->orders->onlinePayment($order);

        try {
            if ($payment?->gateway_name === StoreOrderService::METHOD_PAYU && $method !== StoreOrderService::METHOD_PAYU && PayuPaymentService::configured()) {
                $this->orders->syncPayuPayment($payment, $payu);
            }

            return $this->orders->syncOpenAttempts($order);
        } catch (Throwable $exception) {
            // The other gateway is not answering; that must not stop the customer from paying.
            report($exception);

            return $order->fresh();
        }
    }

    /** Options for Razorpay's checkout window. Nothing here is secret: the key id is public. */
    private function razorpayCheckout(Order $order, User $user, RazorpayPaymentService $razorpay): array
    {
        $payment = $this->orders->startRazorpayPayment($order, $razorpay);
        $phone = substr(preg_replace('/\D/', '', (string) ($user->mobile ?: $order->addresses()->value('phone'))), -10);
        $logo = asset('images/favicon-192.png');

        return array_filter([
            'key' => $razorpay->keyId(),
            'order_id' => $payment->gateway_reference,
            'amount' => RazorpayPaymentService::toPaise((float) $payment->amount),
            'currency' => $payment->currency_code,
            'name' => 'PoojaGo',
            'description' => 'Store order ' . $order->order_id,
            'image' => str_starts_with($logo, 'https://') ? $logo : null,
            'prefill' => array_filter([
                'name' => $user->profile?->display_name ?: $user->name,
                'email' => $user->email,
                'contact' => strlen($phone) === 10 ? '+91' . $phone : null,
            ]),
            'theme' => ['color' => '#6b1a12'],
            // Close the window when the held items are released.
            'timeout' => $order->payment_due_at ? max(60, (int) now()->diffInSeconds($order->payment_due_at)) : null,
        ]);
    }
}
