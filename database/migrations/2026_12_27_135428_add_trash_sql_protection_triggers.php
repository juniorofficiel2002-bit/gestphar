<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TRIGGERS = [
        'media' => 'gestphar_media_delete_guard',

        'reviews' => 'gestphar_reviews_delete_guard',

        'testimonials' => 'gestphar_testimonials_delete_guard',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            foreach (self::TRIGGERS as $table => $trigger) {
                DB::unprepared("CREATE TRIGGER IF NOT EXISTS `$trigger` BEFORE DELETE ON `$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GESTPHAR_MYSQL_DELETE_LOCKED'");
            }
            return;
        }

        $connection = DB::connection(
            $this->getConnection()
        );

        if ($connection->getDriverName() !== 'sqlite') {

            throw new \RuntimeException(
                'GESTPHAR_SQL_TRIGGER_DRIVER_UNSUPPORTED'
            );
        }

        app(
            \App\Services\TrashSqlProtectionService::class
        )->register($connection);

        foreach (self::TRIGGERS as $table => $trigger) {

            $connection->unprepared(
                <<<SQL
                CREATE TRIGGER "{$trigger}"
                BEFORE DELETE ON "{$table}"
                FOR EACH ROW
                WHEN OLD.deleted_at IS NULL
                    OR COALESCE(
                        gestphar_can_delete(
                            '{$table}',
                            OLD.id
                        ),
                        0
                    ) <> 1
                BEGIN
                    SELECT RAISE(
                        ABORT,
                        'GESTPHAR_UNAUTHORIZED_PHYSICAL_DELETE'
                    );
                END
                SQL
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            throw new RuntimeException('MySQL rollback requires reviewed recovery');
            return;
        }

        $connection = DB::connection(
            $this->getConnection()
        );

        if ($connection->getDriverName() !== 'sqlite') {

            throw new \RuntimeException(
                'GESTPHAR_SQL_TRIGGER_DRIVER_UNSUPPORTED'
            );
        }

        foreach (self::TRIGGERS as $trigger) {

            $connection->unprepared(
                'DROP TRIGGER IF EXISTS "' .
                $trigger .
                '"'
            );
        }
    }
};