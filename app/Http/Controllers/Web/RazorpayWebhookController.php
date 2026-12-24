<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Payments\RazorpayPaymentService;
use App\Services\Store\StoreOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Razorpay's server-to-server notifications (set in the Razorpay dashboard).
 *
 * The event only tells us which order to look at: the signature proves it came from Razorpay, and the
 * state is then read again from Razorpay's API. So repeated, late or out-of-order events are harmless.
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayPaymentService $razorpay, StoreOrderService $orders): JsonResponse
    {
        if (! $razorpay->verifyWebhookSignature($request->getContent(), (string) $request->header('X-Razorpay-Signature'))) {
            Log::warning('Razorpay webhook: signature check failed');

            return response()->json(['success' => false, 'message' => 'Invalid signature.'], 401);
        }

        $event = (array) json_decode($request->getContent(), true);
        $name = (string) ($event['event'] ?? '');
        $razorpayOrderId = data_get($event, 'payload.payment.entity.order_id') ?: data_get($event, 'payload.order.entity.id');

        // The Razorpay account may also be used for payment links and other products: those are not ours.
        if (! preg_match('/^(payment\.(authorized|captured|failed)|order\.paid|refund\.\w+)$/', $name)
            || ! is_string($razorpayOrderId) || ! preg_match('/^order_[A-Za-z0-9]+$/', $razorpayOrderId)) {
            return response()->json(['success' => true, 'message' => 'Ignored.']);
        }

        try {
            $payment = $orders->findRazorpayPayment($razorpayOrderId, $razorpay);
            if (! $payment) {
                return response()->json(['success' => true, 'message' => 'Ignored.']);
            }

            $orders->syncRazorpayPayment($payment, $razorpay, $razorpayOrderId);
        } catch (Throwable $exception) {
            Log::error('Razorpay webhook failed', ['order' => $razorpayOrderId, 'event' => $name, 'error' => $exception->getMessage()]);

            // A 5xx makes Razorpay send the event again later.
            return response()->json(['success' => false, 'message' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['success' => true]);
    }
}
