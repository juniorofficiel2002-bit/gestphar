<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_conversations', function (Blueprint $table) {

            $table->id();

            $table->string('reference', 50)->unique();

            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('order_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('subject', 255);

            $table->string('category', 50)
                ->default('general');

            $table->string('priority', 20)
                ->default('normal');

            $table->string('status', 30)
                ->default('open');

            $table->timestamp('last_message_at')
                ->nullable();

            $table->timestamp('closed_at')
                ->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);

            $table->index(['status', 'priority']);

            $table->index('last_message_at');
        });

        Schema::create('support_messages', function (Blueprint $table) {

            $table->id();

            $table->foreignId('conversation_id')
                ->constrained('support_conversations')
                ->cascadeOnDelete();

            $table->foreignId('sender_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('sender_type', 20);

            $table->text('message');

            $table->timestamp('read_at')
                ->nullable();

            $table->timestamps();

            $table->index([
                'conversation_id',
                'sender_type',
                'read_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');

        Schema::dropIfExists('support_conversations');
    }
};