<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_documents', function (Blueprint $table) {

            $table->id();

            $table->string('type', 40);
            $table->string('locale', 2);
            $table->unsignedInteger('version');

            $table->string('title');
            $table->longText('content');
            $table->string('content_hash', 64);

            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('published_by')->nullable();

            $table->timestamps();

            $table->unique(
                ['type', 'locale', 'version'],
                'gp_legal_document_version_unique'
            );

            $table->index(
                ['type', 'locale', 'published_at'],
                'gp_legal_document_publication_index'
            );
        });

        Schema::create('legal_acceptances', function (Blueprint $table) {

            $table->id();

            $table->unsignedBigInteger('legal_document_id');

            $table->unsignedBigInteger('user_id')
                ->nullable()
                ->index();

            $table->unsignedBigInteger('order_id')
                ->nullable()
                ->index();

            $table->string('context', 40);
            $table->string('locale', 2);
            $table->unsignedInteger('document_version');

            $table->string('content_hash', 64);

            $table->timestamp('accepted_at');

            $table->foreign('legal_document_id')
                ->references('id')
                ->on('legal_documents')
                ->restrictOnDelete();

            $table->index(
                ['context', 'accepted_at'],
                'gp_legal_acceptance_context_index'
            );
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'GESTPHAR_LEGAL_HISTORY_ROLLBACK_PROHIBITED'
        );
    }
};