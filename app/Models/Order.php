<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'email', 'phone', 'amount', 'currency',
        'status', 'simplypaye_order_number', 'updates_expires_at',
    ];

    protected $casts = [
        'updates_expires_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function license(): HasOne
    {
        return $this->hasOne(License::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}