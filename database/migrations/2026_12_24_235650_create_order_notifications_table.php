<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creer le registre des notifications commerciales.
     */
    public function up(): void
    {
        Schema::create(
            'order_notifications',
            function (Blueprint $table) {

                // ====================================
                // IDENTIFICATION
                // ====================================

                $table->id();

                $table->uuid('reference')
                    ->unique();

                // ====================================
                // COMMANDE CONCERNEE
                // ====================================

                $table->foreignId('order_id')
                    ->constrained('orders')
                    ->restrictOnDelete();

                // ====================================
                // TYPE DE NOTIFICATION
                // ====================================

                $table->string('type', 50)
                    ->default('order_confirmation');

                $table->string('channel', 30)
                    ->default('email');

                // ====================================
                // STATUT DU TRAITEMENT
                // ====================================

                $table->string('status', 30)
                    ->default('pending');

                // ====================================
                // LANGUE DU DESTINATAIRE
                // ====================================

                $table->string('locale', 10)
                    ->default('fr');

                // ====================================
                // CONFIDENTIALITE DU DESTINATAIRE
                // ====================================

                $table->char('recipient_hash', 64);

                // ====================================
                // PROTECTION CONTRE LES DOUBLONS
                // ====================================

                $table->string('idempotency_key', 100)
                    ->unique();

                // ====================================
                // GESTION DES TENTATIVES
                // ====================================

                $table->unsignedSmallInteger('attempts')
                    ->default(0);

                $table->unsignedSmallInteger('max_attempts')
                    ->default(5);

                // ====================================
                // RENVOI ADMINISTRATIF
                // ====================================

                $table->boolean('is_manual_resend')
                    ->default(false);

                $table->foreignId('requested_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->string('resend_reason', 500)
                    ->nullable();

                // ====================================
                // PLANIFICATION DES TENTATIVES
                // ====================================

                $table->timestamp('next_attempt_at')
                    ->nullable();

                $table->timestamp('last_attempt_at')
                    ->nullable();

                // ====================================
                // VERROUILLAGE DU TRAITEMENT
                // ====================================

                $table->timestamp('processing_started_at')
                    ->nullable();

                $table->uuid('processing_token')
                    ->nullable();

                // ====================================
                // RESULTAT DU TRAITEMENT
                // ====================================

                $table->timestamp('sent_at')
                    ->nullable();

                $table->timestamp('failed_at')
                    ->nullable();

                $table->timestamp('cancelled_at')
                    ->nullable();

                // ====================================
                // ERREUR NON CONFIDENTIELLE
                // ====================================

                $table->string('last_error_code', 100)
                    ->nullable();

                // ====================================
                // HISTORIQUE
                // ====================================

                $table->timestamps();

                $table->softDeletes();

                // ====================================
                // INDEX : HISTORIQUE DES COMMANDES
                // ====================================

                $table->index(
                    [
                        'order_id',
                        'type',
                        'status',
                    ],
                    'order_notifications_order_type_status_idx'
                );

                // ====================================
                // INDEX : NOTIFICATIONS A TRAITER
                // ====================================

                $table->index(
                    [
                        'status',
                        'next_attempt_at',
                    ],
                    'order_notifications_retry_idx'
                );

                // ====================================
                // INDEX : TRAITEMENTS BLOQUES
                // ====================================

                $table->index(
                    [
                        'status',
                        'processing_started_at',
                    ],
                    'order_notifications_processing_idx'
                );

                // ====================================
                // INDEX : HISTORIQUE DES ENVOIS
                // ====================================

                $table->index(
                    [
                        'status',
                        'sent_at',
                    ],
                    'order_notifications_sent_idx'
                );

                // ====================================
                // INDEX : ECHECS
                // ====================================

                $table->index(
                    [
                        'status',
                        'failed_at',
                    ],
                    'order_notifications_failed_idx'
                );

                // ====================================
                // INDEX : RENVOIS ADMINISTRATIFS
                // ====================================

                $table->index(
                    [
                        'is_manual_resend',
                        'created_at',
                    ],
                    'order_notifications_manual_idx'
                );

                // ====================================
                // INDEX : CORBEILLE GENERALE
                // ====================================

                $table->index(
                    'deleted_at',
                    'order_notifications_deleted_idx'
                );
            }
        );
    }

    /**
     * Annuler la creation du registre.
     */
    public function down(): void
    {
        Schema::dropIfExists(
            'order_notifications'
        );
    }
};