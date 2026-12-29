<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {

            $table->id();

            $table->string('source_hash', 64);

            $table->string('source_locale', 10)
                ->default('fr');

            $table->string('target_locale', 10);

            $table->text('source_text');

            $table->text('translated_text');

            $table->string('provider', 50)
                ->nullable();

            $table->boolean('is_manual')
                ->default(false);

            $table->timestamp('translated_at')
                ->nullable();

            $table->timestamps();

            $table->unique([

                'source_hash',

                'source_locale',

                'target_locale',

            ], 'translations_source_target_unique');

            $table->index('target_locale');

            $table->index('is_manual');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};