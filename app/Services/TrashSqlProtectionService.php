<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Connection;
use PDO;
use RuntimeException;
use WeakMap;

final class TrashSqlProtectionService
{
    // ============================================
    // TABLES PROTEGEES
    // ============================================

    private const PROTECTED_TABLES = [
        'media',
        'reviews',
        'testimonials',
    ];

    // ============================================
    // CONNEXIONS PDO ENREGISTREES
    // ============================================

    private static ?WeakMap $registeredConnections = null;

    // ============================================
    // TABLES AUTORISEES
    // ============================================

    public function protectedTables(): array
    {
        return self::PROTECTED_TABLES;
    }

    public function isProtectedTable(
        string $table
    ): bool {
        return in_array(
            $table,
            self::PROTECTED_TABLES,
            true
        );
    }

    // ============================================
    // COMPATIBILITE SQLITE
    // ============================================

    public function supports(
        Connection $connection
    ): bool {
        if (
            $connection->getDriverName() !== 'sqlite'
        ) {
            return false;
        }

        $pdo = $connection->getPdo();

        return $pdo instanceof PDO
            && (
                method_exists($pdo, 'createFunction')
                || method_exists($pdo, 'sqliteCreateFunction')
            );
    }

    // ============================================
    // ENREGISTREMENT DE LA FONCTION SQL
    // ============================================

    
    // GESTPHAR_SQL_PHP85_COMPATIBILITY_L09D

    private function registerSqlFunction(
        PDO $pdo,
        string $name,
        callable $callback,
        int $arguments
    ): bool {

        if (method_exists($pdo, 'createFunction')) {
            return $pdo->createFunction(
                $name,
                $callback,
                $arguments
            );
        }

        if (method_exists($pdo, 'sqliteCreateFunction')) {
            return $pdo->sqliteCreateFunction(
                $name,
                $callback,
                $arguments
            );
        }

        throw new RuntimeException(
            'GESTPHAR_SQL_FUNCTION_UNAVAILABLE'
        );
    }

    public function register(
        Connection $connection
    ): void {

        if (!$this->supports($connection)) {

            throw new RuntimeException(
                'GESTPHAR_SQL_PROTECTION_UNSUPPORTED'
            );
        }

        $pdo = $connection->getPdo();

        // Activation des declencheurs recursifs.
        // Necessaire notamment pour les suppressions
        // implicites provoquees par SQLite REPLACE.

        $pdo->exec(
            'PRAGMA recursive_triggers = ON'
        );

        $recursiveTriggers = (int) $pdo
            ->query('PRAGMA recursive_triggers')
            ->fetchColumn();

        if ($recursiveTriggers !== 1) {

            throw new RuntimeException(
                'GESTPHAR_SQL_RECURSIVE_TRIGGERS_REQUIRED'
            );
        }

        self::$registeredConnections ??= new WeakMap();

        if (
            isset(
                self::$registeredConnections[$pdo]
            )
        ) {

            return;
        }

        $registered = $this->registerSqlFunction($pdo, 
            'gestphar_can_delete',
            function (
                mixed $table,
                mixed $id
            ) use ($connection): int {

                return TrashDeletionService::isSqlDeletionAuthorized(
                    $connection,
                    $table,
                    $id
                ) ? 1 : 0;
            },
            2
        );

        if ($registered !== true) {

            throw new RuntimeException(
                'GESTPHAR_SQL_FUNCTION_REGISTRATION_FAILED'
            );
        }

        // GESTPHAR_SQL_RESTORE_FUNCTIONS_L09D

        $registeredRestore = $this->registerSqlFunction($pdo, 
            'gestphar_can_restore',
            function (
                mixed $table,
                mixed $id
            ) use ($connection): int {

                if (!method_exists(
                    TrashService::class,
                    'isSqlRestorationAuthorized'
                )) {
                    return 0;
                }

                return TrashService::isSqlRestorationAuthorized(
                    $connection,
                    $table,
                    $id
                ) ? 1 : 0;
            },
            2
        );

        $registeredOrigin = $this->registerSqlFunction($pdo, 
            'gestphar_can_mark_admin_origin',
            function (
                mixed $table,
                mixed $id
            ) use ($connection): int {

                if (!method_exists(
                    \App\Filament\Support\TrashAction::class,
                    'isSqlOriginAuthorized'
                )) {
                    return 0;
                }

                return \App\Filament\Support\TrashAction::isSqlOriginAuthorized(
                    $connection,
                    $table,
                    $id
                ) ? 1 : 0;
            },
            2
        );

        if (
            $registeredRestore !== true
            || $registeredOrigin !== true
        ) {
            throw new RuntimeException(
                'GESTPHAR_SQL_RESTORE_REGISTRATION_FAILED'
            );
        }

        if (!$this->registerSqlFunction($pdo, 'gestphar_release_auto',
            fn ($id, $operation): int => ReleaseAutomaticMaintenance::authorized($connection, $id, $operation) ? 1 : 0, 2)) {
            throw new RuntimeException('RELEASE_AUTO_SQL_REGISTRATION_FAILED');
        }

        self::$registeredConnections[$pdo] = true;
    }

    // ============================================
    // ETAT DE LA PROTECTION
    // ============================================

    public function isRegistered(
        Connection $connection
    ): bool {
        if (
            self::$registeredConnections === null
        ) {
            return false;
        }

        return isset(
            self::$registeredConnections[
                $connection->getPdo()
            ]
        );
    }

    // ============================================
    // INFORMATIONS TECHNIQUES
    // ============================================

    public function status(
        Connection $connection
    ): array {
        return [
            'driver' => $connection->getDriverName(),

            'supported' => $this->supports(
                $connection
            ),

            'registered' => $this->isRegistered(
                $connection
            ),

            'protected_tables' =>
                $this->protectedTables(),

            'deletion_enabled' =>
                app(
                    TrashDeletionService::class
                )->enabled(),

            'automatic_cleanup' =>
                config(
                    'trash.retention.automatic_cleanup',
                    false
                ),
        ];
    }
}