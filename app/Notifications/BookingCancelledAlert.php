<?php

namespace App\Notifications;

use App\Models\CustomerBookingCancellation;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email to the admin team when a customer cancels a booking from their
 * account. Any refund is paid by hand from the Cashfree dashboard and then
 * marked processed in the admin panel (Bookings > Cancellations & Refunds).
 */
class BookingCancelledAlert extends Notification
{
    public function __construct(
        private readonly CustomerBookingCancellation $cancellation,
        private readonly string $typeLabel,
        private readonly User $customer,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->cancellation;
        $refund = (float) $c->refund_amount;

        $mail = (new MailMessage)
            ->subject(($refund > 0 ? 'Refund due: ' : 'Booking cancelled: ') . $this->typeLabel . ' booking ' . $c->booking_reference)
            ->greeting('Namaste,')
            ->line($this->customer->name . ' (' . ($this->customer->email ?: $this->customer->mobile) . ') cancelled ' . strtolower($this->typeLabel) . ' booking ' . $c->booking_reference . ' from their account.')
            ->line('Service was due: ' . ($c->service_starts_at ? $c->service_starts_at->timezone('Asia/Kolkata')->format('j M Y, g:i A') . ' IST' : 'not set') . ' (' . number_format((float) $c->hours_before, 1) . ' hours ahead).')
            ->line('Paid: ₹' . number_format((float) $c->paid_amount, 2) . ' · Refund due under the policy: ₹' . number_format($refund, 2) . ' (' . $c->refund_percent . '%).');

        if ($c->reason) {
            $mail->line('Reason given: ' . $c->reason);
        }

        if ($refund > 0) {
            $mail->line('Please issue the refund from the Cashfree dashboard, then mark it processed in the admin panel.');
        }

        return $mail->salutation("Regards,\nPooja Go website");
    }
}