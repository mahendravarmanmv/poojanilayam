<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Schema;

class Pooja extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pooja_code',
        'pooja_category_id',
        'name',
        'slug',
        'short_description',
        'description',
        'duration_minutes',
        'status',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PoojaCategory::class, 'pooja_category_id');
    }

    public function gods(): BelongsToMany
    {
        return $this->belongsToMany(
            God::class,
            'god_poojas',
            'pooja_id',
            'god_id'
        )->withPivot([
            'sort_order',
            'is_primary',
            'is_active',
        ])->withTimestamps();
    }

    /** Priests ticked in the admin panel as performing this pooja. */
    public function priests(): BelongsToMany
    {
        return $this->belongsToMany(PujariProfile::class, 'pooja_priests', 'pooja_id', 'pujari_profile_id');
    }

    /** This pooja as offered by priests shown on the website, each with their own packages. */
    public function priestServices(): HasMany
    {
        return $this->hasMany(PujariService::class)->onWebsite()
            ->whereHas('pujariProfile', fn ($priest) => $priest
                ->where('is_active', true)->where('profile_status', '!=', 'incomplete')->where('verification_status', 'approved'));
    }

    /** False until deploy/pooja-priests.sql has been run, so nothing breaks before that. */
    public static function priestTicksAvailable(): bool
    {
        static $ok = null;

        try {
            return $ok ??= Schema::hasTable('pooja_priests');
        } catch (\Throwable) {
            return false;
        }
    }

    public function godPoojas(): HasMany
    {
        return $this->hasMany(GodPooja::class);
    }

    public function detail(): HasOne
    {
        return $this->hasOne(PoojaDetail::class);
    }

    public function pricing(): HasMany
    {
        return $this->hasMany(PoojaPricing::class);
    }

    public function extras(): HasMany
    {
        return $this->hasMany(PoojaExtra::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(PoojaMedia::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(PoojaRequirement::class);
    }

    public function templePoojas(): HasMany
    {
        return $this->hasMany(TemplePooja::class);
    }
	
	public function bookings(): HasMany
	{
		return $this->hasMany(Booking::class);
	}

	public function reviews(): MorphMany
	{
	return $this->morphMany(Review::class, 'reviewable');
	}
	
	public function pricings(): HasMany
	{
    return $this->hasMany(PoojaPricing::class, 'pooja_id');
	}

    /**
     * New address of a pooja whose old one no longer works: when no active pooja
     * uses $slug but exactly one active pooja uses "$slug-<number>" (the admin
     * adds such a suffix when the name was taken), return that slug.
     */
    public static function renamedSlug(string $slug): ?string
    {
        if ($slug === '' || static::query()->where('slug', $slug)->where('is_active', true)->where('status', 'active')->exists()) {
            return null;
        }

        $matches = static::query()
            ->where('slug', 'like', str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $slug) . '-%')
            ->where('is_active', true)
            ->where('status', 'active')
            ->limit(5)
            ->pluck('slug')
            ->filter(fn ($candidate) => preg_match('/^' . preg_quote($slug, '/') . '-\d+$/', (string) $candidate) === 1)
            ->values();

        return $matches->count() === 1 ? (string) $matches->first() : null;
    }
}
