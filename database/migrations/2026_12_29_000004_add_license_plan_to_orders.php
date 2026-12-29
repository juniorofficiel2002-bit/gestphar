<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('orders', function(Blueprint $table) { $table->string('license_plan', 16)->nullable(); $table->unsignedInteger('license_days')->nullable(); }); }
 public function down(): void { throw new \RuntimeException('Restore verified backup instead of dropping commercial history'); }
};
