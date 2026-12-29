<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    protected $fillable = [

        'source_hash',

        'source_locale',

        'target_locale',

        'source_text',

        'translated_text',

        'provider',

        'is_manual',

        'translated_at',

    ];

    protected function casts(): array
    {
        return [

            'is_manual' => 'boolean',

            'translated_at' => 'datetime',

        ];
    }

    public function scopeManual(
        Builder $query
    ): Builder {

        return $query->where(
            'is_manual',
            true
        );
    }

    public function scopeAutomatic(
        Builder $query
    ): Builder {

        return $query->where(
            'is_manual',
            false
        );
    }

    public function scopeForLocale(
        Builder $query,
        string $locale
    ): Builder {

        return $query->where(
            'target_locale',
            $locale
        );
    }
}