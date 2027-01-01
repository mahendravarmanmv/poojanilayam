<?php

namespace App\Services\Meetings;

use App\Mail\AdminAlertMail;
use App\Mail\MeetingLinkMail;
use App\Models\Booking;
use App\Models\BookingMeeting;
use App\Models\GoogleMeetConnection;
use App\Models\PriestBooking;
use App\Models\PujariProfile;
use App\Support\SafeMail;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Website only, every few minutes (routes/console.php): makes the links Google could not give at
 * once, until the booking starts, and emails a link to whoever has not received it yet. Also
 * covers what the admin changed, and alerts the team when a link needs them.
 */
class MeetingLinkSender
{
    /** Stop starting new work after this many seconds, so a slow Google never piles up runs. */
    private const TIME_LIMIT = 45;

    public function __construct(private readonly BookingMeetings $meetings)
    {
    }

    /** @return int bookings looked at */
    public function run(): int
    {
        try {
            return (int) GoogleMeet::whenTablesExist(fn () => $this->work());
        } catch (Throwable $e) {
            Log::warning('Google Meet links could not be checked.', ['error' => class_basename($e), 'code' => (string) $e->getCode()]);

            return 0;
        }
    }

    private function work(): int
    {
        if (! BookingMeetings::active()) {
            return 0;
        }

        $started = microtime(true);
        $count = 0;
        // While Google cannot make links, waiting ones stay due and only finished ones are emailed.
        $canMake = ! GoogleMeet::connection()->needsReconnect();
        $due = BookingMeeting::query()->whereIn('status', $canMake ? [BookingMeeting::PENDING, BookingMeeting::READY] : [BookingMeeting::READY])
            ->where('next_attempt_at', '<=', now())->orderBy('next_attempt_at')->limit(50)->get();

        foreach ($due as $meeting) {
            if (microtime(true) - $started > self::TIME_LIMIT) {
                break;
            }
            if ($meeting->status === BookingMeeting::PENDING && ! $canMake) {
                continue;
            }

            $count++;
            $problem = $this->handle($meeting);
            $canMake = $canMake && ! ($problem && (new GoogleMeetException($problem))->isOutage());
        }

        $this->alertAboutConnection();

        return $count;
    }

    /** @return ?string why Google could not make the link */
    private function handle(BookingMeeting $meeting): ?string
    {
        $booking = $this->booking($meeting);
        if (! $booking?->booking_date || BookingMeetings::startsAt($booking)->isPast()) {
            BookingMeeting::query()->whereKey($meeting->id)->update(['next_attempt_at' => null]);

            return null;
        }

        $id = $meeting->id;
        $meeting = $this->meetings->sync($booking);

        if ($meeting?->status === BookingMeeting::READY) {
            $allSent = $this->send($booking, $meeting);
            BookingMeeting::query()->whereKey($meeting->id)->where('meeting_uri', $meeting->meeting_uri)
                ->update(['next_attempt_at' => $allSent ? null : now()->addMinutes(30)]);
        } elseif ($meeting?->status === BookingMeeting::PENDING) {
            $this->alertAboutBooking($booking, $meeting);

            return $meeting->last_error;
        } else {
            // No longer confirmed (completed, for example): nobody needs the link now.
            BookingMeeting::query()->whereKey($id)->update(['next_attempt_at' => null]);
        }

        return null;
    }

    /** @return bool false when an email could not leave and should be tried again */
    private function send(Booking|PriestBooking $booking, BookingMeeting $meeting): bool
    {
        $meet = BookingMeetings::details($booking);
        if (! $meet || ! $meet['url']) {
            return false;
        }

        $context = ['booking' => $booking instanceof PriestBooking ? $booking->booking_number : $booking->booking_id];
        $priest = $meeting->pujari_profile_id ? PujariProfile::query()->with('user')->find($meeting->pujari_profile_id) : null;
        $customer = $booking instanceof PriestBooking
            ? ($booking->email ?: $booking->user?->email)
            : ($booking->customerProfile?->user?->email ?: $booking->devotee_email);

        $waiting = false;
        foreach ([['customer', $customer, false, true], ['priest', $priest?->user?->email, true, $priest !== null]] as [$who, $email, $toPriest, $wanted]) {
            if (! $wanted || $meeting->{$who . '_emailed_at'} || SafeMail::cleanAddress($email) === null) {
                continue;
            }

            $sent = false;
            SafeMail::send($email, new MeetingLinkMail($booking, $meet, $toPriest), $context, function () use ($booking, $who, $meet, &$sent) {
                BookingMeetings::emailed($booking, $who, $meet['url']);
                $sent = true;
            });
            $waiting = $waiting || ! $sent;
        }

        return ! $waiting;
    }

    /** Once per booking: after several tries, or sooner when the pooja is about to start. */
    private function alertAboutBooking(Booking|PriestBooking $booking, BookingMeeting $meeting): void
    {
        if ($meeting->attempts < 4 && ! ($meeting->attempts >= 2 && now()->addHour()->gte(BookingMeetings::startsAt($booking)))) {
            return;
        }
        // An account problem gets its own single alert, not one for every booking.
        if ($meeting->last_error === 'invalid_grant' || ! BookingMeeting::query()->whereKey($meeting->id)->whereNull('alerted_at')->update(['alerted_at' => now()])) {
            return;
        }

        $number = $booking instanceof PriestBooking ? $booking->booking_number : $booking->booking_id;
        SafeMail::toAdmin(new AdminAlertMail(
            subjectText: 'ACTION NEEDED - no Google Meet link yet: ' . $number,
            heading: 'A booking has no Google Meet link yet',
            intro: 'The booking is confirmed, but Google Meet could not make its link after ' . $meeting->attempts . ' tries.',
            rows: ['Booking number' => $number, 'Date & time' => BookingMeetings::when($booking), 'Problem' => GoogleMeet::explain($meeting->last_error)],
            note: 'The website keeps trying until the pooja starts. You can also open the booking in the admin panel and press "Create link and email it".',
        ), ['booking' => $number]);
    }

    /** Once per connection: Google took the permission back, so no new link can be made. */
    private function alertAboutConnection(): void
    {
        $connection = GoogleMeet::connection();
        if (! $connection?->needsReconnect() || ! GoogleMeetConnection::query()->whereKey($connection->id)->whereNull('alerted_at')->update(['alerted_at' => now()])) {
            return;
        }

        SafeMail::toAdmin(new AdminAlertMail(
            subjectText: 'ACTION NEEDED - connect Google Meet again',
            heading: 'Google Meet needs to be connected again',
            intro: 'Google no longer accepts the permission of ' . $connection->account_email . ', so new bookings get no Google Meet link.',
            rows: ['Bookings waiting for a link' => (string) BookingMeeting::query()->where('status', BookingMeeting::PENDING)->whereNotNull('next_attempt_at')->count()],
            note: 'Open Settings, Google Meet in the admin panel and press Connect. The waiting links are then made and emailed by themselves.',
        ), ['meet' => 'connection']);
    }

    private function booking(BookingMeeting $meeting): Booking|PriestBooking|null
    {
        return $meeting->booking_type === 'priest' ? PriestBooking::query()->find($meeting->booking_id) : Booking::query()->find($meeting->booking_id);
    }
}
