<?php

namespace App\Mail;

use App\Models\CustomerBookingCancellation;

/** Customer copy of a cancellation made from My Bookings, with the refund due under the policy. */
class BookingCancelledMail extends TransactionalMail
{
    public function __construct(
        public CustomerBookingCancellation $cancellation,
        public string $typeLabel,
        public string $customerName,
        public ?string $serviceName = null,
    ) {
    }

    public function subjectLine(): string
    {
        return $this->typeLabel . ' booking ' . $this->cancellation->booking_reference . ' cancelled';
    }

    protected function preheader(): string
    {
        $refund = (float) $this->cancellation->refund_amount;

        return $refund > 0
            ? 'A refund of ' . self::money($refund) . ' is on its way to you.'
            : 'Your booking has been cancelled as requested.';
    }

    protected function template(): string
    {
        return 'emails.bookings.cancelled';
    }

    protected function templateData(): array
    {
        $c = $this->cancellation;
        $refund = (float) $c->refund_amount;
        $paid = (float) $c->paid_amount;

        return [
            'name' => self::firstName($this->customerName),
            'typeLabel' => $this->typeLabel,
            'refund' => $refund,
            'details' => [
                'Booking reference' => $c->booking_reference,
                'Service' => $this->serviceName,
                'Was scheduled for' => self::istTimestamp($c->service_starts_at),
                'Cancelled on' => self::istTimestamp($c->cancelled_at),
                'Reason given' => $c->reason,
                'Amount paid' => $paid > 0 ? self::money($paid) : 'Not paid',
                'Refund due' => $paid > 0 ? self::money($refund) . ' (' . (int) $c->refund_percent . '%)' : null,
            ],
            'url' => route('dashboard.bookings.show', ['type' => $c->booking_type, 'reference' => $c->booking_reference]),
            'policyUrl' => \Illuminate\Support\Facades\Route::has('refund') ? route('refund') : null,
        ];
    }
}
