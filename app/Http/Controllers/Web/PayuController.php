<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Models\DonationPayment;
use App\Models\Order;
use App\Models\PriestBookingPayment;
use App\Services\Booking\PoojaBookingPayments;
use App\Services\Donation\DonationPaymentService;
use App\Services\Donation\DonationReceiptAccess;
use App\Services\Payments\PayuPaymentService;
use App\Services\Priests\PriestBookingPayments;
use App\Services\Store\StoreOrderService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The two addresses PayU talks to, shared by every kind of payment on the site:
 *  - return(): PayU's surl/furl. The browser POSTs the result here from payu.in.
 *  - webhook(): PayU's server-to-server notification (set in the PayU dashboard).
 *
 * Neither trusts the posted status: a valid PayU hash only tells us the post is genuine, and the
 * payment is then re-verified with PayU's verify_payment API by the module's own sync, which is
 * idempotent (a paid payment is never processed twice, so emails go out once).
 * Both run without the session (see routes/booking.php); return() hands the browser on to the
 * module's own GET return page, which has the session and shows the result.
 */
class PayuController extends Controller
{
    private const MODULES = ['pooja', 'priest', 'store', 'donation'];

    public function return(Request $request, PayuPaymentService $payu): RedirectResponse
    {
        $data = $this->payload($request);
        $txnid = (string) ($data['txnid'] ?? '');
        $hashValid = $payu->verifyResponseHash($data);

        if (! $hashValid) {
            Log::warning('PayU return: hash check failed', ['txnid' => $txnid, 'status' => $data['status'] ?? null]);
        }

        [$module, $payment] = $this->find($txnid, (string) ($data['udf1'] ?? ''));

        if (! $payment) {
            return redirect()->route('home', status: 303);
        }

        // Record the result now, so it is saved even if the browser never reaches the next page.
        if ($hashValid) {
            try {
                $this->settle($module, $payment, $txnid);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->to($this->returnUrl($module, $payment, $hashValid), 303);
    }

    public function webhook(Request $request, PayuPaymentService $payu): JsonResponse
    {
        $data = $this->payload($request);
        $txnid = (string) ($data['txnid'] ?? '');

        if (! $payu->verifyResponseHash($data)) {
            Log::warning('PayU webhook: hash check failed', ['txnid' => $txnid]);

            return response()->json(['success' => false, 'message' => 'Invalid hash.'], 401);
        }

        [$module, $payment] = $this->find($txnid, (string) ($data['udf1'] ?? ''));

        if (! $payment) {
            // Not one of ours (or an old attempt); acknowledge so PayU stops retrying.
            return response()->json(['success' => true, 'message' => 'Ignored.']);
        }

        try {
            $this->settle($module, $payment, $txnid);
        } catch (Throwable $exception) {
            Log::error('PayU webhook failed', ['txnid' => $txnid, 'module' => $module, 'error' => $exception->getMessage()]);

            // A 5xx makes PayU retry later.
            return response()->json(['success' => false, 'message' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['success' => true]);
    }

    /** PayU posts form fields; some webhook set-ups send JSON. */
    private function payload(Request $request): array
    {
        $data = $request->post();

        if (! $data && str_contains((string) $request->header('Content-Type'), 'json')) {
            $data = (array) json_decode($request->getContent(), true);
        }

        return array_map(fn ($value) => is_scalar($value) ? (string) $value : '', (array) $data);
    }

    /**
     * Find the local payment for a PayU transaction id. udf1 (the module) is only a hint for which
     * table to look in first; the txnid is always matched against our own PayU rows.
     *
     * @return array{0: ?string, 1: ?Model}
     */
    private function find(string $txnid, string $hint): array
    {
        if ($txnid === '' || strlen($txnid) > PayuPaymentService::MAX_TXNID_LENGTH) {
            return [null, null];
        }

        $order = in_array($hint, self::MODULES, true)
            ? array_values(array_unique([$hint, ...self::MODULES]))
            : self::MODULES;

        foreach ($order as $module) {
            $payment = match ($module) {
                'pooja' => BookingPayment::query()->where('gateway', 'payu')->where('gateway_order_id', $txnid)->first(),
                'priest' => PriestBookingPayment::query()->where('gateway', 'payu')->where('gateway_order_id', $txnid)->first(),
                'donation' => DonationPayment::query()->where('gateway', 'payu')->where('gateway_order_id', $txnid)->first(),
                'store' => app(StoreOrderService::class)->findPayuPayment($txnid),
            };

            if ($payment) {
                return [$module, $payment];
            }
        }

        return [null, null];
    }

    private function settle(string $module, Model $payment, string $txnid): void
    {
        match ($module) {
            'pooja' => app(PoojaBookingPayments::class)->sync($payment),
            'priest' => app(PriestBookingPayments::class)->sync($payment),
            'donation' => app(DonationPaymentService::class)->sync($payment),
            'store' => app(StoreOrderService::class)->syncPayuPayment($payment, app(PayuPaymentService::class), $txnid),
        };
    }

    private function returnUrl(string $module, Model $payment, bool $hashValid): string
    {
        return match ($module) {
            'pooja' => route('pooja.booking.payment.return', ['order_id' => $payment->gateway_order_id]),
            'priest' => route('priest.booking.payment.return', ['order_id' => $payment->gateway_order_id]),
            // The donor may come back without their session, so a genuine return carries a one-time key to the receipt.
            'donation' => route('donation.payment.return', array_filter([
                'order_id' => $payment->gateway_order_id,
                'receipt' => $hashValid ? app(DonationReceiptAccess::class)->returnToken($payment) : null,
            ])),
            'store' => route('store.payment.return', ['order' => Order::query()->whereKey($payment->payable_id)->value('order_id')]),
        };
    }
}
