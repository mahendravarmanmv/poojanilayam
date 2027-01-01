<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\AstrologyBooking;
use App\Models\Booking;
use App\Models\PriestBooking;
use App\Services\Account\BookingCancellation;
use App\Services\Account\CustomerAccount;
use App\Services\Meetings\BookingMeetings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class CustomerBookingController extends Controller
{
    public const TABS = [
        'upcoming' => 'Upcoming',
        'unpaid' => 'Awaiting payment',
        'past' => 'Completed & past',
        'cancelled' => 'Cancelled',
        'all' => 'All',
    ];

    public const TYPES = [
        'all' => 'All types',
        'pooja' => 'Poojas',
        'priest' => 'Priests',
        'astrology' => 'Astrology',
    ];

    public function index(Request $request, CustomerAccount $account): View
    {
        $all = $account->bookings();

        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'upcoming';
        $type = array_key_exists($request->query('type'), self::TYPES) ? $request->query('type') : 'all';
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        $ofType = $type === 'all' ? $all : $all->where('type', $type);
        $counts = collect(self::TABS)->map(fn ($label, $key) => $key === 'all' ? $ofType->count() : $ofType->where('bucket', $key)->count());

        // First visit with nothing upcoming: open the tab that has something.
        if (! $request->has('tab') && $counts['upcoming'] === 0 && $counts['all'] > 0) {
            $tab = $counts['unpaid'] > 0 ? 'unpaid' : 'all';
        }

        $filtered = $tab === 'all' ? $ofType : $ofType->where('bucket', $tab);
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(fn ($b) => str_contains(mb_strtolower($b['title'] . ' ' . $b['reference'] . ' ' . $b['subtitle']), $needle));
        }

        $perPage = 8;
        $page = max(1, (int) $request->query('page', 1));
        $bookings = new LengthAwarePaginator(
            $filtered->values()->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Only show type chips for kinds the devotee actually has (plus "All").
        $types = collect(self::TYPES)->filter(fn ($label, $key) => $key === 'all' || $all->contains('type', $key));

        return view('frontend.account.bookings.index', [
            'bookings' => $bookings,
            'tab' => $tab,
            'type' => $type,
            'search' => $search,
            'counts' => $counts,
            'tabs' => self::TABS,
            'types' => $types,
            'hasAny' => $all->isNotEmpty(),
        ]);
    }

    public function show(CustomerAccount $account, BookingCancellation $cancellations, string $type, string $reference): View
    {
        $model = $account->findBooking($type, $reference);
        abort_unless($model, 404);

        $view = match (true) {
            $model instanceof Booking => $this->poojaDetail($account, $model),
            $model instanceof PriestBooking => $this->priestDetail($account, $model),
            $model instanceof AstrologyBooking => $this->astrologyDetail($account, $model),
        };

        $cancellation = BookingCancellation::forBooking($type, $model->id);

        if ($cancellation) {
            $timeline = $view->getData()['timeline'] ?? [];
            // Pooja and astrology history already has the "Cancelled" step; priest bookings have no history table.
            if ($type === 'priest') {
                $timeline[] = ['label' => 'Cancelled by you', 'at' => $cancellation->cancelled_at, 'note' => $cancellation->refund_amount > 0 ? 'Refund due: ₹' . number_format((float) $cancellation->refund_amount, 2) : null];
            }
            if ($cancellation->refund_processed_at) {
                $timeline[] = ['label' => 'Refund issued', 'at' => $cancellation->refund_processed_at, 'note' => '₹' . number_format((float) $cancellation->refund_amount, 2) . ' to your original payment method'];
            }
            $view->with('timeline', $timeline);
        }

        return $view->with([
            'cancellation' => $cancellation,
            'meet' => $model instanceof AstrologyBooking ? null : BookingMeetings::details($model),
            'cancelQuote' => $cancellation ? null : $cancellations->quote($type, $model),
            'cancelRulesUrl' => route('refund'),
        ]);
    }

    /** The devotee cancels their own booking; the refund follows the cancellation policy. */
    public function cancel(Request $request, CustomerAccount $account, BookingCancellation $cancellations, string $type, string $reference): RedirectResponse
    {
        $model = $account->findBooking($type, $reference);
        abort_unless($model, 404);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
            'confirm' => ['accepted'],
            'shown_refund' => ['nullable', 'numeric'],
        ], [
            'confirm.accepted' => 'Please tick the box to confirm you want to cancel this booking.',
        ]);

        $record = $cancellations->cancel($request->user(), $type, $model, $validated['reason'] ?? null,
            isset($validated['shown_refund']) ? (float) $validated['shown_refund'] : null);

        $message = $record->refund_amount > 0
            ? 'Your booking is cancelled. A refund of ₹' . number_format((float) $record->refund_amount, 2) . ' will be sent to your original payment method.'
            : 'Your booking is cancelled.';

        return redirect()
            ->route('dashboard.bookings.show', ['type' => $type, 'reference' => $reference])
            ->with('success', $message);
    }

    private function poojaDetail(CustomerAccount $account, Booking $booking): View
    {
        $booking->load([
            'pooja:id,name,slug,duration_minutes,is_active,status,deleted_at', 'templePooja.pooja:id,name,slug,duration_minutes,is_active,status,deleted_at', 'templePooja.temple:id,name',
            'payments', 'extras', 'assignments.pujariProfile', 'sankalpam.members', 'address',
            'statusHistories' => fn ($q) => $q->orderBy('changed_at')->orderBy('id'),
        ]);
        $item = $account->fromPoojaBooking($booking);
        $payment = $booking->payments->where('payment_status', 'paid')->sortByDesc('id')->first()
            ?? $booking->payments->sortByDesc('id')->first();
        $pooja = $booking->pooja ?? $booking->templePooja?->pooja;

        $lines = [[$booking->package_name ? $booking->package_name . ' package' : 'Pooja', (float) $booking->pooja_amount]];
        foreach ($booking->extras as $extra) {
            $lines[] = [($extra->name ?: 'Add-on') . ((int) ($extra->quantity ?? 1) > 1 ? ' × ' . (int) $extra->quantity : ''), (float) $extra->total_price];
        }
        if ($booking->extras->isEmpty() && (float) $booking->extras_amount > 0) {
            $lines[] = ['Add-ons', (float) $booking->extras_amount];
        }

        $details = array_filter([
            'Devotee' => $booking->devotee_name,
            'Phone' => $booking->devotee_phone,
            'Email' => $booking->devotee_email,
            'Gotra' => $booking->sankalpam?->gotram,
            'Nakshatra' => $booking->sankalpam?->nakshatram,
            'Duration' => $pooja?->duration_minutes ? $pooja->duration_minutes . ' minutes' : null,
            'Temple' => $booking->templePooja?->temple?->name,
            'Priest' => $booking->assignedPriest()?->display_name
                ?? ($booking->requestedPriest() ? $booking->requestedPriest()->display_name . ' (your choice, not confirmed yet)' : 'Our team will assign a priest'),
            'Your notes' => $booking->customer_notes,
        ], fn ($v) => filled($v));

        $timeline = $booking->statusHistories->map(fn ($h) => [
            'label' => CustomerAccount::bookingStatus(strtolower((string) $h->to_status))[0],
            'at' => $h->changed_at ?? $h->created_at,
            'note' => $h->remarks,
        ])->all() ?: $this->basicTimeline($booking->created_at, $booking->payment_confirmed_at, $booking->confirmed_at, $booking->completed_at, $booking->cancelled_at);

        return $this->detailView($item, [
            'details' => $details,
            'lines' => $lines,
            'discount' => (float) $booking->discount_amount,
            'tax' => (float) $booking->tax_amount,
            'taxLines' => collect($this->taxes($booking->tax_details))->map(fn ($t) => [($t['name'] ?? 'Tax') . (isset($t['percentage']) ? ' (' . rtrim(rtrim(number_format((float) $t['percentage'], 2), '0'), '.') . '%)' : ''), (float) ($t['amount'] ?? 0)])->all(),
            'total' => (float) $booking->total_amount,
            'payment' => $payment ? [
                'status' => CustomerAccount::paymentStatus($payment->payment_status),
                'method' => 'Online',
                'reference' => $payment->gateway_payment_id ?: $payment->gateway_order_id,
                'paid_at' => $payment->paid_at,
            ] : null,
            'timeline' => $timeline,
            'members' => $booking->sankalpam?->members?->pluck('name')->filter()->values()->all() ?? [],
        ]);
    }

    private function priestDetail(CustomerAccount $account, PriestBooking $booking): View
    {
        $booking->load(['pujariProfile', 'payments']);
        $item = $account->fromPriestBooking($booking);
        $payment = $booking->payments->where('payment_status', 'paid')->sortByDesc('id')->first()
            ?? $booking->payments->sortByDesc('id')->first();

        $details = array_filter([
            'Priest' => $booking->pujariProfile?->display_name,
            'Devotee' => trim($booking->first_name . ' ' . $booking->last_name),
            'Phone' => $booking->mobile,
            'Email' => $booking->email,
            'Duration' => $booking->duration_minutes ? $booking->duration_minutes . ' minutes' : null,
            'Your address' => collect([$booking->address, $booking->city, $booking->state, $booking->pincode])->filter()->implode(', '),
            'Sankalpam' => $booking->sankalpam,
        ], fn ($v) => filled($v));

        return $this->detailView($item, [
            'details' => $details,
            'lines' => [[$booking->service_name ?: 'Priest service', (float) $booking->service_amount]],
            'discount' => 0.0,
            'tax' => (float) $booking->tax_amount,
            'taxLines' => collect($this->taxes($booking->tax_details))->map(fn ($t) => [($t['name'] ?? 'Tax') . (isset($t['percentage']) ? ' (' . rtrim(rtrim(number_format((float) $t['percentage'], 2), '0'), '.') . '%)' : ''), (float) ($t['amount'] ?? 0)])->all(),
            'total' => (float) $booking->total_amount,
            'payment' => $payment ? [
                'status' => CustomerAccount::paymentStatus($payment->payment_status),
                'method' => 'Online',
                'reference' => $payment->gateway_payment_id ?: $payment->gateway_order_id,
                'paid_at' => $payment->paid_at,
            ] : null,
            'timeline' => $this->basicTimeline($booking->created_at, $payment?->paid_at, null, null, null),
            'members' => [],
            'priestUrl' => $booking->pujariProfile ? route('priest.show', $booking->pujariProfile->public_slug) : null,
        ]);
    }

    private function astrologyDetail(CustomerAccount $account, AstrologyBooking $booking): View
    {
        $booking->load(['astrologyService', 'astrologerProfile', 'statusHistories']);
        $item = $account->fromAstrologyBooking($booking);

        return $this->detailView($item, [
            'details' => array_filter([
                'Astrologer' => $booking->astrologerProfile?->display_name,
                'Mode' => $booking->consultation_mode ? ucfirst(str_replace('_', ' ', $booking->consultation_mode)) : null,
                'Your notes' => $booking->customer_notes,
            ], fn ($v) => filled($v)),
            'lines' => [[$booking->astrologyService?->name ?: 'Consultation', (float) $booking->service_amount]],
            'discount' => (float) $booking->discount_amount,
            'tax' => (float) $booking->tax_amount,
            'taxLines' => [],
            'total' => (float) $booking->total_amount,
            'payment' => $booking->payment_confirmed_at ? ['status' => ['Paid', 'success'], 'method' => 'Online', 'reference' => null, 'paid_at' => $booking->payment_confirmed_at] : null,
            'timeline' => $this->basicTimeline($booking->created_at, $booking->payment_confirmed_at, $booking->accepted_at, $booking->completed_at, $booking->cancelled_at),
            'members' => [],
        ]);
    }

    private function taxes($value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    private function basicTimeline($created, $paid, $confirmed, $completed, $cancelled): array
    {
        return collect([
            ['label' => 'Booking placed', 'at' => $created, 'note' => null],
            ['label' => 'Payment received', 'at' => $paid, 'note' => null],
            ['label' => 'Confirmed', 'at' => $confirmed, 'note' => null],
            ['label' => 'Completed', 'at' => $completed, 'note' => null],
            ['label' => 'Cancelled', 'at' => $cancelled, 'note' => null],
        ])->filter(fn ($step) => $step['at'])->values()->all();
    }

    private function detailView(array $item, array $data): View
    {
        return view('frontend.account.bookings.show', ['booking' => $item] + $data + ['priestUrl' => null]);
    }
}
