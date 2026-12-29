<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
        if (DB::connection()->getDriverName() === 'mysql') {
            if (!Schema::hasTable('retired_license_orders')) Schema::create('retired_license_orders', function(Blueprint $t) {
                $t->unsignedBigInteger('order_id')->primary(); $t->unsignedBigInteger('license_id'); $t->string('key_hash',64)->unique(); $t->timestamp('retired_at');
            });
            if (!Schema::hasTable('retired_license_history')) Schema::create('retired_license_history', function(Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('order_id'); $t->string('source'); $t->text('payload');
            });
            foreach (['INSERT'=>'gp_retired_insert','UPDATE'=>'gp_retired_update'] as $event=>$name) {
                DB::unprepared("CREATE TRIGGER IF NOT EXISTS `$name` BEFORE $event ON licenses FOR EACH ROW BEGIN IF EXISTS (SELECT 1 FROM retired_license_orders WHERE order_id=NEW.order_id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retired license order'; END IF; END");
            }
            return;
        }

  if (DB::connection()->getDriverName() !== 'sqlite') throw new RuntimeException('SQLite required');
  Schema::create('retired_license_orders', function(Blueprint $t) {
   $t->unsignedBigInteger('order_id')->primary();
   $t->unsignedBigInteger('license_id');
   $t->string('key_hash',64)->unique();
   $t->timestamp('retired_at');
  });
  Schema::create('retired_license_history', function(Blueprint $t) {
   $t->id(); $t->unsignedBigInteger('order_id'); $t->string('source'); $t->text('payload');
  });
  foreach (['INSERT','UPDATE OF order_id'] as $event) {
   $name = $event === 'INSERT' ? 'gp_retired_insert' : 'gp_retired_update';
   DB::unprepared("CREATE TRIGGER $name BEFORE $event ON licenses WHEN EXISTS (SELECT 1 FROM retired_license_orders WHERE order_id=NEW.order_id) BEGIN SELECT RAISE(ABORT,'Retired license order'); END");
  }
 }
 public function down(): void {
        if (DB::connection()->getDriverName() === 'mysql') {
            throw new RuntimeException('MySQL rollback requires reviewed recovery');
            return;
        }

  if (DB::table('retired_license_orders')->exists()) throw new RuntimeException('Retirement history must be preserved');
  DB::unprepared('DROP TRIGGER IF EXISTS gp_retired_insert'); DB::unprepared('DROP TRIGGER IF EXISTS gp_retired_update');
  Schema::dropIfExists('retired_license_history'); Schema::dropIfExists('retired_license_orders');
 }
};
