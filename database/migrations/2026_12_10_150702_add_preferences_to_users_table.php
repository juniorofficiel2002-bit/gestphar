<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('locale', 5)->default('fr')->after('password');
            $table->string('theme', 10)->default('light')->after('locale');
            $table->boolean('notifications_updates')->default(true)->after('theme');
            $table->boolean('is_admin')->default(false)->after('notifications_updates');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'locale', 'theme', 'notifications_updates', 'is_admin']);
        });
    }
};