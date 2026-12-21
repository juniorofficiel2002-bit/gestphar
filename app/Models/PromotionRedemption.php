<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRedemption extends Model
{
    public const RESERVED = 'reserved';

    public const REDEEMED = 'redeemed';

    public const RELEASED = 'released';

    protected $fillable = [
        'promotion_code_id',
        'order_id',
        'user_id',
        'customer_email',
        'customer_phone',
        'currency',
        'original_amount',
        'discount_amount',
        'final_amount',
        'status',
        'reserved_at',
        'redeemed_at',
        'released_at',
    ];

    protected $casts = [
        'original_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'reserved_at' => 'datetime',
        'redeemed_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    public function promotionCode(): BelongsTo
    {
        return $this->belongsTo(PromotionCode::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReserved(): bool
    {
        return $this->status === self::RESERVED;
    }

    public function isRedeemed(): bool
    {
        return $this->status === self::REDEEMED;
    }

    public function isReleased(): bool
    {
        return $this->status === self::RELEASED;
    }
}