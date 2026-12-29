<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class LicenseRotationCommand extends Command
{
    protected $signature = 'gestphar:licenses-rotate';

    protected $description =
        'Preview expired license retirement without modifying data';

    public function handle(): int
    {
        try {
            $connection = DB::connection();

            if ($connection->getDriverName() !== 'sqlite') {
                throw new RuntimeException('SQLite required');
            }

            $pdo = $connection->getPdo();
            $pdo->exec('PRAGMA query_only = ON');

            try {
                if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
                    throw new RuntimeException('Database integrity failed');
                }

                if ($pdo->query('PRAGMA foreign_key_check')->fetch()) {
                    throw new RuntimeException('Foreign key violations');
                }

                $required = [
                    'retired_license_orders',
                    'retired_license_history',
                    'licenses',
                    'orders',
                    'reset_logs',
                    'blocked_machines',
                    'client_installations',
                    'application_errors',
                ];

                foreach ($required as $table) {
                    $statement = $pdo->prepare(
                        "SELECT COUNT(*) FROM sqlite_master
                         WHERE type = 'table' AND name = ?"
                    );

                    $statement->execute([$table]);

                    if ((int) $statement->fetchColumn() !== 1) {
                        throw new RuntimeException('Missing table: ' . $table);
                    }
                }

                $dependencies = [];

                $tables = $pdo->query(
                    "SELECT name FROM sqlite_master WHERE type = 'table'"
                )->fetchAll(\PDO::FETCH_COLUMN);

                foreach ($tables as $table) {
                    $keys = $pdo->query(
                        'PRAGMA foreign_key_list(' . $pdo->quote($table) . ')'
                    )->fetchAll(\PDO::FETCH_ASSOC);

                    foreach ($keys as $key) {
                        if ($key['table'] === 'licenses') {
                            $dependencies[] = [
                                'table' => $table,
                                'column' => $key['from'],
                                'on_delete' => $key['on_delete'],
                            ];
                        }
                    }
                }

                $candidates = DB::select(
                    "SELECT id, order_id, user_id, expires_at
                     FROM (
                         SELECT
                             l.id,
                             l.order_id,
                             o.user_id,
                             l.expires_at,
                             ROW_NUMBER() OVER (
                                 PARTITION BY o.user_id
                                 ORDER BY julianday(l.expires_at) DESC, l.id DESC
                             ) AS position
                         FROM licenses l
                         JOIN orders o ON o.id = l.order_id
                         WHERE o.user_id IS NOT NULL
                         AND l.expires_at IS NOT NULL
                         AND julianday(l.expires_at) <= julianday(?)
                     )
                     WHERE position > 10",
                    [now()->format('Y-m-d H:i:s')]
                );

                $this->info('DATABASE_INTEGRITY_OK');

                $this->table(
                    ['Table', 'Column', 'On delete'],
                    array_map(
                        fn ($item) => [
                            $item['table'],
                            $item['column'],
                            $item['on_delete'],
                        ],
                        $dependencies
                    )
                );

                $this->info('Rotation candidates: ' . count($candidates));

                $this->info(
                    'Registered clients only; guest orders excluded.'
                );

                $this->info(
                    'Read-only mode. No licenses deleted.'
                );

                $this->info(
                    'GESTPHAR_GB01_V22G_PREVIEW_OK'
                );

                return self::SUCCESS;

            } finally {
                $pdo->exec('PRAGMA query_only = OFF');
            }

        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}