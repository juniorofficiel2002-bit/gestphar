<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'order_id', 'license_key', 'machine_id', 'reset_count',
        'max_resets', 'last_reset_at', 'activated_at',
    ];

    protected $casts = [
        'last_reset_at' => 'datetime',
        'activated_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function resetLogs(): HasMany
    {
        return $this->hasMany(ResetLog::class);
    }

    public function canReset(): bool
    {
        if ($this->reset_count >= $this->max_resets) {
            return false;
        }
        if ($this->last_reset_at && $this->last_reset_at->diffInHours(now()) < 24) {
            return false;
        }
        return true;
    }
}