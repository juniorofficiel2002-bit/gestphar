<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email');
            $table->string('phone');
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('CDF');
            $table->enum('status', ['pending', 'paid', 'failed', 'blocked'])->default('pending');
            $table->string('simplypaye_order_number')->nullable();
            $table->timestamp('updates_expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};