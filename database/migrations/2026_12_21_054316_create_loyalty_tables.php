<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedBigInteger('points')->default(0);

            $table->unsignedBigInteger('lifetime_points')->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('loyalty_account_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('order_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('reference', 100)->unique();

            $table->string('type', 30);

            $table->bigInteger('points');

            $table->unsignedBigInteger('balance_after');

            $table->string('description', 255)->nullable();

            $table->timestamps();

            $table->unique(['order_id', 'type']);

            $table->index([
                'loyalty_account_id',
                'created_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');

        Schema::dropIfExists('loyalty_accounts');
    }
};