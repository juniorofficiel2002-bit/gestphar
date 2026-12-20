<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResetLog extends Model
{
    protected $fillable = ['license_id', 'reset_by', 'ip_address'];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}