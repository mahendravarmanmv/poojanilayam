<?php

namespace App\Services\Account;

use App\Models\AstrologyBooking;
use App\Models\Booking;
use App\Models\Donation;
use App\Models\Order;
use App\Models\PriestBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything a signed-in devotee owns, in one place, for the account pages
 * (dashboard, My Bookings, My Donations). Every query is scoped to the user:
 *  - pooja / astrology bookings, store orders and donations by customer profile;
 *  - priest bookings by user_id, plus guest bookings made with the account's
 *    VERIFIED email (the priest booking form does not require sign-in);
 *  - guest donations the same way.
 *
 * Bookings of all three kinds are normalised into one array shape so the views
 * can list, filter and sort them together.
 */
class CustomerAccount
{
    /** Booking and slot times are stored in Indian time. */
    public const TZ = 'Asia/Kolkata';

    /** Safety cap per booking type on one page load. */
    private const LIMIT = 300;

    private ?Collection $bookings = null;

    private ?int $unread = null;

    public function __construct(private readonly User $user)
    {
        $this->user->loadMissing(['profile', 'customerProfile']);
    }

    public function user(): User
    {
        return $this->user;
    }

    public function customerProfileId(): ?int
    {
        return $this->user->customerProfile?->id;
    }

    /** The account email, only when it has been verified (safe to match guest records on). */
    public function verifiedEmail(): ?string
    {
        $email = trim((string) $this->user->email);

        return $email !== '' && $this->user->email_verified_at ? mb_strtolower($email) : null;
    }

    public function displayName(): string
    {
        return trim((string) ($this->user->profile?->display_name ?: $this->user->name)) ?: 'Devotee';
    }

    public function firstName(): string
    {
        $first = trim((string) $this->user->profile?->first_name);

        return $first !== '' ? $first : (explode(' ', $this->displayName())[0] ?: 'Devotee');
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', $this->displayName()))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'D';
    }

    public function photoUrl(): ?string
    {
        $path = $this->user->profile?->profile_photo;

        if (! $path) {
            return null;
        }

        // A priest's photo lives in the website's public images; a devotee's own photo is private and comes
        // from storage through a page that only they can open, so no link from public to storage is needed.
        return str_starts_with($path, 'images/')
            ? asset($path)
            : route('dashboard.profile.photo', ['v' => substr(sha1($path), 0, 10)]);
    }

    /** Time-of-day greeting in Indian time. */
    public static function greeting(): string
    {
        $hour = (int) now(self::TZ)->format('G');

        return match (true) {
            $hour < 12 => 'Shubh Prabhat',
            $hour < 17 => 'Shubh Dopahar',
            default => 'Shubh Sandhya',
        };
    }

    // ------------------------------------------------------------------
    // Scoped queries
    // ------------------------------------------------------------------

    public function poojaBookingsQuery(): Builder
    {
        return Booking::query()->where('customer_profile_id', $this->customerProfileId() ?? 0);
    }

    public function priestBookingsQuery(): Builder
    {
        $email = $this->verifiedEmail();
        $linked = PriestBooking::supportsUserLink();

        return PriestBooking::query()->where(function (Builder $query) use ($email, $linked) {
            if ($linked) {
                $query->where('user_id', $this->user->id);
            } else {
                $query->whereRaw('1 = 0');
            }

            if ($email) {
                $query->orWhere(function (Builder $guest) use ($email, $linked) {
                    if ($linked) {
                        $guest->whereNull('user_id');
                    }
                    $guest->where('email', $email);
                });
            }
        });
    }

    public function astrologyBookingsQuery(): Builder
    {
        return AstrologyBooking::query()->where('customer_profile_id', $this->customerProfileId() ?? 0);
    }

    public function ordersQuery(): Builder
    {
        return Order::query()->where('customer_profile_id', $this->customerProfileId() ?? 0);
    }

    public function donationsQuery(): Builder
    {
        $profileId = $this->customerProfileId();
        $email = $this->verifiedEmail();

        return Donation::query()->where(function (Builder $query) use ($profileId, $email) {
            $query->where('customer_profile_id', $profileId ?? 0);

            if ($email) {
                $query->orWhere(fn (Builder $guest) => $guest->whereNull('customer_profile_id')->where('donor_email', $email));
            }
        });
    }

    // ------------------------------------------------------------------
    // Bookings (all kinds, normalised)
    // ------------------------------------------------------------------

    /** All bookings, soonest upcoming first, then the rest newest first. */
    public function bookings(): Collection
    {
        if ($this->bookings !== null) {
            return $this->bookings;
        }

        $items = collect();

        if ($this->customerProfileId()) {
            $this->poojaBookingsQuery()
                ->with(['pooja:id,name,slug,is_active,status,deleted_at', 'templePooja.pooja:id,name,slug,is_active,status,deleted_at', 'templePooja.temple:id,name', 'payments', 'slotLocks', 'assignments.pujariProfile:id,display_name'])
                ->latest('id')->limit(self::LIMIT)->get()
                ->each(fn (Booking $b) => $items->push($this->fromPoojaBooking($b)));

            $this->astrologyBookingsQuery()
                ->with(['astrologyService:id,name', 'astrologerProfile:id,display_name'])
                ->latest('id')->limit(self::LIMIT)->get()
                ->each(fn (AstrologyBooking $b) => $items->push($this->fromAstrologyBooking($b)));
        }

        $this->priestBookingsQuery()
            ->with(['pujariProfile'])
            ->latest('id')->limit(self::LIMIT)->get()
            ->each(fn (PriestBooking $b) => $items->push($this->fromPriestBooking($b)));

        $upcoming = $items->where('bucket', 'upcoming')->sortBy('sort')->values();
        $rest = $items->where('bucket', '!=', 'upcoming')->sortByDesc('created')->values();

        return $this->bookings = $upcoming->concat($rest)->values();
    }

    public function upcomingBookings(): Collection
    {
        return $this->bookings()->where('bucket', 'upcoming')->values();
    }

    /** Find one booking the user owns, as the model, or null. */
    public function findBooking(string $type, string $reference): ?object
    {
        return match ($type) {
            'pooja' => $this->customerProfileId() ? $this->poojaBookingsQuery()->where('booking_id', $reference)->first() : null,
            'priest' => $this->priestBookingsQuery()->where('booking_number', $reference)->first(),
            'astrology' => $this->customerProfileId() ? $this->astrologyBookingsQuery()->where('booking_id', $reference)->first() : null,
            default => null,
        };
    }

    public function fromPoojaBooking(Booking $b): array
    {
        $pooja = $b->pooja ?? $b->templePooja?->pooja;
        $status = strtolower((string) $b->status);
        $start = $this->startsAt($b->booking_date, $b->start_time);
        $pendingPayment = $b->payments->where('payment_status', 'pending')->sortByDesc('id')->first();
        $paid = $b->payment_confirmed_at || $b->payments->contains('payment_status', 'paid');

        // An unpaid booking is only payable while it holds its slot.
        $payable = $pendingPayment?->gateway === 'payu' && $b->isHoldingSlot();
        $bookable = $pooja?->slug && $pooja->is_active && $pooja->status === 'active' && ! $pooja->trashed();

        if ($status === 'pending_payment' && ! $payable) {
            $status = 'payment_incomplete';
        }

        $priest = $b->assignedPriest()?->display_name;
        $asked = $priest ? null : $b->requestedPriest()?->display_name;
        $place = $b->templePooja?->temple?->name;

        return $this->item([
            'type' => 'pooja',
            'type_label' => 'Pooja',
            'icon' => 'bi-flower1',
            'reference' => (string) ($b->booking_id ?: $b->id),
            'title' => $pooja?->name ?: 'Pooja booking',
            'subtitle' => collect([
                $b->package_name ? $b->package_name . ' package' : null,
                $place,
                $priest ? 'Priest: ' . $priest : ($asked ? 'Priest you chose: ' . $asked : null),
            ])->filter()->implode(' · '),
            'status' => $status,
            'starts_at' => $start,
            'has_time' => (bool) $b->start_time,
            'amount' => (float) $b->total_amount,
            'paid' => (bool) $paid,
            'created' => $b->created_at?->timestamp ?? 0,
            'pay_url' => $payable ? route('pooja.booking.payment.checkout', $pendingPayment) : null,
            'again_url' => $bookable ? route('pooja.show', $pooja->slug) : route('pooja.index'),
        ]);
    }

    public function fromPriestBooking(PriestBooking $b): array
    {
        $status = strtolower((string) $b->booking_status);
        $start = $this->startsAt($b->booking_date, $b->start_time);

        if ($status === 'pending_payment' && (! $b->payment_expires_at || $b->payment_expires_at->isPast())) {
            $status = 'payment_incomplete';
        }

        $priest = $b->pujariProfile;
        $priestSlug = $priest?->public_slug;

        return $this->item([
            'type' => 'priest',
            'type_label' => 'Priest',
            'icon' => 'bi-person-heart',
            'reference' => (string) $b->booking_number,
            'title' => $b->service_name ?: 'Priest booking',
            'subtitle' => collect([
                $priest?->display_name ? 'with ' . $priest->display_name : null,
                $b->duration_minutes ? $b->duration_minutes . ' min' : null,
                $b->city,
            ])->filter()->implode(' · '),
            'status' => $status,
            'starts_at' => $start,
            'has_time' => (bool) $b->start_time,
            'amount' => (float) $b->total_amount,
            'paid' => $b->payment_status === 'paid',
            'created' => $b->created_at?->timestamp ?? 0,
            'pay_url' => null,
            'again_url' => $priestSlug ? route('priest.book', $priestSlug) : route('priest.index'),
        ]);
    }

    public function fromAstrologyBooking(AstrologyBooking $b): array
    {
        return $this->item([
            'type' => 'astrology',
            'type_label' => 'Astrology',
            'icon' => 'bi-stars',
            'reference' => (string) ($b->booking_id ?: $b->id),
            'title' => $b->astrologyService?->name ?: 'Astrology consultation',
            'subtitle' => collect([
                $b->astrologerProfile?->display_name ? 'with ' . $b->astrologerProfile->display_name : null,
                $b->consultation_mode ? ucfirst(str_replace('_', ' ', $b->consultation_mode)) : null,
            ])->filter()->implode(' · '),
            'status' => strtolower((string) $b->status),
            'starts_at' => $this->startsAt($b->booking_date, $b->start_time),
            'has_time' => (bool) $b->start_time,
            'amount' => (float) $b->total_amount,
            'paid' => (bool) $b->payment_confirmed_at,
            'created' => $b->created_at?->timestamp ?? 0,
            'pay_url' => null,
            'again_url' => route('astrology.index'),
        ]);
    }

    private function item(array $item): array
    {
        [$label, $tone, $group] = self::bookingStatus($item['status']);
        /** @var Carbon|null $start */
        $start = $item['starts_at'];
        $today = now(self::TZ)->startOfDay();

        // Active bookings whose day has passed count as past, not upcoming.
        $bucket = $group;
        if ($group === 'upcoming' && $start && $start->copy()->startOfDay()->lt($today)) {
            $bucket = 'past';
            if (in_array($item['status'], ['confirmed', 'assigned', 'scheduled', 'accepted'], true)) {
                [$label, $tone] = ['Completed', 'success'];
            }
        }

        return $item + [
            'status_label' => $label,
            'tone' => $tone,
            'bucket' => $bucket,
            'date_label' => $start ? $start->format('D, j M Y') : 'Date to be confirmed',
            'time_label' => $start && $item['has_time'] ? $start->format('g:i A') . ' IST' : null,
            'day' => $start?->format('j'),
            'month' => $start?->format('M'),
            'relative' => $start ? self::relativeDay($start) : null,
            'sort' => $start?->timestamp ?? PHP_INT_MAX,
            'url' => route('dashboard.bookings.show', ['type' => $item['type'], 'reference' => $item['reference']]),
        ];
    }

    /** [label, tone, group] for any booking status of the three booking kinds. */
    public static function bookingStatus(string $status): array
    {
        return match ($status) {
            'confirmed', 'scheduled', 'accepted' => ['Confirmed', 'success', 'upcoming'],
            'assigned' => ['Confirmed · priest assigned', 'success', 'upcoming'],
            'pending', 'pending_confirmation' => ['Awaiting confirmation', 'warning', 'upcoming'],
            'payment_received_pending_resolution', 'payment_review' => ['Payment received · under review', 'info', 'upcoming'],
            'in_progress', 'started', 'ongoing' => ['In progress', 'info', 'upcoming'],
            'pending_payment' => ['Awaiting payment', 'warning', 'unpaid'],
            'completed' => ['Completed', 'success', 'past'],
            'payment_incomplete' => ['Payment not completed', 'secondary', 'cancelled'],
            'payment_failed', 'failed' => ['Payment failed', 'danger', 'cancelled'],
            'expired' => ['Expired', 'secondary', 'cancelled'],
            'refunded' => ['Refunded', 'secondary', 'cancelled'],
            'cancelled', 'canceled', 'rejected' => ['Cancelled', 'danger', 'cancelled'],
            default => [str($status ?: 'pending')->replace('_', ' ')->title()->toString(), 'secondary', 'past'],
        };
    }

    public static function relativeDay(Carbon $start): string
    {
        $days = (int) now(self::TZ)->startOfDay()->diffInDays($start->copy()->startOfDay(), false);

        return match (true) {
            $days === 0 => 'Today',
            $days === 1 => 'Tomorrow',
            $days > 1 && $days < 7 => 'In ' . $days . ' days',
            $days >= 7 && $days < 14 => 'Next week',
            $days >= 14 => 'In ' . intdiv($days, 7) . ' weeks',
            $days === -1 => 'Yesterday',
            default => abs($days) . ' days ago',
        };
    }

    private function startsAt($date, $time): ?Carbon
    {
        if (! $date) {
            return null;
        }

        $day = Carbon::parse($date)->format('Y-m-d');

        return Carbon::parse($day . ' ' . ($time ?: '00:00:00'), self::TZ);
    }

    // ------------------------------------------------------------------
    // Orders and donations
    // ------------------------------------------------------------------

    /** [label, tone] for a store order. */
    public static function orderStatus(Order $order): array
    {
        if ($order->status === 'awaiting_payment' && $order->payment_status !== 'paid') {
            return ['Awaiting payment', 'warning'];
        }

        $status = strtolower((string) ($order->fulfillment_status ?: $order->status));

        return match ($status) {
            'delivered', 'completed' => ['Delivered', 'success'],
            'dispatched', 'shipped', 'out_for_delivery' => ['Shipped', 'info'],
            'processing', 'packed' => ['Being prepared', 'info'],
            'confirmed' => ['Confirmed', 'success'],
            'cancelled', 'canceled' => ['Cancelled', 'danger'],
            'returned', 'refunded' => [ucfirst($status), 'secondary'],
            default => ['Order placed', 'warning'],
        };
    }

    /** Progress steps for an order: [label, icon, reached_at|null, done]. */
    public static function orderSteps(Order $order): array
    {
        $status = strtolower((string) ($order->fulfillment_status ?: $order->status));
        $rank = match ($status) {
            'delivered', 'completed' => 4,
            'dispatched', 'shipped', 'out_for_delivery' => 3,
            'processing', 'packed' => 2,
            'confirmed' => 1,
            default => 0,
        };
        if ($order->status === 'awaiting_payment' && $order->payment_status !== 'paid') {
            $rank = -1;
        }

        $steps = [
            ['Placed', 'bi-receipt', $order->placed_at ?? $order->created_at],
            ['Confirmed', 'bi-patch-check', $order->confirmed_at],
            ['Packed', 'bi-box-seam', $order->processing_at],
            ['Shipped', 'bi-truck', $order->dispatched_at],
            ['Delivered', 'bi-house-heart', $order->delivered_at ?? $order->completed_at],
        ];

        return collect($steps)->map(fn ($step, $i) => [
            'label' => $step[0],
            'icon' => $step[1],
            'at' => $step[2],
            'done' => $i <= $rank,
        ])->all();
    }

    public static function paymentMethodLabel(?string $method): string
    {
        return match (strtolower((string) $method)) {
            'cod' => 'Cash on Delivery',
            'payu', 'razorpay', 'cashfree', 'online' => 'Paid online',
            '' => 'Not selected',
            default => ucfirst((string) $method),
        };
    }

    /** [label, tone] for a payment status. */
    public static function paymentStatus(?string $status): array
    {
        return match (strtolower((string) $status)) {
            'paid', 'captured', 'completed', 'successful', 'success' => ['Paid', 'success'],
            'failed' => ['Failed', 'danger'],
            'refunded' => ['Refunded', 'secondary'],
            'cod_pending' => ['Pay on delivery', 'warning'],
            default => ['Pending', 'warning'],
        };
    }

    /** [label, tone] for a donation. */
    public static function donationStatus(?string $status): array
    {
        return match (strtolower((string) $status)) {
            'successful', 'success', 'paid', 'completed' => ['Received', 'success'],
            'failed' => ['Payment failed', 'danger'],
            'cancelled' => ['Cancelled', 'secondary'],
            'refunded' => ['Refunded', 'secondary'],
            default => ['Pending', 'warning'],
        };
    }

    public static function isDonationPaid(Donation $donation): bool
    {
        return in_array(strtolower((string) $donation->status), ['successful', 'success', 'paid', 'completed'], true);
    }

    // ------------------------------------------------------------------
    // Counters
    // ------------------------------------------------------------------

    public function wishlistCount(): int
    {
        $store = \App\Models\WishlistItem::query()
            ->whereHas('wishlist', fn ($q) => $q->where('user_id', $this->user->id)->where('active', true))
            ->count();
        $poojas = \App\Models\PoojaWishlistItem::query()->where('user_id', $this->user->id)->count();
        $priests = \App\Models\PriestWishlistItem::query()->where('user_id', $this->user->id)->count();

        return $store + $poojas + $priests;
    }

    public function unreadNotifications(): int
    {
        return $this->unread ??= \App\Models\Notification::query()
            ->where('user_id', $this->user->id)
            ->where('is_read', false)
            ->count();
    }

    /** Percentage of the profile that is filled in, with the missing fields. */
    public function profileCompletion(): array
    {
        $profile = $this->user->profile;
        $fields = [
            'Full name' => $profile?->first_name,
            'Email' => $this->user->email,
            'Mobile number' => $this->user->mobile,
            'Date of birth' => $profile?->date_of_birth,
            'Gender' => $profile?->gender,
            'Profile photo' => $profile?->profile_photo,
            'Delivery address' => $this->user->addresses()->exists() ?: null,
        ];
        $missing = collect($fields)->filter(fn ($v) => blank($v))->keys()->all();

        return [
            'percent' => (int) round((count($fields) - count($missing)) / count($fields) * 100),
            'missing' => $missing,
        ];
    }
}
