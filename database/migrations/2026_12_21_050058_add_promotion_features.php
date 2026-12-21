<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_codes', function (Blueprint $table) {

            $table->id();

            $table->string('code', 50)->unique();

            $table->string('name', 150);

            $table->text('description')->nullable();

            $table->string('type', 20)->default('percentage');

            $table->decimal('value', 10, 2);

            $table->string('currency', 3)->nullable();

            $table->decimal('minimum_amount', 10, 2)
                ->nullable();

            $table->unsignedInteger('max_uses')->nullable();

            $table->unsignedInteger('max_uses_per_customer')
                ->nullable()
                ->default(1);

            $table->boolean('is_active')->default(false);

            $table->timestamp('starts_at')->nullable();

            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->index(['is_active', 'expires_at']);
        });

        Schema::table('orders', function (Blueprint $table) {

            $table->foreignId('promotion_code_id')
                ->nullable()
                ->constrained('promotion_codes')
                ->restrictOnDelete();

            $table->string('promotion_code', 50)->nullable();

            $table->decimal('original_amount', 10, 2)
                ->nullable();

            $table->decimal('discount_amount', 10, 2)
                ->default(0);
        });

        Schema::create('promotion_redemptions', function (Blueprint $table) {

            $table->id();

            $table->foreignId('promotion_code_id')
                ->constrained('promotion_codes')
                ->restrictOnDelete();

            $table->foreignId('order_id')
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('customer_email', 255);

            $table->string('customer_phone', 20);

            $table->string('currency', 3);

            $table->decimal('original_amount', 10, 2);

            $table->decimal('discount_amount', 10, 2);

            $table->decimal('final_amount', 10, 2);

            $table->string('status', 20)
                ->default('reserved');

            $table->timestamp('reserved_at')->nullable();

            $table->timestamp('redeemed_at')->nullable();

            $table->timestamp('released_at')->nullable();

            $table->timestamps();

            $table->index(['promotion_code_id', 'status']);

            $table->index(['promotion_code_id', 'customer_email']);

            $table->index(['promotion_code_id', 'customer_phone']);

            $table->index(['promotion_code_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_redemptions');

        Schema::table('orders', function (Blueprint $table) {

            $table->dropConstrainedForeignId('promotion_code_id');

            $table->dropColumn([
                'promotion_code',
                'original_amount',
                'discount_amount',
            ]);
        });

        Schema::dropIfExists('promotion_codes');
    }
};