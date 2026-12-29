<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME =
        'orders_simplypaye_order_number_unique';

    // ============================================
    // APPLICATION DE LA MIGRATION
    // ============================================

    public function up(): void
    {
        // Verifier les transactions existantes.
        // Ne jamais supprimer automatiquement
        // une preuve financiere dupliquee.

        $duplicatesExist = DB::table('orders')

            ->whereNotNull(
                'simplypaye_order_number'
            )

            ->select('simplypaye_order_number')

            ->groupBy('simplypaye_order_number')

            ->havingRaw('COUNT(*) > 1')

            ->exists();

        if ($duplicatesExist) {

            throw new \RuntimeException(
                'GESTPHAR: duplicate provider transactions require reconciliation.'
            );
        }

        // Refuser les identifiants vides.
        // Une transaction inexistante doit etre NULL.

        $invalidReferencesExist = DB::table('orders')

            ->whereNotNull(
                'simplypaye_order_number'
            )

            ->whereRaw(
                "TRIM(simplypaye_order_number) = ''"
            )

            ->exists();

        if ($invalidReferencesExist) {

            throw new \RuntimeException(
                'GESTPHAR: invalid provider transaction references detected.'
            );
        }

        // Ajouter la protection SQL.

        Schema::table(
            'orders',
            function (Blueprint $table): void {

                $table->unique(
                    'simplypaye_order_number',
                    self::INDEX_NAME
                );

            }
        );
    }

    // ============================================
    // ANNULATION DE LA MIGRATION
    // ============================================

    public function down(): void
    {
        Schema::table(
            'orders',
            function (Blueprint $table): void {

                $table->dropUnique(
                    self::INDEX_NAME
                );

            }
        );
    }
};