<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajout de la suppression logique des medias.
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {

            $table->softDeletes();

            $table->index(
                'deleted_at',
                'media_deleted_at_index'
            );

        });
    }

    /**
     * Annulation de la suppression logique.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {

            $table->dropIndex(
                'media_deleted_at_index'
            );

            $table->dropSoftDeletes();

        });
    }
};