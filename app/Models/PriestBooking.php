<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriestBooking extends Model
{
    protected $fillable = [
        'booking_number',
        'pujari_profile_id',
        'pujari_service_id',
        'pujari_service_package_id',
        'pujari_availability_id',
        'booking_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'first_name',
        'last_name',
        'email',
        'mobile',
        'address',
        'city',
        'state',
        'pincode',
        'sankalpam',
        'service_name',
        'service_amount',
        'tax_details',
        'tax_amount',
        'total_amount',
        'booking_status',
        'payment_status',
        'payment_expires_at',
        'terms_accepted_at',
        'service_mode',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'duration_minutes' => 'integer',
            'service_amount' => 'decimal:2',
            'tax_details' => 'array',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'payment_expires_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
        ];
    }

    public function pujariProfile(): BelongsTo
    {
        return $this->belongsTo(PujariProfile::class);
    }

    public function pujariService(): BelongsTo
    {
        return $this->belongsTo(PujariService::class);
    }

    public function pujariAvailability(): BelongsTo
    {
        return $this->belongsTo(PujariAvailability::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(
            PriestBookingPayment::class,
            'priest_booking_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * True once migration 2026_12_14_000101 (priest_bookings.user_id) has run.
     * Lets the code go live before the migration without SQL errors.
     */
    public static function supportsUserLink(): bool
    {
        static $supported = null;

        if ($supported === null) {
            try {
                $supported = \Illuminate\Support\Facades\Schema::hasColumn('priest_bookings', 'user_id');
            } catch (\Throwable) {
                $supported = false;
            }
        }

        return $supported;
    }

    /** True once migration 2027_01_01_000201 (priest_bookings.service_mode) has run. */
    public static function supportsServiceMode(): bool
    {
        static $supported = null;

        try {
            return $supported ??= \Illuminate\Support\Facades\Schema::hasColumn('priest_bookings', 'service_mode');
        } catch (\Throwable) {
            return false;
        }
    }
}
