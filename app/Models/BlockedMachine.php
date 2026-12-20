<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedMachine extends Model
{
    protected $fillable = [
        'license_id', 'machine_id', 'reason', 'unlock_code', 'blocked_at', 'unlocked_at',
    ];

    protected $casts = [
        'blocked_at' => 'datetime',
        'unlocked_at' => 'datetime',
    ];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}