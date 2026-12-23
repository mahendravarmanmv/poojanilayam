<?php

namespace App\Models;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingSlotLock extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_slot_id',
		'booking_id',
        'user_id',
        'lock_token',
        'locked_at',
        'expires_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'locked_at' => 'datetime',
            'expires_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /** Locks that still hold a place in their slot. */
    public function scopeActive($query)
    {
        return $query->whereNull('released_at')
            ->where(fn ($open) => $open->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isActive(): bool
    {
        return $this->released_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function bookingSlot(): BelongsTo
    {
        return $this->belongsTo(BookingSlot::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
	
	public function booking(): BelongsTo
	{
    return $this->belongsTo(Booking::class);
	}
}
