<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasFactory;

    /** The customer's shopping cart. */
    public const STATUS_ACTIVE = 'active';

    /** One product chosen with Buy Now: checked out by itself, never shown as the shopping cart. */
    public const STATUS_BUY_NOW = 'buy_now';

    /** Carts an order can be placed from. */
    public const OPEN_STATUSES = [self::STATUS_ACTIVE, self::STATUS_BUY_NOW];

    protected $fillable = ['user_id', 'cart_token', 'status', 'currency_code'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
