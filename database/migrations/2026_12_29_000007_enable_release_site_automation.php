<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
        if (DB::connection()->getDriverName() === 'mysql') {
            // MySQL remains fail-closed: no automatic trash transition or purge.
            $count = DB::selectOne("SELECT COUNT(*) AS n FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME IN ('gp_release_delete_lock','gp_release_trash_lock','gp_release_origin_insert')");
            if ((int) $count->n !== 3) throw new RuntimeException('MYSQL_RELEASE_LOCKS_MISSING');
            return;
        }

  $db=DB::connection();
  if ($db->getDriverName() !== 'sqlite') throw new RuntimeException('SQLite required');
  app(\App\Services\TrashSqlProtectionService::class)->register($db);
  $db->unprepared('DROP TRIGGER gp_release_trash_lock');
  $db->unprepared("CREATE TRIGGER gp_release_trash_lock BEFORE UPDATE OF deleted_at,deletion_origin ON releases WHEN (NEW.deleted_at IS NOT OLD.deleted_at OR NEW.deletion_origin IS NOT OLD.deletion_origin) AND NOT ((OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL AND OLD.deletion_origin IS NULL AND NEW.deletion_origin='admin' AND OLD.is_published=0 AND gestphar_release_auto(OLD.id,'move')=1) OR (OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL AND OLD.deletion_origin IS NULL AND NEW.deletion_origin IS NULL AND OLD.is_published=0) OR (OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS OLD.deleted_at AND OLD.deletion_origin IS NULL AND NEW.deletion_origin='admin' AND gestphar_can_mark_admin_origin('releases',OLD.id)=1) OR (OLD.deleted_at IS NOT NULL AND OLD.deletion_origin='admin' AND NEW.deleted_at IS NULL AND NEW.deletion_origin IS NULL AND gestphar_can_restore('releases',OLD.id)=1)) BEGIN SELECT RAISE(ABORT,'Release trash locked'); END");
  $db->unprepared('DROP TRIGGER gp_release_delete_lock');
  $db->unprepared("CREATE TRIGGER gp_release_delete_lock BEFORE DELETE ON releases WHEN NOT (OLD.deleted_at IS NOT NULL AND OLD.deletion_origin IS 'admin' AND OLD.is_published=0 AND gestphar_release_auto(OLD.id,'purge')=1) BEGIN SELECT RAISE(ABORT,'Release deletion locked'); END");
 }
 public function down(): void { throw new RuntimeException('Reviewed rollback required'); }
};
