<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_errors', function (Blueprint $table) {

            $table->id();

            // Identification.

            $table->uuid('reference')->unique();

            $table->string('fingerprint', 64)->unique();

            // Origine et gravite.

            $table->string('source', 50);

            $table->string('level', 20);

            $table->string('category', 100)->nullable();

            $table->string('error_code', 100)->nullable();

            // Diagnostic technique.

            $table->string('title');

            $table->text('message')->nullable();

            $table->string('exception_class')->nullable();

            $table->text('file')->nullable();

            $table->unsignedInteger('line')->nullable();

            $table->string('route')->nullable();

            $table->string('http_method', 10)->nullable();

            $table->unsignedSmallInteger('http_status')
                ->nullable();

            $table->string('environment', 50)->nullable();

            $table->string('application_version', 50)
                ->nullable();

            // Utilisateur et licence.

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('license_id')
                ->nullable()
                ->constrained('licenses')
                ->nullOnDelete();

            $table->string('installation_reference', 100)
                ->nullable();

            // Metadonnees filtrees.

            $table->json('metadata')->nullable();

            // Occurrences.

            $table->unsignedBigInteger('occurrences')
                ->default(1);

            $table->timestamp('first_seen_at');

            $table->timestamp('last_seen_at');

            // Resolution.

            $table->string('status', 30)
                ->default('open');

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('resolved_at')->nullable();

            $table->text('resolution_notes')->nullable();

            $table->timestamps();

            // Index de supervision.

            $table->index(['source', 'status']);

            $table->index(['level', 'status']);

            $table->index(['category', 'status']);

            $table->index(['status', 'last_seen_at']);

            $table->index(['user_id', 'last_seen_at']);

            $table->index(['license_id', 'last_seen_at']);

            $table->index(
                ['installation_reference', 'last_seen_at'],
                'app_errors_installation_seen_idx'
            );

            $table->index(['source', 'last_seen_at']);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_errors');
    }
};