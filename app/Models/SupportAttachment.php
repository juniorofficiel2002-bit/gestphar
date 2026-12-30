<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportAttachment extends Model
{
    protected $fillable = [
        'support_message_id',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    protected $hidden = ['path'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(
            SupportMessage::class,
            'support_message_id'
        );
    }
}