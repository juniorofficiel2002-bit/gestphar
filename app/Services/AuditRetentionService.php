<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditRetentionService
{
    // ============================================
    // CONFIGURATION
    // ============================================

    public const MAX_RECORDS = 90;

    // ============================================
    // NOMBRE TOTAL DES JOURNAUX
    // ============================================

    public function count(): int
    {
        if (!Schema::hasTable('audit_logs')) {

            return 0;
        }

        return DB::table('audit_logs')->count();
    }

    // ============================================
    // NOMBRE MAXIMAL AUTORISE
    // ============================================

    public function limit(): int
    {
        return self::MAX_RECORDS;
    }

    // ============================================
    // NOMBRE DE JOURNAUX EXCEDENTAIRES
    // ============================================

    public function excess(): int
    {
        return max(

            0,

            $this->count() - self::MAX_RECORDS

        );
    }

    // ============================================
    // NETTOYAGE DES ANCIENS JOURNAUX
    // ============================================

    public function prune(): int
    {
        if (!Schema::hasTable('audit_logs')) {

            return 0;
        }

        return DB::transaction(function (): int {

            $oldestRetained = DB::table('audit_logs')

                ->orderByDesc('created_at')

                ->orderByDesc('id')

                ->offset(self::MAX_RECORDS - 1)

                ->first([
                    'id',
                    'created_at',
                ]);

            if (!$oldestRetained) {

                return 0;
            }

            return DB::table('audit_logs')

                ->where(function ($query) use ($oldestRetained) {

                    $query

                        ->where(

                            'created_at',

                            '<',

                            $oldestRetained->created_at

                        )

                        ->orWhere(function ($query) use ($oldestRetained) {

                            $query

                                ->where(

                                    'created_at',

                                    '=',

                                    $oldestRetained->created_at

                                )

                                ->where(

                                    'id',

                                    '<',

                                    $oldestRetained->id

                                );

                        });

                })

                ->delete();

        });
    }

    // ============================================
    // STATISTIQUES
    // ============================================

    public function statistics(): array
    {
        $total = $this->count();

        return [

            'total' => $total,

            'limit' => self::MAX_RECORDS,

            'remaining' => max(

                0,

                self::MAX_RECORDS - $total

            ),

            'excess' => max(

                0,

                $total - self::MAX_RECORDS

            ),

            'limit_respected' =>

                $total <= self::MAX_RECORDS,

        ];
    }
}