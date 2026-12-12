<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\DonationCampaign;
use App\Models\DonationPayment;
use App\Models\DonationType;
use App\Services\CashfreePaymentService;
use App\Services\Donation\DonationPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DonationController extends Controller
{
    private const SUGGESTED_AMOUNTS = [501, 1001, 2501, 5001];

    private const MIN_AMOUNT = 1;

    private const MAX_AMOUNT = 1000000;

    public function index(): View
    {
        $campaigns = $this->publicCampaignQuery(now())
            ->with('donationType:id,name,slug')
            ->orderByDesc('featured')
            ->orderBy('name')
            ->get();

        return view('frontend.donations.index', [
            'donationTypes' => $this->activeTypes(),
            'campaigns' => $campaigns,
            'suggestedAmounts' => self::SUGGESTED_AMOUNTS,
            'minAmount' => self::MIN_AMOUNT,
            'maxAmount' => self::MAX_AMOUNT,
        ]);
    }

    public function show(string $slug): View
    {
        $campaign = $this->publicCampaignQuery(now())
            ->with('donationType:id,name,slug')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('frontend.donations.show', [
            'campaign' => $campaign,
            'suggestedAmounts' => collect(self::SUGGESTED_AMOUNTS),
        ]);
    }

    public function donate(Request $request): View
    {
        $donationTypes = $this->activeTypes();

        $selectedCampaign = null;
        if ($campaignSlug = $request->query('campaign')) {
            $selectedCampaign = $this->publicCampaignQuery(now())
                ->with('donationType:id,name,slug')
                ->where('slug', $campaignSlug)
                ->first();
            abort_unless($selectedCampaign, 404);
        }

        $selectedTypeId = (int) ($selectedCampaign?->donation_type_id ?? $request->query('donation_type_id'));
        if (! $donationTypes->contains(fn ($type) => $type['id'] === $selectedTypeId)) {
            $selectedTypeId = $donationTypes->count() === 1 ? $donationTypes->first()['id'] : null;
        }

        $queryAmount = $request->query('amount', 1001);
        $selectedAmount = is_numeric($queryAmount)
            && (float) $queryAmount >= self::MIN_AMOUNT
            && (float) $queryAmount <= self::MAX_AMOUNT
                ? (int) round((float) $queryAmount)
                : 1001;

        $user = $request->user();

        return view('frontend.donations.donate', [
            'donationTypes' => $donationTypes,
            'suggestedAmounts' => self::SUGGESTED_AMOUNTS,
            'selectedCampaign' => $selectedCampaign,
            'selectedDonationTypeId' => $selectedTypeId,
            'selectedAmount' => $selectedAmount,
            'minAmount' => self::MIN_AMOUNT,
            'maxAmount' => self::MAX_AMOUNT,
            'prefill' => [
                'name' => old('donor_name', $user?->name),
                'email' => old('donor_email', $user?->email),
                'mobile' => old('donor_mobile', $user?->mobile),
            ],
        ]);
    }

    public function store(Request $request, CashfreePaymentService $cashfree): JsonResponse
    {
        if (! $request->has('donor_message') && $request->has('message')) {
            $request->merge(['donor_message' => $request->input('message')]);
        }

        $request->merge([
            'pan' => $request->filled('pan') ? Str::upper(trim((string) $request->input('pan'))) : null,
            'donor_mobile' => preg_replace('/\D+/', '', (string) $request->input('donor_mobile')),
        ]);

        $validated = $request->validate([
            'donation_type_id' => ['required', 'integer', 'exists:donation_types,id'],
            'donation_campaign_id' => ['nullable', 'integer', 'exists:donation_campaigns,id'],
            'amount' => ['required', 'numeric', 'min:' . self::MIN_AMOUNT, 'max:' . self::MAX_AMOUNT],
            'donor_name' => ['required', 'string', 'max:191'],
            'donor_email' => ['required', 'email', 'max:255'],
            'donor_mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'pan' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'donor_message' => ['nullable', 'string', 'max:2000'],
            'is_anonymous' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ], [
            'donor_mobile.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'pan.regex' => 'Please enter a valid PAN, for example ABCDE1234F.',
            'consent.accepted' => 'Please confirm the donation declaration to continue.',
        ]);

        $type = DonationType::query()
            ->whereKey($validated['donation_type_id'])
            ->where('status', 'active')
            ->first();

        if (! $type) {
            throw ValidationException::withMessages([
                'donation_type_id' => 'Please select an available donation purpose.',
            ]);
        }

        $campaign = null;
        if (! empty($validated['donation_campaign_id'])) {
            $campaign = $this->publicCampaignQuery(now())->whereKey($validated['donation_campaign_id'])->first();

            if (! $campaign) {
                throw ValidationException::withMessages([
                    'donation_campaign_id' => 'This campaign is no longer accepting donations.',
                ]);
            }
        }

        $amount = round((float) $validated['amount'], 2);
        $userId = $request->user()?->id;
        $customerProfileId = $request->user()?->customerProfile?->id;

        /** @var Donation $donation */
        /** @var DonationPayment $payment */
        [$donation, $payment] = DB::transaction(function () use ($validated, $type, $campaign, $amount, $userId, $customerProfileId) {
            $donation = Donation::create([
                'customer_profile_id' => $customerProfileId,
                'donation_type_id' => $type->id,
                'donation_campaign_id' => $campaign?->id,
                'temple_id' => $campaign?->temple_id,
                'donation_id' => $this->uniqueReference('DON'),
                'reference_id' => $this->uniqueReference('PND'),
                'amount' => $amount,
                'currency_code' => 'INR',
                'status' => 'pending',
                'donor_name' => $validated['donor_name'],
                'donor_email' => $validated['donor_email'],
                'donor_mobile' => $validated['donor_mobile'],
                'pan' => $validated['pan'] ?? null,
                'address' => $validated['address'] ?? null,
                'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
                'purpose' => $type->name,
                'donor_message' => $validated['donor_message'] ?? null,
            ]);

            $payment = DonationPayment::create([
                'donation_id' => $donation->id,
                'gateway' => 'cashfree',
                'gateway_order_id' => 'DONATION_' . $donation->id . '_' . Str::upper(Str::random(8)),
                'amount' => $amount,
                'currency' => 'INR',
                'payment_status' => 'pending',
            ]);

            $this->recordHistory($donation, null, 'pending', 'Donation created. Awaiting Cashfree payment.', 'frontend', $userId);

            return [$donation, $payment];
        });

        try {
            $order = $cashfree->createOrder(
                $payment->gateway_order_id,
                $amount,
                [
                    'customer_id' => 'DONOR' . $donation->id,
                    'customer_name' => $donation->donor_name,
                    'customer_email' => $donation->donor_email,
                    'customer_phone' => $donation->donor_mobile,
                ],
                route('donation.payment.return', ['order_id' => $payment->gateway_order_id]),
                $this->notifyUrl()
            );

            $payment->update([
                'payment_session_id' => $order['payment_session_id'],
                'gateway_response' => $order,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            DB::transaction(function () use ($donation, $payment, $exception, $userId) {
                $payment->update([
                    'payment_status' => 'failed',
                    'gateway_response' => ['error' => $exception->getMessage()],
                ]);
                $donation->update(['status' => 'failed']);
                $this->recordHistory($donation, 'pending', 'failed', 'Cashfree payment order creation failed.', 'frontend', $userId);
            });

            return response()->json([
                'success' => false,
                'message' => 'We could not start the payment right now. Please try again in a moment.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Donation created. Proceed with payment.',
            'donation_id' => $donation->donation_id,
            'reference_id' => $donation->reference_id,
            'order_id' => $payment->gateway_order_id,
            'payment_session_id' => $order['payment_session_id'],
            'amount' => (float) $donation->amount,
            'currency' => 'INR',
        ]);
    }

    public function success(Request $request): View
    {
        $reference = (string) $request->query('reference', '');
        abort_if($reference === '', 404);

        $donation = Donation::query()
            ->with(['donationType', 'donationCampaign', 'receipt', 'payments' => fn ($q) => $q->latest('id')])
            ->where('reference_id', $reference)
            ->firstOrFail();

        return view('frontend.donations.success', [
            'donation' => $donation,
            'payment' => $donation->payments->first(),
        ]);
    }

    /**
     * Donor returns from Cashfree checkout: verify with Cashfree, never trust the query string.
     */
    public function paymentReturn(Request $request, DonationPaymentService $payments): RedirectResponse
    {
        $orderId = (string) $request->query('order_id', '');
        abort_if($orderId === '', 400, 'Missing Cashfree order ID.');

        $payment = DonationPayment::with('donation')
            ->where('gateway_order_id', $orderId)
            ->where('gateway', 'cashfree')
            ->firstOrFail();

        try {
            $payments->sync($payment);
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->route('donation.success', ['reference' => $payment->donation->reference_id]);
    }

    /**
     * Cashfree server-to-server notification. Signature is checked, then the order
     * state is fetched from Cashfree rather than trusted from the payload.
     */
    public function webhook(Request $request, CashfreePaymentService $cashfree, DonationPaymentService $payments): JsonResponse
    {
        $rawBody = $request->getContent();

        if (! $cashfree->verifyWebhookSignature(
            $rawBody,
            (string) $request->header('x-webhook-timestamp'),
            (string) $request->header('x-webhook-signature')
        )) {
            return response()->json(['success' => false, 'message' => 'Invalid webhook signature.'], 401);
        }

        $orderId = data_get(json_decode($rawBody, true), 'data.order.order_id');
        if (! $orderId) {
            return response()->json(['success' => false, 'message' => 'Missing order ID.'], 400);
        }

        $payment = DonationPayment::query()
            ->where('gateway', 'cashfree')
            ->where('gateway_order_id', $orderId)
            ->first();

        if (! $payment) {
            // Not a donation order; acknowledge so Cashfree stops retrying.
            return response()->json(['success' => true, 'message' => 'Ignored.']);
        }

        try {
            $payments->sync($payment);
        } catch (Throwable $exception) {
            Log::error('Donation Cashfree webhook failed', ['order_id' => $orderId, 'error' => $exception->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['success' => true]);
    }

    private function activeTypes(): Collection
    {
        return DonationType::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'image_path'])
            ->map(function (DonationType $type) {
                $image = $type->image_path && is_file(public_path($type->image_path)) ? asset($type->image_path) : null;

                return [
                    'id' => $type->id,
                    'title' => $type->name,
                    'name' => $type->name,
                    'description' => $type->description,
                    'image' => $image,
                    // Occasion card photo: the admin upload wins, otherwise a bundled photo for the occasion.
                    'photo' => $image ?? $this->donationTypePhoto($type->slug),
                    'icon' => $this->donationTypeIcon($type->slug),
                ];
            })
            ->values();
    }

    /**
     * Cashfree only accepts public https notify URLs, so local http sites rely on the return URL.
     */
    private function notifyUrl(): ?string
    {
        $url = route('donation.cashfree.webhook');

        return str_starts_with($url, 'https://') ? $url : null;
    }

    private function recordHistory(Donation $donation, ?string $from, string $to, string $remarks, string $source, ?int $userId): void
    {
        DB::table('donation_status_histories')->insert([
            'donation_id' => $donation->id,
            'changed_by_user_id' => $userId,
            'from_status' => $from,
            'to_status' => $to,
            'source' => $source,
            'remarks' => $remarks,
            'changed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function publicCampaignQuery($now)
    {
        return DonationCampaign::query()
            ->where('active', true)
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    private function uniqueReference(string $prefix): string
    {
        do {
            $reference = $prefix . '-' . now()->format('ymd') . '-' . Str::upper(Str::random(12));
        } while (Donation::withTrashed()->where(fn ($query) => $query
            ->where('reference_id', $reference)
            ->orWhere('donation_id', $reference))->exists());

        return $reference;
    }

    private function donationTypeIcon(?string $slug): string
    {
        $slug = (string) $slug;

        return match (true) {
            str_contains($slug, 'birthday') => 'bi-cake2',
            str_contains($slug, 'anniversary') => 'bi-heart',
            str_contains($slug, 'marriage') || str_contains($slug, 'wedding') || str_contains($slug, 'vivah') => 'bi-gem',
            str_contains($slug, 'memory') || str_contains($slug, 'memorial') || str_contains($slug, 'tribute') => 'bi-flower3',
            str_contains($slug, 'festival') => 'bi-flower1',
            str_contains($slug, 'anna') || str_contains($slug, 'food') || str_contains($slug, 'meal') => 'bi-basket2',
            str_contains($slug, 'educat') || str_contains($slug, 'school') => 'bi-book',
            str_contains($slug, 'temple') => 'bi-bank2',
            str_contains($slug, 'pooja') || str_contains($slug, 'seva') => 'bi-flower1',
            str_contains($slug, 'health') || str_contains($slug, 'medical') => 'bi-heart-pulse',
            default => 'bi-heart',
        };
    }

    /**
     * Bundled photo for an occasion card (public/images/donations/occasions/<key>.webp), null when none fits.
     */
    private function donationTypePhoto(?string $slug): ?string
    {
        $slug = (string) $slug;

        $key = match (true) {
            str_contains($slug, 'birthday') => 'birthday',
            str_contains($slug, 'anniversary') => 'anniversary',
            str_contains($slug, 'marriage') || str_contains($slug, 'wedding') || str_contains($slug, 'vivah') => 'marriage',
            str_contains($slug, 'memory') || str_contains($slug, 'memorial') || str_contains($slug, 'tribute') => 'memory',
            str_contains($slug, 'festival') => 'festival',
            str_contains($slug, 'anna') || str_contains($slug, 'food') || str_contains($slug, 'meal') => 'annadanam',
            default => null,
        };

        $path = $key ? "images/donations/occasions/{$key}.webp" : null;

        return $path && is_file(public_path($path)) ? asset($path) : null;
    }
}
