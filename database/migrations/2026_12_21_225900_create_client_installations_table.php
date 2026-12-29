<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_installations', function (Blueprint $table) {

            $table->id();

            // Identification de l'installation.

            $table->uuid('reference')->unique();

            $table->foreignId('license_id')
                ->constrained('licenses')
                ->cascadeOnDelete();

            $table->string('machine_hash', 64);

            $table->string('installation_name')
                ->nullable();

            // Authentification sécurisée.

            $table->string('token_hash', 64)
                ->unique();

            $table->timestamp('token_issued_at')
                ->nullable();

            $table->timestamp('token_expires_at')
                ->nullable();

            $table->timestamp('token_revoked_at')
                ->nullable();

            // Informations techniques.

            $table->string('application_version', 50)
                ->nullable();

            $table->string('operating_system', 100)
                ->nullable();

            $table->string('architecture', 30)
                ->nullable();

            // Etat de fonctionnement.

            $table->string('health_status', 30)
                ->default('unknown');

            $table->boolean('database_available')
                ->nullable();

            $table->boolean('storage_available')
                ->nullable();

            $table->boolean('network_available')
                ->nullable();

            $table->boolean('backup_success')
                ->nullable();

            $table->boolean('sync_success')
                ->nullable();

            // Historique de fonctionnement.

            $table->timestamp('registered_at');

            $table->timestamp('last_seen_at')
                ->nullable();

            $table->timestamp('last_health_report_at')
                ->nullable();

            $table->timestamp('last_error_at')
                ->nullable();

            $table->timestamp('last_backup_at')
                ->nullable();

            $table->timestamp('last_sync_at')
                ->nullable();

            // Autorisations administratives.

            $table->boolean('is_enabled')
                ->default(true);

            $table->timestamp('monitoring_consent_at')
                ->nullable();

            $table->timestamp('monitoring_consent_revoked_at')
                ->nullable();

            $table->timestamp('disabled_at')
                ->nullable();

            $table->foreignId('disabled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('disabled_reason')
                ->nullable();

            // Metadonnees techniques filtrees.

            $table->json('metadata')
                ->nullable();

            $table->timestamps();

            // Index et contraintes.

            $table->unique([
                'license_id',
                'machine_hash',
            ]);

            $table->index([
                'health_status',
                'last_seen_at',
            ]);

            $table->index([
                'is_enabled',
                'last_seen_at',
            ]);

            $table->index('application_version');

            $table->index('last_health_report_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_installations');
    }
};