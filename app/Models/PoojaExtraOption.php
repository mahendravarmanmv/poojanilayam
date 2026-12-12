<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoojaExtraOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'pooja_extra_id',
        'name',
        'code',
        'description',
        'price',
        'currency_id',
        'sort_order',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sort_order' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function poojaExtra(): BelongsTo
    {
        return $this->belongsTo(PoojaExtra::class);
    }

    /** Same relation as poojaExtra(); the booking service loads it by this name. */
    public function extra(): BelongsTo
    {
        return $this->belongsTo(PoojaExtra::class, 'pooja_extra_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
