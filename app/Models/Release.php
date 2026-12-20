<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Release extends Model
{
    protected $fillable = [
        'version',
        'title',
        'changelog',
        'r2_file_path',
        'file_size_mb',
        'available_until',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'available_until' => 'datetime',
    ];
}