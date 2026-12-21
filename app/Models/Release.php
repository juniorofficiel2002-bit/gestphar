<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'file_size_mb' => 'decimal:2',
    ];

    public function isAvailable(): bool
    {
        return $this->is_published
            && filled($this->r2_file_path)
            && (
                $this->published_at === null
                || $this->published_at->lessThanOrEqualTo(now())
            )
            && (
                $this->available_until === null
                || $this->available_until->isFuture()
            );
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->whereNotNull('r2_file_path')
            ->where('r2_file_path', '!=', '')
            ->where(function (Builder $query) {
                $query
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->where(function (Builder $query) {
                $query
                    ->whereNull('available_until')
                    ->orWhere('available_until', '>', now());
            });
    }
}