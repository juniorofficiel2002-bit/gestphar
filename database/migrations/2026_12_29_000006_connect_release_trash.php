<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  $db=DB::connection();
  if ($db->getDriverName() !== 'sqlite') throw new RuntimeException('SQLite required');
  app(\App\Services\TrashSqlProtectionService::class)->register($db);
  $db->unprepared('DROP TRIGGER gp_release_trash_lock');
  $db->unprepared("CREATE TRIGGER gp_release_trash_lock BEFORE UPDATE OF deleted_at,deletion_origin ON releases WHEN (NEW.deleted_at IS NOT OLD.deleted_at OR NEW.deletion_origin IS NOT OLD.deletion_origin) AND NOT ((OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL AND OLD.deletion_origin IS NULL AND NEW.deletion_origin IS NULL AND OLD.is_published=0) OR (OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS OLD.deleted_at AND OLD.deletion_origin IS NULL AND NEW.deletion_origin='admin' AND gestphar_can_mark_admin_origin('releases',OLD.id)=1) OR (OLD.deleted_at IS NOT NULL AND OLD.deletion_origin='admin' AND NEW.deleted_at IS NULL AND NEW.deletion_origin IS NULL AND gestphar_can_restore('releases',OLD.id)=1)) BEGIN SELECT RAISE(ABORT,'Release trash locked'); END");
  $db->unprepared("CREATE TRIGGER gp_release_origin_insert BEFORE INSERT ON releases WHEN NEW.deleted_at IS NOT NULL OR NEW.deletion_origin IS NOT NULL BEGIN SELECT RAISE(ABORT,'Release trash insert denied'); END");
 }
 public function down(): void { throw new RuntimeException('Reviewed rollback required'); }
};
