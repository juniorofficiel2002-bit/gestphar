<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'reference',
        'user_id',
        'email',
        'phone',
        'amount',
        'currency',
        'status',
        'simplypaye_order_number',
        'updates_expires_at',

        // Promotions
        'promotion_code_id',
        'promotion_code',
        'original_amount',
        'discount_amount',
    ];

    protected $casts = [
        'updates_expires_at' => 'datetime',
        'amount' => 'decimal:2',
        'original_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function license(): HasOne
    {
        return $this->hasOne(License::class);
    }

    public function promotionCode(): BelongsTo
    {
        return $this->belongsTo(
            PromotionCode::class,
            'promotion_code_id'
        );
    }

    public function promotionRedemption(): HasOne
    {
        return $this->hasOne(PromotionRedemption::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function hasPromotion(): bool
    {
        return filled($this->promotion_code)
            && (float) $this->discount_amount > 0;
    }

    public function getOriginalPrice(): string
    {
        return (string) (
            $this->original_amount ?? $this->amount
        );
    }

    public function getDiscountPercentage(): float
    {
        $original = (float) $this->getOriginalPrice();

        if ($original <= 0) {
            return 0;
        }

        return round(
            ((float) $this->discount_amount / $original) * 100,
            2
        );
    }
}