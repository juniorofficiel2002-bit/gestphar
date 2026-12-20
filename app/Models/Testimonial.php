<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['client_name', 'content', 'photo_path', 'is_published'];

    protected $casts = [
        'is_published' => 'boolean',
    ];
}