<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('releases', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('deletion_origin', 50)
                ->nullable();

            $table->index(
                'deleted_at',
                'releases_deleted_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('releases', function (Blueprint $table) {
            $table->dropIndex(
                'releases_deleted_at_index'
            );

            $table->dropColumn('deletion_origin');
            $table->dropSoftDeletes();
        });
    }
};