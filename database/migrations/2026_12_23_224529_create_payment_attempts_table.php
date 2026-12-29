<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Créer le registre des tentatives de paiement.
     */
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {

            // ============================================
            // IDENTIFICATION
            // ============================================

            $table->id();

            $table->uuid('reference')
                ->unique();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->unsignedInteger('attempt_number');

            // ============================================
            // FOURNISSEUR DE PAIEMENT
            // ============================================

            $table->string('provider', 30)
                ->default('simplypaye');

            $table->string('mode', 20)
                ->default('sandbox');

            $table->string('payment_method', 30)
                ->default('mobile_money');

            $table->string('provider_order_number')
                ->nullable();

            $table->string('idempotency_key', 100)
                ->unique();

            // ============================================
            // INFORMATIONS FINANCIERES
            // ============================================

            $table->string('phone', 30);

            $table->decimal('amount', 10, 2);

            $table->string('currency', 3);

            // ============================================
            // ETAT DE LA TENTATIVE
            // ============================================

            $table->string('status', 30)
                ->default('created');

            $table->string('provider_status', 100)
                ->nullable();

            $table->string('failure_code', 100)
                ->nullable();

            $table->string('failure_reason', 500)
                ->nullable();

            // ============================================
            // VERIFICATION DU PAIEMENT
            // ============================================

            $table->boolean('is_simulation')
                ->nullable();

            $table->boolean('requires_review')
                ->default(false);

            $table->unsignedInteger('verification_count')
                ->default(0);

            $table->unsignedSmallInteger('last_http_status')
                ->nullable();

            // ============================================
            // DATES DU CYCLE DE PAIEMENT
            // ============================================

            $table->timestamp('initiated_at')
                ->nullable();

            $table->timestamp('submitted_at')
                ->nullable();

            $table->timestamp('confirmed_at')
                ->nullable();

            $table->timestamp('failed_at')
                ->nullable();

            $table->timestamp('cancelled_at')
                ->nullable();

            $table->timestamp('expired_at')
                ->nullable();

            $table->timestamp('last_checked_at')
                ->nullable();

            $table->timestamp('next_check_at')
                ->nullable();

            $table->timestamp('closed_at')
                ->nullable();

            // ============================================
            // HORODATAGE
            // ============================================

            $table->timestamps();

            // Compatibilité avec la corbeille générale.

            $table->softDeletes();

            // ============================================
            // CONTRAINTES D'UNICITE
            // ============================================

            $table->unique(
                ['order_id', 'attempt_number'],
                'payment_attempts_order_number_unique'
            );

            $table->unique(
                [
                    'provider',
                    'mode',
                    'provider_order_number',
                ],
                'payment_attempts_provider_transaction_unique'
            );

            // ============================================
            // INDEX DE RECHERCHE
            // ============================================

            $table->index(
                ['order_id', 'status'],
                'payment_attempts_order_status_index'
            );

            $table->index(
                ['status', 'next_check_at'],
                'payment_attempts_reconciliation_index'
            );

            $table->index(
                ['phone', 'created_at'],
                'payment_attempts_phone_history_index'
            );

            $table->index(
                ['currency', 'status'],
                'payment_attempts_currency_status_index'
            );

            $table->index(
                ['requires_review', 'status'],
                'payment_attempts_review_index'
            );

            $table->index(
                ['status', 'closed_at'],
                'payment_attempts_retention_index'
            );

        });
    }

    /**
     * Supprimer la structure des tentatives de paiement.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};