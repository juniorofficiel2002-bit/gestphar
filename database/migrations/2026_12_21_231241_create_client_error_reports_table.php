<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_error_reports', function (Blueprint $table) {

            $table->id();

            $table->foreignId('client_installation_id')
                ->constrained('client_installations')
                ->cascadeOnDelete();

            $table->foreignId('application_error_id')
                ->nullable()
                ->constrained('application_errors')
                ->nullOnDelete();

            $table->uuid('report_id');

            $table->timestamp('occurred_at');

            $table->timestamp('received_at');

            $table->timestamps();

            $table->unique([
                'client_installation_id',
                'report_id',
            ]);

            $table->index('received_at');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_error_reports');
    }
};