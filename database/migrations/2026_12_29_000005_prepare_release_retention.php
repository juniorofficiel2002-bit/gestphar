<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  if (DB::connection()->getDriverName() !== 'sqlite') throw new RuntimeException('SQLite required');
  if (!Schema::hasColumn('releases','available_until')) Schema::table('releases',fn(Blueprint $t)=>$t->timestamp('available_until')->nullable());
  DB::unprepared("CREATE TRIGGER gp_release_delete_lock BEFORE DELETE ON releases BEGIN SELECT RAISE(ABORT,'Release deletion locked'); END");
  DB::unprepared("CREATE TRIGGER gp_release_trash_lock BEFORE UPDATE OF deleted_at, deletion_origin ON releases WHEN NEW.deleted_at IS NOT OLD.deleted_at OR NEW.deletion_origin IS NOT OLD.deletion_origin BEGIN SELECT RAISE(ABORT,'Release trash locked'); END");
 }
 public function down(): void { throw new RuntimeException('Manual reviewed rollback required'); }
};
