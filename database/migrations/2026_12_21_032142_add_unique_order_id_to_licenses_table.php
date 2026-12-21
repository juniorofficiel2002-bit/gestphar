<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Garantir une seule licence par commande.
     */
    public function up(): void
    {
        // Vérifier l'absence de licences dupliquées
        // avant d'ajouter la contrainte d'unicité.

        $hasDuplicates = DB::table('licenses')
            ->select('order_id')
            ->groupBy('order_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new \RuntimeException(
                'Impossible de créer la contrainte : certaines commandes possèdent plusieurs licences.'
            );
        }

        Schema::table('licenses', function (Blueprint $table) {

            $table->unique(
                'order_id',
                'licenses_order_id_unique'
            );

        });
    }

    /**
     * Supprimer uniquement la contrainte ajoutée.
     */
    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {

            $table->dropUnique(
                'licenses_order_id_unique'
            );

        });
    }
};