<?php

namespace App\Notifications;

use App\Models\CustomerBookingCancellation;
use App\Models\PujariProfile;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email to the admin team when a customer cancels a booking from their
 * account. Any refund is paid by hand from the PayU dashboard and then
 * marked processed in the admin panel (Bookings > Cancellations & Refunds).
 */
class BookingCancelledAlert extends Notification
{
    public function __construct(
        private readonly CustomerBookingCancellation $cancellation,
        private readonly string $typeLabel,
        private readonly User $customer,
        private readonly ?PujariProfile $priest = null,
        private readonly bool $priestEmailed = false,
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

        $priest = $this->priest ? $this->priest->display_name . ($this->priest->user?->mobile ? ' (' . $this->priest->user->mobile . ')' : '') : null;
        $priestNote = $this->priestEmailed ? 'They are told by email.' : 'No email is saved for them, so please call to say it is cancelled.';
        if ($priest) {
            $mail->line('Priest: ' . $priest . '. ' . $priestNote);
        }

        if ($refund > 0) {
            $mail->line('Please issue the refund from the PayU dashboard, then mark it processed in the admin panel.');
        }

        $mail->salutation("Regards,\nPooja Go website");

        // Same content, shown on the Pooja Go email layout.
        $intro = $this->customer->name . ' cancelled ' . strtolower($this->typeLabel) . ' booking ' . $c->booking_reference . ' from their account.';

        return $mail->view('emails.admin.alert', [
            'heading' => $refund > 0 ? 'Refund due on a cancelled booking' : 'A booking was cancelled',
            'intro' => $intro,
            'preheader' => $intro,
            'details' => [
                'Booking' => $this->typeLabel . ' · ' . $c->booking_reference,
                'Customer' => $this->customer->name . ' (' . ($this->customer->email ?: $this->customer->mobile) . ')',
                'Service was due' => ($c->service_starts_at ? $c->service_starts_at->timezone('Asia/Kolkata')->format('j M Y, g:i A') . ' IST' : 'not set') . ' (' . number_format((float) $c->hours_before, 1) . ' hours ahead)',
                'Paid' => '₹' . number_format((float) $c->paid_amount, 2),
                'Refund due' => '₹' . number_format($refund, 2) . ' (' . $c->refund_percent . '%)',
                'Reason given' => $c->reason,
                'Priest' => $priest ? $priest . "\n" . $priestNote : null,
            ],
            'note' => $refund > 0 ? 'Please issue the refund from the PayU dashboard, then mark it processed in the admin panel.' : null,
            'adminUrl' => config('mail.admin_panel_url') ?: null,
        ]);
    }
}