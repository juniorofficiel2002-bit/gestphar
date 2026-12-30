<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class LegalDocument extends Model
{
    protected $fillable = [
        'type',
        'locale',
        'version',
        'title',
        'content',
        'content_hash',
        'published_at',
        'published_by',
    ];

    protected $casts = [
        'version' => 'integer',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $document): void {

            if (
                $document->exists
                && $document->getOriginal('published_at') !== null
                && $document->isDirty()
            ) {
                throw new LogicException(
                    'PUBLISHED_LEGAL_DOCUMENT_IMMUTABLE'
                );
            }

            $document->content_hash = hash(
                'sha256',
                json_encode([
                    $document->type,
                    $document->locale,
                    $document->version,
                    $document->title,
                    $document->content,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'LEGAL_DOCUMENT_DELETE_PROHIBITED'
            );
        });
    }

    public static function current(
        string $type,
        string $locale
    ): ?self {
        return static::query()
            ->where('type', $type)
            ->where('locale', $locale)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('version')
            ->first();
    }
}