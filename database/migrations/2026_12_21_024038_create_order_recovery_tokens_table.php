<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_recovery_tokens', function (Blueprint $table) {

            $table->id();

            // Adresse e-mail associée aux achats.
            $table->string('email', 255)->index();

            // Empreinte SHA-256 du jeton.
            // Le jeton original ne sera jamais stocké en clair.
            $table->char('token_hash', 64)->unique();

            // Langue utilisée lors de la demande.
            $table->string('locale', 5)->default('fr');

            // Date d'expiration du jeton.
            $table->timestamp('expires_at')->index();

            // Date d'utilisation du jeton.
            $table->timestamp('used_at')->nullable();

            // Informations de sécurité.
            $table->string('ip_address', 45)->nullable();

            $table->timestamps();

            // Faciliter la recherche des jetons actifs.
            $table->index([
                'email',
                'used_at',
                'expires_at',
            ]);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_recovery_tokens');
    }
};