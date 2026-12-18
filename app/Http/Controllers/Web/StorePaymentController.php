<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PayuPaymentService;
use App\Services\Store\StoreOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * PayU payment for Store orders, plus the order confirmation and payment-failed pages.
 * Results are always verified with PayU server to server; the browser return and the
 * webhook (both through PayuController) only tell us when to check.
 */
class StorePaymentController extends Controller
{
    public function __construct(private readonly StoreOrderService $orders)
    {
    }

    /** Start a new PayU attempt for the order and show the "Pay securely" page. */
    public function pay(Request $request, string $order, PayuPaymentService $payu): View|RedirectResponse
    {
        $order = $this->ownedOrder($request, $order);

        if ($order->payment_status === 'paid') {
            return redirect()->route('store.order.confirmation', $order->order_id);
        }

        try {
            $started = $this->orders->startOnlinePayment($order, $request->user()->loadMissing('profile'), $payu);
        } catch (ValidationException $exception) {
            return redirect()->route('store.payment.failed', $order->order_id)
                ->with('error', collect($exception->errors())->flatten()->first());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('store.payment.failed', $order->order_id)
                ->with('error', 'We could not reach the payment gateway. Please try again in a moment.');
        }

        return view('frontend.store.payment', [
            'order' => $order->fresh(['items', 'addresses']),
            'payuForm' => $started['form'],
            'currencySymbol' => '₹',
        ]);
    }

    /** Customer is back from PayU (redirected by PayuController::return). */
    public function paymentReturn(Request $request, string $order, PayuPaymentService $payu): RedirectResponse
    {
        $order = $this->ownedOrder($request, $order);
        $payment = $this->latestOnlinePayment($order);

        if ($payment && $payment->status !== 'paid') {
            try {
                $this->orders->syncPayuPayment($payment, $payu);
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

        $payment = $this->latestOnlinePayment($order);

        return view('frontend.store.order-failed', [
            'order' => $order->load(['items', 'addresses']),
            'reason' => session('error') ?: ($payment?->failure_reason),
            'canRetry' => $order->status === 'awaiting_payment',
        ]);
    }

    public function reorder(Request $request, string $order): RedirectResponse
    {
        $order = $this->ownedOrder($request, $order);

        // Changing an unpaid online order closes it first so its held stock is free again.
        if ($order->status === 'awaiting_payment' && $order->payment_status !== 'paid') {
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

    private function latestOnlinePayment(Order $order): ?Payment
    {
        return Payment::query()
            ->where('payable_type', Order::class)
            ->where('payable_id', $order->id)
            ->whereIn('gateway_name', StoreOrderService::ONLINE_GATEWAYS)
            ->latest('id')
            ->first();
    }
}
