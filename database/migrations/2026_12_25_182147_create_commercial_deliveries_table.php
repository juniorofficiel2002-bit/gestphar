<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'commercial_deliveries',
            function (Blueprint $table): void {

                $table->id();

                // ============================================
                // COMMANDE
                // ============================================

                $table->foreignId('order_id')
                    ->unique()
                    ->constrained('orders')
                    ->restrictOnDelete();

                // ============================================
                // ETAT GENERAL
                // ============================================

                $table->string('status', 32)
                    ->default('pending');

                // ============================================
                // LIVRAISON DE LA LICENCE
                // ============================================

                $table->string('license_status', 32)
                    ->default('pending');

                $table->timestamp('license_completed_at')
                    ->nullable();

                // ============================================
                // PROGRAMME DE FIDELITE
                // ============================================

                $table->string('loyalty_status', 32)
                    ->default('pending');

                $table->timestamp('loyalty_completed_at')
                    ->nullable();

                // ============================================
                // NOTIFICATION COMMERCIALE
                // ============================================

                $table->string('notification_status', 32)
                    ->default('pending');

                $table->timestamp('notification_registered_at')
                    ->nullable();

                // ============================================
                // RECUPERATION DES TRAITEMENTS
                // ============================================

                $table->unsignedInteger('attempts')
                    ->default(0);

                $table->unsignedInteger('max_attempts')
                    ->default(5);

                $table->timestamp('last_attempt_at')
                    ->nullable();

                $table->timestamp('next_attempt_at')
                    ->nullable();

                $table->timestamp('processing_started_at')
                    ->nullable();

                $table->string('processing_token', 64)
                    ->nullable()
                    ->unique();

                // ============================================
                // GESTION DES INCIDENTS
                // ============================================

                $table->boolean('requires_review')
                    ->default(false);

                $table->string('last_error_code', 100)
                    ->nullable();

                // ============================================
                // FINALISATION
                // ============================================

                $table->timestamp('completed_at')
                    ->nullable();

                $table->timestamps();

                // ============================================
                // INDEX
                // ============================================

                $table->index([
                    'status',
                    'next_attempt_at',
                ], 'commercial_delivery_recovery_idx');

                $table->index([
                    'requires_review',
                    'status',
                ], 'commercial_delivery_review_idx');

                $table->index([
                    'status',
                    'processing_started_at',
                ], 'commercial_delivery_processing_idx');
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'commercial_deliveries'
        );
    }
};