<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A booking (pooja, priest or astrology) the customer cancelled from their
 * account, with the refund the cancellation policy gives them.
 */
class CustomerBookingCancellation extends Model
{
    public const REFUND_NOT_APPLICABLE = 'not_applicable';
    public const REFUND_PENDING = 'pending';
    public const REFUND_PROCESSED = 'processed';

    protected $fillable = [
        'booking_type',
        'booking_id',
        'booking_reference',
        'user_id',
        'previous_status',
        'reason',
        'service_starts_at',
        'hours_before',
        'policy_rule',
        'refund_percent',
        'paid_amount',
        'refund_amount',
        'refund_status',
        'refund_reference',
        'admin_remarks',
        'processed_by_user_id',
        'refund_processed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'service_starts_at' => 'datetime',
        'hours_before' => 'decimal:2',
        'refund_percent' => 'integer',
        'paid_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'refund_processed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** [label, tone] of the refund for the customer pages. */
    public function refundLabel(): array
    {
        return match ($this->refund_status) {
            self::REFUND_PENDING => ['Refund pending', 'warning'],
            self::REFUND_PROCESSED => ['Refunded', 'success'],
            default => ['No refund due', 'secondary'],
        };
    }
}
