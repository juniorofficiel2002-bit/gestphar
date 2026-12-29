<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class LicenseRetirementCommand extends Command
{
    protected $signature = 'gestphar:licenses-retirement-test';

    protected $description =
        'Test transactional license retirement on an isolated database';

    public function handle(): int
    {
        try {
            $db = new \PDO('sqlite::memory:');

            $db->setAttribute(
                \PDO::ATTR_ERRMODE,
                \PDO::ERRMODE_EXCEPTION
            );

            $db->exec('PRAGMA foreign_keys = ON');

            $db->exec("
                CREATE TABLE orders (
                    id INTEGER PRIMARY KEY,
                    user_id INTEGER
                );

                CREATE TABLE licenses (
                    id INTEGER PRIMARY KEY,
                    order_id INTEGER UNIQUE REFERENCES orders(id),
                    license_key TEXT UNIQUE,
                    expires_at TEXT
                );

                CREATE TABLE reset_logs (
                    id INTEGER PRIMARY KEY,
                    license_id INTEGER REFERENCES licenses(id)
                    ON DELETE CASCADE
                );

                CREATE TABLE blocked_machines (
                    id INTEGER PRIMARY KEY,
                    license_id INTEGER REFERENCES licenses(id)
                    ON DELETE CASCADE,
                    unlocked_at TEXT
                );

                CREATE TABLE client_installations (
                    id INTEGER PRIMARY KEY,
                    license_id INTEGER REFERENCES licenses(id)
                    ON DELETE CASCADE
                );

                CREATE TABLE client_error_reports (
                    id INTEGER PRIMARY KEY,
                    client_installation_id INTEGER
                    REFERENCES client_installations(id)
                    ON DELETE CASCADE
                );

                CREATE TABLE retired_license_orders (
                    order_id INTEGER PRIMARY KEY,
                    license_id INTEGER,
                    key_hash TEXT UNIQUE,
                    retired_at TEXT
                );

                CREATE TABLE retired_license_history (
                    id INTEGER PRIMARY KEY,
                    order_id INTEGER,
                    source TEXT,
                    payload TEXT
                );
            ");

            for ($i = 1; $i <= 12; $i++) {
                $db->exec("INSERT INTO orders VALUES ($i, 1)");

                $statement = $db->prepare(
                    'INSERT INTO licenses VALUES (?, ?, ?, ?)'
                );

                $statement->execute([
                    $i,
                    $i,
                    'TEST-' . $i,
                    sprintf('2020-01-%02d', $i)
                ]);
            }

            $db->exec("
                INSERT INTO reset_logs VALUES (1, 1);
                INSERT INTO client_installations VALUES (1, 1);
                INSERT INTO client_error_reports VALUES (1, 1);
                INSERT INTO blocked_machines VALUES (1, 2, NULL);
            ");

            $db->beginTransaction();

            try {
                $candidates = $db->query("
                    SELECT * FROM (
                        SELECT l.*,
                            ROW_NUMBER() OVER (
                                PARTITION BY o.user_id
                                ORDER BY l.expires_at DESC, l.id DESC
                            ) AS position
                        FROM licenses l
                        JOIN orders o ON o.id = l.order_id
                        WHERE o.user_id IS NOT NULL
                        AND julianday(l.expires_at)
                            <= julianday('now')
                    )
                    WHERE position > 10
                ")->fetchAll(\PDO::FETCH_ASSOC);

                $retired = 0;
                $protected = 0;

                foreach ($candidates as $license) {
                    $id = (int) $license['id'];

                    $check = $db->prepare("
                        SELECT COUNT(*)
                        FROM blocked_machines
                        WHERE license_id = ?
                        AND unlocked_at IS NULL
                    ");

                    $check->execute([$id]);

                    if ((int) $check->fetchColumn() > 0) {
                        $protected++;
                        continue;
                    }

                    $archive = $db->prepare("
                        INSERT INTO retired_license_history
                        (order_id, source, payload)
                        VALUES (?, ?, ?)
                    ");

                    $archive->execute([
                        $license['order_id'],
                        'licenses',
                        json_encode([
                            'id' => $id,
                            'expires_at' => $license['expires_at']
                        ], JSON_THROW_ON_ERROR)
                    ]);

                    $reports = $db->prepare("
                        SELECT r.*
                        FROM client_error_reports r
                        JOIN client_installations i
                        ON i.id = r.client_installation_id
                        WHERE i.license_id = ?
                    ");

                    $reports->execute([$id]);

                    foreach ($reports->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                        $archive->execute([
                            $license['order_id'],
                            'client_error_reports',
                            json_encode($row, JSON_THROW_ON_ERROR)
                        ]);
                    }

                    foreach ([
                        'reset_logs',
                        'blocked_machines',
                        'client_installations'
                    ] as $table) {

                        $query = $db->prepare(
                            "SELECT * FROM $table WHERE license_id = ?"
                        );

                        $query->execute([$id]);

                        foreach ($query->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                            $archive->execute([
                                $license['order_id'],
                                $table,
                                json_encode($row, JSON_THROW_ON_ERROR)
                            ]);
                        }
                    }

                    $register = $db->prepare("
                        INSERT INTO retired_license_orders
                        VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                    ");

                    $register->execute([
                        $license['order_id'],
                        $id,
                        hash('sha256', $license['license_key'])
                    ]);

                    $delete = $db->prepare(
                        'DELETE FROM licenses WHERE id = ?'
                    );

                    $delete->execute([$id]);

                    if ($delete->rowCount() !== 1) {
                        throw new RuntimeException('Deletion failed');
                    }

                    $retired++;
                }

                if ($retired !== 1 || $protected !== 1) {
                    throw new RuntimeException('Rotation test failed');
                }

                if ((int) $db->query(
                    'SELECT COUNT(*) FROM orders'
                )->fetchColumn() !== 12) {
                    throw new RuntimeException('Order preservation failed');
                }

                if ((int) $db->query(
                    'SELECT COUNT(*) FROM retired_license_history'
                )->fetchColumn() !== 4) {
                    throw new RuntimeException('Archive test failed');
                }

                if ((int) $db->query(
                    'SELECT COUNT(*) FROM blocked_machines'
                )->fetchColumn() !== 1) {
                    throw new RuntimeException('Block protection failed');
                }

                if ($db->query('PRAGMA foreign_key_check')->fetch()) {
                    throw new RuntimeException('Foreign key violation');
                }

                $db->commit();

                $this->info('ARCHIVE_OK');
                $this->info('ORDERS_PRESERVED_OK');
                $this->info('ACTIVE_BLOCK_PRESERVED_OK');
                $this->info('ROTATION_TRANSACTION_OK');
                $this->info('GESTPHAR_GB01_V22H_TRANSACTION_TEST_OK');

                return self::SUCCESS;

            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                throw $e;
            }

        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}