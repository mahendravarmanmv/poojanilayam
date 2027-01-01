<?php

namespace App\Services\Donation;

use App\Models\Donation;
use App\Models\DonationPayment;
use App\Services\Account\CustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

/**
 * Who may see a donation receipt (name, amount, message, PAN). The page address can be shared, so the
 * reference alone is not enough. The receipt opens for:
 *  - the signed-in customer who has the donation in My Donations,
 *  - the browser the donation was made in (remembered in the session),
 *  - the browser PayU sends back with a valid hash, even if its session was lost: a token that works once,
 *  - the signed link in the donor's receipt email.
 */
class DonationReceiptAccess
{
    private const SESSION_KEY = 'donation_receipts';

    private const CACHE_PREFIX = 'donation-return:';

    public function allows(Request $request, Donation $donation): bool
    {
        return in_array((int) $donation->id, (array) $request->session()->get(self::SESSION_KEY, []), true)
            || ($request->user() && app(CustomerAccount::class)->donationsQuery()->whereKey($donation->id)->exists());
    }

    public function remember(Request $request, Donation $donation): void
    {
        $ids = array_diff((array) $request->session()->get(self::SESSION_KEY, []), [(int) $donation->id]);

        $request->session()->put(self::SESSION_KEY, array_slice([...$ids, (int) $donation->id], -20));
    }

    /**
     * For the address the browser is sent to after PayU's hash was checked. Given once per payment and only for a
     * recent one, so sending the same PayU result again opens nothing. Without it the donor's session still counts.
     */
    public function returnToken(DonationPayment $payment): ?string
    {
        try {
            if (! $payment->created_at?->isAfter(now()->subHours(6))
                || ! Cache::add(self::CACHE_PREFIX . 'given:' . $payment->id, true, now()->addDay())) {
                return null;
            }

            $token = Str::random(40);
            Cache::put(self::tokenKey($token), (int) $payment->id, now()->addMinutes(5));

            return $token;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /** True once, for the payment the token was given for. */
    public function redeem(mixed $token, DonationPayment $payment): bool
    {
        if (! is_string($token) || strlen($token) !== 40) {
            return false;
        }

        try {
            $key = self::tokenKey($token);

            // add() lets only one of two simultaneous requests through.
            return Cache::get($key) === (int) $payment->id
                && Cache::add($key . ':used', true, now()->addMinutes(10))
                && Cache::forget($key);
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /** The link in the receipt email. It has no end date: a receipt is kept for years. */
    public static function emailUrl(Donation $donation): string
    {
        return url(URL::signedRoute('donation.success', ['reference' => $donation->reference_id], absolute: false));
    }

    /** Only our two values are checked, so anything an email program adds to the link does no harm. */
    public function hasEmailSignature(Request $request): bool
    {
        $values = $request->only(['reference', 'signature']);

        return is_string($values['signature'] ?? null)
            && URL::hasValidRelativeSignature(Request::create($request->getPathInfo(), 'GET', $values));
    }

    private static function tokenKey(string $token): string
    {
        return self::CACHE_PREFIX . hash('sha256', $token);
    }
}
