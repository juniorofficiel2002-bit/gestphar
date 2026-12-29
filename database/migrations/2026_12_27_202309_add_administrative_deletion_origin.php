<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // GESTPHAR_ADMIN_ORIGIN_SQL_L09D

    private const TABLES = [
        'media',
        'reviews',
        'testimonials',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            foreach (self::TABLES as $table) {
                if (!Schema::hasColumn($table, 'deletion_origin')) {
                    Schema::table($table, fn (Blueprint $t) => $t->string('deletion_origin', 16)->nullable());
                }
                DB::unprepared("CREATE TRIGGER IF NOT EXISTS `gestphar_{$table}_origin_insert_guard` BEFORE INSERT ON `$table` FOR EACH ROW BEGIN IF NEW.deletion_origin IS NOT NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GESTPHAR_INVALID_INITIAL_DELETION_ORIGIN'; END IF; END");
                DB::unprepared("CREATE TRIGGER IF NOT EXISTS `gestphar_{$table}_origin_update_guard` BEFORE UPDATE ON `$table` FOR EACH ROW BEGIN IF NOT (NEW.deletion_origin <=> OLD.deletion_origin) OR NOT (NEW.deleted_at <=> OLD.deleted_at) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GESTPHAR_MYSQL_TRASH_LOCKED'; END IF; END");
                DB::unprepared("CREATE TRIGGER IF NOT EXISTS `gestphar_{$table}_origin_identity_guard` BEFORE UPDATE ON `$table` FOR EACH ROW BEGIN IF NOT (NEW.id <=> OLD.id) AND (OLD.deleted_at IS NOT NULL OR NEW.deleted_at IS NOT NULL OR OLD.deletion_origin IS NOT NULL OR NEW.deletion_origin IS NOT NULL) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GESTPHAR_TRASH_IDENTITY_CHANGE_DENIED'; END IF; END");
            }
            return;
        }

        $connection = DB::connection();

        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException(
                'GESTPHAR_ORIGIN_SQLITE_REQUIRED'
            );
        }

        foreach (self::TABLES as $table) {
            if (
                !Schema::hasTable($table)
                || !Schema::hasColumn($table, 'deleted_at')
                || Schema::hasColumn($table, 'deletion_origin')
            ) {
                throw new RuntimeException(
                    'GESTPHAR_ORIGIN_SCHEMA_INVALID: ' . $table
                );
            }
        }

        $connection->transaction(function () use ($connection): void {

            foreach (self::TABLES as $table) {

                Schema::table(
                    $table,
                    function (Blueprint $blueprint): void {
                        $blueprint
                            ->string('deletion_origin', 16)
                            ->nullable();
                    }
                );

                $connection->unprepared(<<<SQL
CREATE TRIGGER "gestphar_{$table}_origin_insert_guard"
BEFORE INSERT ON "{$table}"
FOR EACH ROW
WHEN NEW.deletion_origin IS NOT NULL
BEGIN
    SELECT RAISE(
        ABORT,
        'GESTPHAR_INVALID_INITIAL_DELETION_ORIGIN'
    );
END
SQL);

                $connection->unprepared(<<<SQL
CREATE TRIGGER "gestphar_{$table}_origin_update_guard"
BEFORE UPDATE OF deletion_origin, deleted_at ON "{$table}"
FOR EACH ROW
WHEN
    (
        NEW.deletion_origin IS NOT NULL
        AND NEW.deletion_origin IS NOT 'admin'
    )
    OR
    (
        NEW.deleted_at IS NULL
        AND NEW.deletion_origin IS NOT NULL
    )
    OR
    (
        OLD.deletion_origin IS NOT NEW.deletion_origin
        AND NOT (
            (
                OLD.deletion_origin IS NULL
                AND NEW.deletion_origin IS 'admin'
                AND OLD.deleted_at IS NOT NULL
                AND NEW.deleted_at IS OLD.deleted_at
                AND COALESCE(
                    gestphar_can_mark_admin_origin(
                        '{$table}',
                        OLD.id
                    ),
                    0
                ) = 1
            )
            OR
            (
                OLD.deletion_origin IS 'admin'
                AND NEW.deletion_origin IS NULL
                AND OLD.deleted_at IS NOT NULL
                AND NEW.deleted_at IS NULL
                AND COALESCE(
                    gestphar_can_restore(
                        '{$table}',
                        OLD.id
                    ),
                    0
                ) = 1
            )
        )
    )
    OR
    (
        OLD.deleted_at IS NOT NULL
        AND NEW.deleted_at IS NOT OLD.deleted_at
        AND NOT (
            OLD.deletion_origin IS 'admin'
            AND NEW.deletion_origin IS NULL
            AND NEW.deleted_at IS NULL
            AND COALESCE(
                gestphar_can_restore(
                    '{$table}',
                    OLD.id
                ),
                0
            ) = 1
        )
    )
BEGIN
    SELECT RAISE(
        ABORT,
        'GESTPHAR_UNAUTHORIZED_TRASH_STATE_UPDATE'
    );
END
SQL);

                $connection->unprepared(<<<SQL
CREATE TRIGGER "gestphar_{$table}_origin_identity_guard"
BEFORE UPDATE OF id ON "{$table}"
FOR EACH ROW
WHEN OLD.id IS NOT NEW.id
    AND (
        OLD.deleted_at IS NOT NULL
        OR NEW.deleted_at IS NOT NULL
        OR OLD.deletion_origin IS NOT NULL
        OR NEW.deletion_origin IS NOT NULL
    )
BEGIN
    SELECT RAISE(
        ABORT,
        'GESTPHAR_TRASH_IDENTITY_CHANGE_DENIED'
    );
END
SQL);
            }
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            throw new RuntimeException('MySQL rollback requires reviewed recovery');
            return;
        }

        $connection = DB::connection();

        $connection->transaction(function () use ($connection): void {

            foreach (self::TABLES as $table) {

                foreach ([
                    'origin_insert_guard',
                    'origin_update_guard',
                    'origin_identity_guard',
                ] as $suffix) {

                    $connection->unprepared(
                        'DROP TRIGGER IF EXISTS "gestphar_'
                        . $table
                        . '_'
                        . $suffix
                        . '"'
                    );
                }

                Schema::table(
                    $table,
                    function (Blueprint $blueprint): void {
                        $blueprint->dropColumn('deletion_origin');
                    }
                );
            }
        });
    }
};