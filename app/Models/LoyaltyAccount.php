<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyAccount extends Model
{
    protected $fillable = [
        'user_id',
        'points',
        'lifetime_points',
        'is_active',
    ];

    protected $casts = [
        'points' => 'integer',
        'lifetime_points' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function level(): string
    {
        return match (true) {
            $this->lifetime_points >= 2000 => 'platinum',
            $this->lifetime_points >= 1000 => 'gold',
            $this->lifetime_points >= 500 => 'silver',
            default => 'bronze',
        };
    }

    public function canSpend(int $points): bool
    {
        return $this->is_active
            && $points > 0
            && $this->points >= $points;
    }
}