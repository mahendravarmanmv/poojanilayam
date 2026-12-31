<?php

namespace App\Services\Reviews;

use App\Models\Booking;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Pooja;
use App\Models\Product;
use App\Models\User;
use App\Services\Priests\PriestReviewEligibility;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may review a pooja or a store product: only customers who booked that pooja,
 * or who received that product. Used by the review form and again when the review is
 * posted. Priests have the same rule in PriestReviewEligibility.
 */
class ReviewEligibility
{
    private const DELIVERED = ['delivered', 'completed'];

    public function hasBookedPooja(User $user, CustomerProfile $customer, Pooja $pooja): bool
    {
        return $this->poojaBooking($customer, $pooja) !== null || $this->hasPriestBooking($user, $pooja);
    }

    /** The latest paid or completed booking of this pooja made on the pooja page itself. */
    public function poojaBooking(CustomerProfile $customer, Pooja $pooja): ?Booking
    {
        return PriestReviewEligibility::paidPoojaBookings($customer)
            ->where('pooja_id', $pooja->id)
            ->latest('id')
            ->first(['id']);
    }

    /** A pooja offered by priests is booked with the priest; the priest's service names the pooja. */
    public function hasPriestBooking(User $user, Pooja $pooja): bool
    {
        return (bool) PriestReviewEligibility::paidPriestBookings($user)
            ?->whereHas('pujariService', fn (Builder $service) => $service->where('pooja_id', $pooja->id))
            ->exists();
    }

    /** The latest order that brought this product to the customer. */
    public function deliveredOrder(CustomerProfile $customer, Product $product): ?Order
    {
        return Order::query()
            ->where('customer_profile_id', $customer->id)
            ->where('status', '!=', 'cancelled')
            ->whereIn('fulfillment_status', self::DELIVERED)
            // Set when the whole amount was refunded; after a part refund the order stays "paid".
            ->where('payment_status', '!=', 'refunded')
            ->whereHas('items', fn (Builder $item) => $item->where('product_id', $product->id))
            ->latest('id')
            ->first(['id']);
    }

    /**
     * Products of this order the customer can review now, for the order page: product id => slug.
     * One query for the whole order; products already reviewed or no longer sold are left out.
     *
     * @return array<int, string>
     */
    public function reviewableProducts(Order $order): array
    {
        if ($order->status === 'cancelled' || $order->payment_status === 'refunded' || ! in_array($order->fulfillment_status, self::DELIVERED, true)) {
            return [];
        }

        return Product::query()
            ->whereIn('id', $order->items->pluck('product_id')->filter()->unique())
            ->where('active', true)
            ->whereHas('category', fn (Builder $category) => $category->where('active', true))
            ->whereDoesntHave('reviews', fn (Builder $review) => $review->where('customer_profile_id', $order->customer_profile_id))
            ->pluck('slug', 'id')
            ->all();
    }
}
