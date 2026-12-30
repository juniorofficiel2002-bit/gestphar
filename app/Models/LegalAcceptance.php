<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class LegalAcceptance extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'legal_document_id',
        'user_id',
        'order_id',
        'context',
        'locale',
        'document_version',
        'content_hash',
        'accepted_at',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'document_version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'LEGAL_ACCEPTANCE_UPDATE_PROHIBITED'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'LEGAL_ACCEPTANCE_DELETE_PROHIBITED'
            );
        });
    }

    public function document()
    {
        return $this->belongsTo(
            LegalDocument::class,
            'legal_document_id'
        );
    }
}