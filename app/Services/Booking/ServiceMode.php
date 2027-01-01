<?php

namespace App\Services\Booking;

/**
 * How a booking is performed. This is the one place that decides it for new bookings, and the saved
 * mode decides the refund rule (App\Services\Account\BookingCancellation):
 *
 *  - online modes: cancelled more than 24 hours before 100% back, otherwise nothing;
 *  - anything else, also "offline" and empty: the home-visit rule (72 and 24 hours). Bookings made
 *    before poojas and priest services moved to the online rule have these values and keep that rule.
 *
 * When home visits return, answer "home" here for those bookings. Refunds and the wording in emails
 * and pages then follow by themselves; BookingMeetings::needsLink() (website and admin) must then
 * leave out priest bookings with that mode.
 */
final class ServiceMode
{
    public const ONLINE = 'online';

    /** Saved modes of a service performed online. */
    public const ONLINE_MODES = ['online', 'virtual', 'digital', 'live', 'live_stream', 'remote', 'e_pooja'];

    /** The mode saved on a pooja or priest booking made now. All of them are online for now. */
    public static function forNewBooking(): string
    {
        return self::ONLINE;
    }

    public static function isOnline(?string $mode): bool
    {
        return in_array(strtolower(trim((string) $mode)), self::ONLINE_MODES, true);
    }
}
