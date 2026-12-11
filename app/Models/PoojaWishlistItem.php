<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A pooja a customer saved to their wishlist from the Poojas page. */
class PoojaWishlistItem extends Model
{
    protected $fillable = ['user_id', 'pooja_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pooja(): BelongsTo
    {
        return $this->belongsTo(Pooja::class);
    }
}
