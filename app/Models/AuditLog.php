<?php

namespace App\Models;

use App\Services\AuditRetentionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class AuditLog extends Model
{
    // ============================================
    // PROTECTION DES ATTRIBUTS
    // ============================================

    protected $guarded = ['*'];

    // ============================================
    // CONVERSION DES ATTRIBUTS
    // ============================================

    protected $casts = [

        'metadata' => 'array',

    ];

    // ============================================
    // EVENEMENTS DU MODELE
    // ============================================

    protected static function booted(): void
    {
        static::created(function (AuditLog $auditLog): void {

            if (!config('audit.retention_enabled', false)) {

                return;
            }

            $auditLog->getConnection()->afterCommit(
                static function (): void {

                    try {

                        app(
                            AuditRetentionService::class
                        )->prune();

                    } catch (\Throwable $exception) {

                        Log::warning(

                            'GESTPHAR audit retention failed',

                            [

                                'exception' =>
                                    get_class($exception),

                            ]

                        );
                    }
                }
            );

        });
    }

    // ============================================
    // RELATION UTILISATEUR
    // ============================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(

            User::class

        );
    }
}