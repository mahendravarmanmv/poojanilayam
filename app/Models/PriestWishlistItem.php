<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A priest a customer saved to their wishlist from the Priests page. */
class PriestWishlistItem extends Model
{
    protected $fillable = ['user_id', 'pujari_profile_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function priest(): BelongsTo
    {
        return $this->belongsTo(PujariProfile::class, 'pujari_profile_id');
    }
}
