<?php

namespace App\Services\Email;

use App\Mail\AdminAlertMail;
use App\Mail\BookingCancelledMail;
use App\Mail\ContactEnquiryReceivedMail;
use App\Mail\DonationReceiptMail;
use App\Mail\PasswordChangedMail;
use App\Mail\PoojaBookingConfirmedMail;
use App\Mail\PriestBookingConfirmedMail;
use App\Mail\PriestBookingNoticeMail;
use App\Mail\PriestRegistrationReceivedMail;
use App\Mail\StoreOrderConfirmedMail;
use App\Mail\SupportTicketReceivedMail;
use App\Mail\TransactionalMail;
use App\Mail\WelcomeMail;
use App\Models\Booking;
use App\Models\CustomerBookingCancellation;
use App\Models\Donation;
use App\Models\Order;
use App\Models\PriestBooking;
use App\Models\PujariProfile;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Meetings\BookingMeetings;
use App\Support\SafeMail;
use Illuminate\Support\Facades\Log;

/**
 * Who gets which email, and when. Every method is safe to call from any flow: it never throws
 * (App\Support\SafeMail logs failures) and callers only call it on a real state change
 * (booking just confirmed, order just paid...), so repeated callbacks never send twice.
 */
class TransactionalEmails
{
    public static function welcome(User $user): void
    {
        self::run('welcome', function () use ($user) {
            SafeMail::send($user->email, new WelcomeMail($user), ['user_id' => $user->id]);
        });
    }

    /** @param  string  $via  "reset" or "account" */
    public static function passwordChanged(User $user, string $via): void
    {
        self::run('passwordChanged', function () use ($user, $via) {
            SafeMail::send($user->email, new PasswordChangedMail($user, $via), ['user_id' => $user->id]);
        });
    }

    public static function poojaBookingConfirmed(Booking $booking, bool $needsResolution = false, bool $chosenPriestTaken = false): void
    {
        self::run('poojaBookingConfirmed', function () use ($booking, $needsResolution, $chosenPriestTaken) {
            $booking->loadMissing(['assignments.pujariProfile.user', 'pooja', 'templePooja.pooja', 'templePooja.temple', 'address', 'extras', 'customerProfile.user']);
            $context = ['booking' => $booking->booking_id];

            $user = $booking->customerProfile?->user;
            $meet = $needsResolution ? null : BookingMeetings::details($booking);
            SafeMail::send($user?->email ?: $booking->devotee_email, new PoojaBookingConfirmedMail($booking, $needsResolution, $meet), $context,
                fn () => BookingMeetings::emailed($booking, 'customer', $meet['url'] ?? null));

            $details = PoojaBookingConfirmedMail::details($booking);
            unset($details['Your address']);
            $priest = $booking->assignedPriest();
            $emailed = ! $needsResolution && self::priestNotice($priest, $booking);
            $priestNote = match (true) {
                $priest !== null => 'The website assigned ' . $priest->display_name . '. ' . self::priestCallNote($emailed) . ' You can change the priest in the admin panel (Pooja Bookings).',
                $chosenPriestTaken => 'The devotee chose ' . $booking->requestedPriest()?->display_name . ', who is no longer available for this pooja at this time. Please call the devotee and assign another priest in the admin panel (Pooja Bookings).',
                default => 'No priest who performs this pooja was free at this time. Please assign one in the admin panel (Pooja Bookings). To let the website choose next time, tick the priests who perform this pooja on its page under Poojas.',
            };

            SafeMail::toAdmin(new AdminAlertMail(
                subjectText: ($needsResolution ? 'ACTION NEEDED - paid booking without a slot: ' : 'New pooja booking: ') . $booking->booking_id,
                heading: $needsResolution ? 'Paid booking needs a new slot' : 'New pooja booking',
                intro: $needsResolution
                    ? 'Payment was received but the slot was already full. Please call the customer to fix a new time or refund.'
                    : 'A pooja booking was paid and confirmed on the website.',
                rows: $details + [
                    'Customer' => self::who($user?->name ?: $booking->devotee_name, $user?->email ?: $booking->devotee_email, $user?->mobile ?: $booking->devotee_phone),
                    'Priest mobile' => $priest?->user?->mobile,
                    'Customer address' => PoojaBookingConfirmedMail::details($booking)['Your address'],
                    'Amount paid' => TransactionalMail::money($booking->total_amount),
                    'Customer notes' => $booking->customer_notes,
                ],
                note: $needsResolution ? 'The booking status is "payment received, pending resolution".' : $priestNote,
            ), $context);
        });
    }

    public static function priestBookingConfirmed(PriestBooking $booking): void
    {
        self::run('priestBookingConfirmed', function () use ($booking) {
            $booking->loadMissing(['pujariProfile.user', 'user']);
            $context = ['booking' => $booking->booking_number];
            $review = $booking->booking_status === 'payment_review';

            $meet = BookingMeetings::details($booking);
            SafeMail::send($booking->email ?: $booking->user?->email, new PriestBookingConfirmedMail($booking, $meet), $context,
                fn () => BookingMeetings::emailed($booking, 'customer', $meet['url'] ?? null));
            // Under review: the team confirms it in the admin panel first, and the priest is told then.
            $emailed = ! $review && self::priestNotice($booking->pujariProfile, $booking);

            $details = PriestBookingConfirmedMail::details($booking);
            $address = $details['Your address'];
            unset($details['Your address']);

            SafeMail::toAdmin(new AdminAlertMail(
                subjectText: ($review ? 'ACTION NEEDED - priest booking to review: ' : 'New priest booking: ') . $booking->booking_number,
                heading: $review ? 'Paid priest booking needs review' : 'New priest booking',
                intro: $review
                    ? 'Payment was received but the priest already had a booking at that time. Please confirm or cancel it.'
                    : 'A priest booking was paid and confirmed on the website.',
                rows: $details + [
                    'Customer' => self::who(trim($booking->first_name . ' ' . $booking->last_name), $booking->email, $booking->mobile),
                    'Customer address' => $address,
                    'Priest mobile' => $booking->pujariProfile?->user?->mobile,
                    'Amount paid' => TransactionalMail::money($booking->total_amount),
                ],
                note: $review ? 'Open Priest Bookings in the admin panel: status "payment review".' : self::priestCallNote($emailed),
            ), $context);
        });
    }

    public static function storeOrderConfirmed(Order $order): void
    {
        self::run('storeOrderConfirmed', function () use ($order) {
            $order->loadMissing(['items', 'addresses', 'customerProfile.user']);
            $context = ['order' => $order->order_id];
            $user = $order->customerProfile?->user;
            $paid = $order->payment_status === 'paid';

            // A payment that lands after the order was closed is for the team to refund, not a confirmation.
            if ($order->status !== 'cancelled') {
                SafeMail::send($user?->email, new StoreOrderConfirmedMail($order), $context);
            }

            $shipping = $order->addresses->firstWhere('address_type', 'shipping') ?? $order->addresses->first();

            SafeMail::toAdmin(new AdminAlertMail(
                subjectText: 'New store order: ' . $order->order_id . ' (' . TransactionalMail::money($order->total_amount) . ($paid ? ', paid' : ', COD') . ')',
                heading: 'New store order',
                intro: $paid ? 'A store order was paid online.' : 'A Cash on Delivery store order was placed.',
                rows: StoreOrderConfirmedMail::details($order) + [
                    'Customer' => self::who($user?->name, $user?->email, $shipping?->phone ?: $user?->mobile),
                    'Items' => $order->items->map(fn ($item) => $item->product_name . ' x ' . $item->quantity)->implode("\n"),
                    'Total' => TransactionalMail::money($order->total_amount),
                    'Ship to' => $shipping ? trim($shipping->city . ', ' . $shipping->state . ' ' . $shipping->postal_code, ', ') : null,
                    'Customer notes' => $order->customer_notes,
                ],
                note: $order->status === 'cancelled' ? 'This order had already been cancelled when the payment arrived. Review and refund if needed.' : null,
            ), $context);
        });
    }

    public static function donationReceived(Donation $donation): void
    {
        self::run('donationReceived', function () use ($donation) {
            $donation->loadMissing(['donationType', 'donationCampaign', 'receipt', 'customerProfile.user']);
            $context = ['donation' => $donation->donation_id];
            $email = $donation->donor_email ?: $donation->customerProfile?->user?->email;

            SafeMail::send($email, new DonationReceiptMail($donation), $context);

            $details = DonationReceiptMail::details($donation);
            unset($details['Donor']);

            SafeMail::toAdmin(new AdminAlertMail(
                subjectText: 'New donation: ' . $donation->donation_id . ' (' . TransactionalMail::money($donation->amount) . ')',
                heading: 'New donation',
                intro: 'A donation was paid on the website.',
                rows: ['Amount' => TransactionalMail::money($donation->amount)] + $details + [
                    'Donor' => self::who($donation->donor_name, $email, $donation->donor_mobile),
                    'Anonymous' => $donation->is_anonymous ? 'Yes, do not publish the name' : null,
                ],
                replyToAddress: SafeMail::cleanAddress($email),
                replyToName: $donation->donor_name,
            ), $context);
        });
    }

    public static function bookingCancelled(User $user, CustomerBookingCancellation $record, string $typeLabel, ?string $serviceName): void
    {
        self::run('bookingCancelled', function () use ($user, $record, $typeLabel, $serviceName) {
            SafeMail::send($user->email, new BookingCancelledMail($record, $typeLabel, (string) $user->name, $serviceName), [
                'cancellation' => $record->id,
            ]);
        });
    }

    /** @param  array{name: string, email: string, mobile: string, reason: string, subject: string, message: string}  $enquiry */
    public static function contactEnquiry(array $enquiry): void
    {
        self::run('contactEnquiry', function () use ($enquiry) {
            SafeMail::send($enquiry['email'], new ContactEnquiryReceivedMail($enquiry), ['contact' => 'enquiry']);

            SafeMail::toAdmin(new AdminAlertMail(
                subjectText: 'New enquiry: ' . $enquiry['subject'],
                heading: 'New Contact Us enquiry',
                intro: $enquiry['name'] . ' sent a message from the Contact Us page.',
                rows: [
                    'From' => self::who($enquiry['name'], $enquiry['email'], $enquiry['mobile']),
                    'About' => $enquiry['reason'],
                    'Subject' => $enquiry['subject'],
                    'Message' => $enquiry['message'],
                ],
                note: 'Reply to this email to answer the customer directly.',
                replyToAddress: SafeMail::cleanAddress($enquiry['email']),
                replyToName: $enquiry['name'],
            ), ['contact' => 'enquiry']);
        });
    }

    public static function supportTicket(SupportTicket $ticket, User $user, ?string $category, string $email, string $mobile): void
    {
        self::run('supportTicket', function () use ($ticket, $user, $category, $email, $mobile) {
            $context = ['ticket' => $ticket->ticket_id];

            SafeMail::send($email, new SupportTicketReceivedMail($ticket, (string) $user->name, $category), $context);

            SafeMail::toAdmin(new AdminAlertMail(
                subjectText: 'New support ticket: ' . $ticket->ticket_id . ' - ' . $ticket->subject,
                heading: 'New support ticket',
                intro: $user->name . ' raised a support ticket from their account.',
                rows: [
                    'Ticket' => $ticket->ticket_id,
                    'From' => self::who($user->name, $email, $mobile),
                    'Issue type' => $category,
                    'Related reference' => $ticket->reference_id,
                    'Subject' => $ticket->subject,
                    'Description' => $ticket->description,
                ],
                note: 'Answer it from Support > Tickets in the admin panel so the customer sees the reply on the ticket.',
            ), $context);
        });
    }

    /** Building or sending an email must never break the flow that triggered it. */
    /** A priest registered at /join-as-priest: thank-you to the priest, and an alert so the team can call and approve. */
    public static function priestRegistered(PujariProfile $priest): void
    {
        self::run('priestRegistered', function () use ($priest) {
            $priest->loadMissing(['user', 'experiences', 'languages.language', 'services.packages', 'services.pooja']);
            $context = ['priest' => $priest->pujari_number];
            $email = $priest->user?->email;

            SafeMail::send($email, new PriestRegistrationReceivedMail($priest), $context);

            SafeMail::toAdmin(new AdminAlertMail(
                subjectText: 'New priest registration: ' . $priest->display_name,
                heading: 'New priest registration',
                intro: $priest->display_name . ' registered on the website and is waiting for approval.',
                rows: ['Name' => $priest->display_name, 'Email' => $email]
                    + PriestRegistrationReceivedMail::details($priest)
                    + ['About' => $priest->bio],
                note: 'Hidden from the website until you approve it: admin panel, Priests, Manage Priests.',
                replyToAddress: SafeMail::cleanAddress($email),
                replyToName: $priest->display_name,
            ), $context);
        });
    }

    /**
     * A priest edited their details through the private link: an alert so the team can check them.
     *
     * @param  array<int, string>  $details  keys of PriestUpdate::DETAILS
     */
    public static function priestEditedDetails(PujariProfile $priest, array $details): void
    {
        self::run('priestEditedDetails', fn () => SafeMail::toAdmin(new AdminAlertMail(
            subjectText: 'Priest changed details: ' . $priest->display_name,
            heading: 'A priest changed their details',
            intro: $priest->display_name . ' sent new details and is waiting for you to accept them.',
            rows: [
                'Name' => $priest->display_name,
                'Priest number' => $priest->pujari_number,
                'Changed' => implode(', ', array_intersect_key(\App\Models\PriestUpdate::DETAILS, array_flip($details))),
            ],
            note: 'Nothing changes on the website until you accept it. See the old and new details in the admin panel, Priests, Manage Priests.',
        ), ['priest' => $priest->pujari_number]));
    }

    /**
     * Emails a priest about a booking (new or cancelled).
     *
     * @return bool false when the priest has no usable email, so the team must call
     */
    public static function priestNotice(?PujariProfile $priest, Booking|PriestBooking $booking, bool $cancelled = false): bool
    {
        $sent = false;

        self::run('priestNotice', function () use ($priest, $booking, $cancelled, &$sent) {
            $meet = $cancelled ? null : BookingMeetings::details($booking);
            $sent = $priest !== null && SafeMail::send($priest->user?->email, new PriestBookingNoticeMail($priest, $booking, $cancelled, $meet), [
                'booking' => $booking instanceof PriestBooking ? $booking->booking_number : $booking->booking_id,
                'priest' => $priest->pujari_number,
            ], fn () => BookingMeetings::emailed($booking, 'priest', $meet['url'] ?? null));
        });

        return $sent;
    }

    private static function priestCallNote(bool $emailed): string
    {
        return $emailed
            ? 'The booking details go to the priest by email. Please also call to check that they are available.'
            : 'This priest has no email saved, so please call them with the date and time.';
    }

    private static function run(string $email, \Closure $build): void
    {
        try {
            $build();
        } catch (\Throwable $e) {
            Log::warning('Transactional email could not be prepared.', [
                'email' => $email,
                'error' => class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 300),
            ]);
        }
    }

    private static function who(?string $name, ?string $email, ?string $phone): string
    {
        return collect([$name, $email, $phone])->filter(fn ($part) => filled($part))->implode("\n");
    }
}
