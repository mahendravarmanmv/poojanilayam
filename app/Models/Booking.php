<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_profile_id',
        'temple_pooja_id',
        'pooja_id',
        'pooja_pricing_id',
        'package_name',
        'package_description',
        'package_includes_samagri',
        'booking_slot_id',
        'currency_id',
        'booking_id',
        'reference_id',
        'service_mode',
        'status',
        'booking_date',
        'devotee_name',
        'devotee_phone',
        'devotee_email',
        'devotee_dob',
        'start_time',
        'end_time',
        'duration_minutes',
        'timezone',
        'pooja_amount',
        'extras_amount',
        'discount_amount',
        'tax_amount',
        'tax_details',
        'total_amount',
        'payment_confirmed_at',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
        'customer_notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'duration_minutes' => 'integer',
            'devotee_dob' => 'date',
            'package_includes_samagri' => 'boolean',
            'pooja_amount' => 'decimal:2',
            'extras_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'tax_details' => 'array',
            'total_amount' => 'decimal:2',
            'payment_confirmed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class);
    }

    /** Includes a pooja removed from the catalogue later, so old bookings keep its name. */
    public function pooja(): BelongsTo
    {
        return $this->belongsTo(Pooja::class, 'pooja_id')->withTrashed();
    }

    /** Whether the unpaid booking still holds its slot (the time allowed for paying). */
    public function isHoldingSlot(): bool
    {
        return $this->status === 'pending_payment'
            && $this->slotLocks->contains(fn (BookingSlotLock $lock) => $lock->isActive());
    }

    /** False only on a database without the bookings.tax_details column. */
    public static function supportsTaxDetails(): bool
    {
        static $supported = null;

        return $supported ??= \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'tax_details');
    }

    /** False until deploy/pooja-times.sql has been run. Until then the time saved with the pooja is used, as before. */
    public static function supportsDuration(): bool
    {
        static $supported = null;

        return $supported ??= \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'duration_minutes');
    }

    /** The minutes column for queries on "bookings as b" joined with "poojas as p". */
    public static function minutesColumn(): string
    {
        return self::supportsDuration() ? 'b.duration_minutes' : 'p.duration_minutes';
    }

    /** Minutes the priest of this booking takes, as saved when they were chosen or assigned. Null: not known. */
    public function poojaMinutes(): ?int
    {
        return (self::supportsDuration() ? $this->duration_minutes : ($this->pooja ?? $this->templePooja?->pooja)?->duration_minutes) ?: null;
    }

    /**
     * How the pooja is performed, in the words shown to customers and priests (null: not known).
     *
     * New bookings save "online" (App\Services\Booking\ServiceMode). Older ones booked directly carry
     * the database default "offline", but they are performed online too.
     * Wording only: refunds read service_mode itself (App\Services\Account\BookingCancellation).
     */
    public function serviceModeLabel(): ?string
    {
        $mode = strtolower(trim((string) $this->service_mode));
        $direct = $this->pooja_id && ! $this->temple_pooja_id;

        return match ($mode) {
            '' => $direct ? 'Online' : null,
            'offline' => $direct ? 'Online' : 'At the temple',
            'temple' => 'At the temple',
            'online', 'virtual' => 'Online',
            'home', 'at_home' => 'At your home',
            'hybrid' => 'Temple or online',
            default => \Illuminate\Support\Str::headline($mode),
        };
    }

    public function templePooja(): BelongsTo
    {
        return $this->belongsTo(TemplePooja::class);
    }

    public function bookingSlot(): BelongsTo
    {
        return $this->belongsTo(BookingSlot::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class);
    }

    public function slotLocks(): HasMany
    {
        return $this->hasMany(BookingSlotLock::class, 'booking_id', 'id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }

    /** The priest who performs this pooja (not one the devotee has only asked for). */
    public function assignedPriest(): ?PujariProfile
    {
        return $this->assignments->first(fn ($item) => $item->is_primary && $item->status !== BookingAssignment::REQUESTED)?->pujariProfile;
    }

    /** The priest the devotee picked, while the booking is not settled yet. */
    public function requestedPriest(): ?PujariProfile
    {
        return $this->assignments->first(fn ($item) => $item->status === BookingAssignment::REQUESTED)?->pujariProfile;
    }

    public function sankalpam(): HasOne
    {
        return $this->hasOne(BookingSankalpam::class);
    }

    public function extras(): HasMany
    {
        return $this->hasMany(BookingExtra::class);
    }

    public function address(): HasOne
    {
        return $this->hasOne(BookingAddress::class);
    }

    public function cancellations(): HasMany
    {
        return $this->hasMany(BookingCancellation::class);
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(BookingReschedule::class);
    }
	public function payments(): HasMany
	{
    return $this->hasMany(BookingPayment::class);
	}
}
