<?php

return [
    // Temporary checkout reservation. Payment confirmation remains a separate phase.
    'slot_lock_minutes' => (int) env('BOOKING_SLOT_LOCK_MINUTES', 15),

    // Where the "customer cancelled a booking / refund due" email goes. Empty = no email
    // (the cancellation still shows in the admin panel under Cancellations & Refunds).
    'admin_alert_email' => env('BOOKING_ALERT_EMAIL'),
];