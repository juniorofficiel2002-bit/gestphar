<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class LicenseRetirementService
{
    public const RETENTION_LIMIT = 10;

    // GESTPHAR_REST06_A

    public function preview(): array
    {
        $connection = DB::connection();

        $driver = $connection->getDriverName();

        if (!in_array($driver, ['sqlite', 'mysql'], true)) {
            throw new RuntimeException(
                'LICENSE_PREVIEW_DRIVER_UNSUPPORTED'
            );
        }

        $expirationOrder = match ($driver) {
            'sqlite' => 'julianday(l.expires_at)',
            'mysql' => 'l.expires_at',
        };

        $expirationCondition = match ($driver) {
            'sqlite' => 'julianday(l.expires_at) <= julianday(?)',
            'mysql' => 'l.expires_at <= ?',
        };

        $candidates = DB::select("
            SELECT *
            FROM (
                SELECT
                    l.id,
                    l.order_id,
                    o.user_id,
                    l.expires_at,
                    ROW_NUMBER() OVER (
                        PARTITION BY o.user_id
                        ORDER BY
                            {$expirationOrder} DESC,
                            l.id DESC
                    ) AS position
                FROM licenses l
                JOIN orders o ON o.id = l.order_id
                WHERE o.user_id IS NOT NULL
                AND l.expires_at IS NOT NULL
                AND {$expirationCondition}
            ) AS ranked_licenses
            WHERE position > ?
        ", [
            now()->format('Y-m-d H:i:s'),
            self::RETENTION_LIMIT,
        ]);

        $eligible = [];
        $protected = [];

        foreach ($candidates as $candidate) {

            $activeBlock = DB::table('blocked_machines')
                ->where('license_id', $candidate->id)
                ->whereNull('unlocked_at')
                ->exists();

            if ($activeBlock) {
                $protected[] = $candidate;
            } else {
                $eligible[] = $candidate;
            }
        }

        return [
            'total' => count($candidates),
            'eligible' => $eligible,
            'protected' => $protected,
        ];
    }

    public function archivePreview(int $licenseId): array
    {
        $license = DB::table('licenses')
            ->where('id', $licenseId)
            ->first();

        if (!$license) {
            throw new RuntimeException('License not found');
        }

        $result = $this->preview();

        $eligible = collect($result['eligible'])
            ->contains(
                fn ($item) => (int) $item->id === $licenseId
            );

        if (!$eligible) {
            throw new RuntimeException(
                'License protected or not eligible'
            );
        }

        $installations = DB::table('client_installations')
            ->where('license_id', $licenseId)
            ->pluck('id');

        return [
            'license_id' => $licenseId,

            'reset_logs' => DB::table('reset_logs')
                ->where('license_id', $licenseId)
                ->count(),

            'blocked_machines' => DB::table('blocked_machines')
                ->where('license_id', $licenseId)
                ->count(),

            'client_installations' => $installations->count(),

            'application_errors' => DB::table('application_errors')
                ->where('license_id', $licenseId)
                ->count(),

            'client_error_reports' =>
                DB::table('client_error_reports')
                    ->whereIn(
                        'client_installation_id',
                        $installations
                    )
                    ->count(),

            'execution_enabled' => false,
        ];
    }

    /**
     * Retire eligible licenses inside a single transaction.
     *
     * Execution remains disabled until explicit activation.
     */
    public function retireEligible(): array
    {
        throw new RuntimeException(
            'LICENSE_RETIREMENT_EXECUTION_DISABLED'
        );
    }

    public function retireAutomatically(): array
    {
        if (!app()->runningInConsole() || !app()->environment('production')
            || config('gestphar_automation.license_rotation') !== true) {
            throw new RuntimeException('LICENSE_AUTOMATION_DISABLED');
        }
        return app(TrashLockService::class)->withCleanup(function (): array {
            TrashLockService::assertActiveDeadline();
            $result = $this->performRetirement(true);
            \Illuminate\Support\Facades\Log::info('gestphar.license_retirement', $result);
            return $result;
        });
    }

    private function performRetirement(bool $automatic = false): array
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException('SQLite required');
        }

        $pdo = $connection->getPdo();

        if ((int) $pdo->query(
            'PRAGMA foreign_keys'
        )->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Foreign key enforcement required'
            );
        }

        if ($pdo->query(
            'PRAGMA integrity_check'
        )->fetchColumn() !== 'ok') {
            throw new RuntimeException(
                'Database integrity failed'
            );
        }

        return $connection->transaction(function () use ($pdo, $automatic) {

            if ($pdo->query('PRAGMA foreign_key_check')->fetch()) {
                throw new RuntimeException(
                    'Existing foreign key violations'
                );
            }

            $selection = $this->preview();

            $retired = 0;
            $archived = 0;
            $protected = count($selection['protected']);

            foreach ($selection['eligible'] as $candidate) {

                $id = (int) $candidate->id;

                $currentSelection = $this->preview();

                $stillEligible = collect(
                    $currentSelection['eligible']
                )->contains(
                    fn ($item) => (int) $item->id === $id
                );

                if (!$stillEligible) {
                    throw new RuntimeException(
                        'License eligibility changed'
                    );
                }

                $license = DB::table('licenses')
                    ->where('id', $id)
                    ->first();

                if (!$license) {
                    throw new RuntimeException(
                        'License disappeared'
                    );
                }

                if (DB::table('blocked_machines')
                    ->where('license_id', $id)
                    ->whereNull('unlocked_at')
                    ->exists()) {

                    throw new RuntimeException(
                        'Active machine block detected'
                    );
                }

                $orderId = (int) $license->order_id;

                if (!DB::table('orders')
                    ->where('id', $orderId)
                    ->exists()) {

                    throw new RuntimeException(
                        'Associated order missing'
                    );
                }

                $installations = DB::table(
                    'client_installations'
                )->where(
                    'license_id', $id
                )->pluck('id');

                $archive = function (
                    string $source,
                    array $payload
                ) use ($orderId, &$archived): void {

                    unset(
                        $payload['license_key'],
                        $payload['unlock_code'],
                        $payload['token'],
                        $payload['token_hash'],
                        $payload['password']
                    );

                    DB::table('retired_license_history')
                        ->insert([
                            'order_id' => $orderId,
                            'source' => $source,
                            'payload' => json_encode(
                                $payload,
                                JSON_THROW_ON_ERROR
                            ),
                        ]);

                    $archived++;
                };

                $archive('licenses', (array) $license);

                $reports = DB::table('client_error_reports')
                    ->whereIn(
                        'client_installation_id',
                        $installations
                    )->get();

                foreach ($reports as $row) {
                    $archive(
                        'client_error_reports',
                        (array) $row
                    );
                }

                foreach ([
                    'reset_logs',
                    'blocked_machines',
                    'client_installations',
                    'application_errors',
                ] as $table) {

                    $rows = DB::table($table)
                        ->where('license_id', $id)
                        ->get();

                    foreach ($rows as $row) {
                        $archive($table, (array) $row);
                    }
                }

                DB::table('client_installations')
                    ->where('license_id', $id)
                    ->update([
                        'is_enabled' => false,
                        'token_revoked_at' => now(),
                    ]);

                DB::table('retired_license_orders')
                    ->insert([
                        'order_id' => $orderId,
                        'license_id' => $id,
                        'key_hash' => hash(
                            'sha256',
                            $license->license_key
                        ),
                        'retired_at' => now(),
                    ]);

                $deleted = DB::table('licenses')
                    ->where('id', $id)
                    ->delete();

                if ($deleted !== 1) {
                    throw new RuntimeException(
                        'License deletion failed'
                    );
                }

                if ($automatic) { TrashLockService::assertActiveDeadline(); }
                $retired++;
            }

            if ($pdo->query(
                'PRAGMA foreign_key_check'
            )->fetch()) {
                throw new RuntimeException(
                    'Foreign key violations after retirement'
                );
            }

            if ($automatic) { TrashLockService::assertActiveDeadline(); }
            return [
                'retired' => $retired,
                'archived' => $archived,
                'protected' => $protected,
            ];
        });
    }
}