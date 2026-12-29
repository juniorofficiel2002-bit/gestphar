<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajouter les informations de confirmation
     * automatique et manuelle des paiements.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {

            // ========================================
            // ORIGINE DE LA CONFIRMATION
            // ========================================

            $table->string('confirmation_source', 30)
                ->nullable();

            // ========================================
            // ADMINISTRATEUR RESPONSABLE
            // ========================================

            $table->foreignId('confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // ========================================
            // INFORMATIONS DE CONFIRMATION
            // ========================================

            $table->timestamp('confirmed_at')
                ->nullable();

            $table->text('confirmation_reason')
                ->nullable();

            // ========================================
            // VERIFICATION FINANCIERE SIMPLYPAYE
            // ========================================

            $table->boolean('provider_verified')
                ->default(false);

            $table->timestamp('provider_verified_at')
                ->nullable();

            // ========================================
            // TRAITEMENT DES POINTS DE FIDELITE
            // ========================================

            $table->timestamp('loyalty_rewarded_at')
                ->nullable();

            // ========================================
            // CONFIRMATION PAR E-MAIL
            // ========================================

            $table->timestamp('confirmation_email_sent_at')
                ->nullable();

            // ========================================
            // INDEX DE RECHERCHE
            // ========================================

            $table->index(
                ['confirmation_source', 'confirmed_at'],
                'orders_confirmation_source_date_index'
            );

            $table->index(
                ['provider_verified', 'status'],
                'orders_provider_verification_index'
            );

            $table->index(
                ['status', 'confirmed_at'],
                'orders_confirmation_status_index'
            );

        });
    }

    /**
     * Annuler les modifications.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {

            $table->dropIndex(
                'orders_confirmation_source_date_index'
            );

            $table->dropIndex(
                'orders_provider_verification_index'
            );

            $table->dropIndex(
                'orders_confirmation_status_index'
            );

            $table->dropConstrainedForeignId(
                'confirmed_by'
            );

            $table->dropColumn([

                'confirmation_source',

                'confirmed_at',

                'confirmation_reason',

                'provider_verified',

                'provider_verified_at',

                'loyalty_rewarded_at',

                'confirmation_email_sent_at',

            ]);

        });
    }
};