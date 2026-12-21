<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionCode extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'currency',
        'minimum_amount',
        'max_uses',
        'max_uses_per_customer',
        'is_active',
        'starts_at',
        'expires_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'minimum_amount' => 'decimal:2',
        'max_uses' => 'integer',
        'max_uses_per_customer' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (PromotionCode $promotion) {

            $promotion->code = strtoupper(
                trim($promotion->code)
            );

        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromotionRedemption::class);
    }

    public function completedRedemptions(): HasMany
    {
        return $this->redemptions()
            ->where('status', 'redeemed');
    }

    public function reservedRedemptions(): HasMany
    {
        return $this->redemptions()
            ->where('status', 'reserved');
    }

    public function activeRedemptions(): HasMany
    {
        return $this->redemptions()
            ->whereIn('status', [
                'reserved',
                'redeemed',
            ]);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lte(now());
    }

    public function hasStarted(): bool
    {
        return $this->starts_at === null
            || $this->starts_at->lte(now());
    }

    public function isAvailable(): bool
    {
        return $this->is_active
            && $this->hasStarted()
            && !$this->isExpired();
    }

    public function usageCount(): int
    {
        return $this->completedRedemptions()->count();
    }

    public function reservationCount(): int
    {
        return $this->reservedRedemptions()->count();
    }

    public function remainingUses(): ?int
    {
        if ($this->max_uses === null) {
            return null;
        }

        return max(
            0,
            $this->max_uses
                - $this->activeRedemptions()->count()
        );
    }

    public function supportsCurrency(string $currency): bool
    {
        if (!in_array($currency, ['CDF', 'USD'], true)) {
            return false;
        }

        if ($this->currency !== null) {
            return $this->currency === $currency;
        }

        return $this->type === 'percentage'
            && $this->minimum_amount === null;
    }

    /**
     * Calcul en unités monétaires entières.
     *
     * Le système SimplyPaye actuel utilise des montants entiers.
     */
    public function calculateDiscount(
        int $amount,
        string $currency
    ): int {

        if ($amount < 1) {
            throw new \DomainException('Invalid amount.');
        }

        if (!$this->supportsCurrency($currency)) {
            throw new \DomainException('Invalid currency.');
        }

        if (
            $this->minimum_amount !== null
            && $amount < (float) $this->minimum_amount
        ) {
            throw new \DomainException('Minimum amount not reached.');
        }

        if ($this->type === 'percentage') {

            $basisPoints = (int) round(
                (float) $this->value * 100
            );

            if ($basisPoints < 1 || $basisPoints >= 10000) {
                throw new \DomainException('Invalid percentage.');
            }

            $discount = intdiv(
                $amount * $basisPoints,
                10000
            );

        } elseif ($this->type === 'fixed') {

            $value = (float) $this->value;

            if ($value < 1 || floor($value) !== $value) {
                throw new \DomainException('Invalid discount.');
            }

            $discount = (int) $value;

        } else {

            throw new \DomainException('Invalid promotion type.');

        }

        if ($discount < 1 || $discount >= $amount) {
            throw new \DomainException('Invalid final amount.');
        }

        return $discount;
    }
}