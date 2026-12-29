<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class TrashLockService
{

    // GESTPHAR_LOCK_DEADLINE_D04

    private static ?int $activeDeadline = null;

    public static function assertActiveDeadline(): void
    {
        if (self::$activeDeadline === null) {

            throw new \RuntimeException(
                'GESTPHAR_TRASH_LOCK_CONTEXT_REQUIRED'
            );
        }

        if (hrtime(true) >= self::$activeDeadline) {

            throw new \RuntimeException(
                'GESTPHAR_TRASH_LOCK_DEADLINE_EXCEEDED'
            );
        }
    }

    // ============================================
    // RESSOURCES AUTORISEES
    // ============================================

    private const RESOURCES = [
        'media',
        'reviews',
        'testimonials',
        'releases',
    ];

    // ============================================
    // CONFIGURATION
    // ============================================

    public function leaseSeconds(): int
    {
        $seconds = config(
            'trash.locks.lease_seconds',
            300
        );

        if (
            !is_int($seconds)
            || $seconds < 120
            || $seconds > 3600
        ) {

            throw new RuntimeException(
                'GESTPHAR_INVALID_LOCK_LEASE'
            );
        }

        return $seconds;
    }

    public function minimumRemainingSeconds(): int
    {
        $seconds = config(
            'trash.locks.minimum_remaining_seconds',
            60
        );

        if (
            !is_int($seconds)
            || $seconds < 10
            || $seconds >= $this->leaseSeconds()
        ) {

            throw new RuntimeException(
                'GESTPHAR_INVALID_LOCK_MARGIN'
            );
        }

        return $seconds;
    }

    public function maximumItems(): int
    {
        $maximum = config(
            'trash.locks.maximum_items',
            100
        );

        if (
            !is_int($maximum)
            || $maximum < 1
            || $maximum > 100
        ) {

            throw new RuntimeException(
                'GESTPHAR_INVALID_LOCK_CAPACITY'
            );
        }

        return $maximum;
    }

    // ============================================
    // COMPATIBILITE DU CACHE
    // ============================================

    public function supported(): bool
    {
        $store = Cache::store()->getStore();

        return $store instanceof LockProvider

            && !in_array(
                config('cache.default'),
                ['array', 'null'],
                true
            );
    }

    private function provider(): LockProvider
    {
        if (!$this->supported()) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_LOCK_UNSUPPORTED'
            );
        }

        return Cache::store()->getStore();
    }

    // ============================================
    // CLE PAR ENREGISTREMENT
    // ============================================

    public function recordKey(
        string $resource,
        int $id
    ): string {

        if (
            !in_array(
                $resource,
                self::RESOURCES,
                true
            )

            || $id < 1
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_INVALID_LOCK_RESOURCE'
            );
        }

        return 'gestphar:trash:record:'
            . $resource
            . ':'
            . $id;
    }

    // ============================================
    // CLE DE NETTOYAGE
    // ============================================

    public function cleanupKey(): string
    {
        return 'gestphar:trash:cleanup';
    }

    // ============================================
    // CLE DE CONFIRMATION ADMINISTRATIVE
    // ============================================

    public function passwordKey(
        int $userId
    ): string {

        if ($userId < 1) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_INVALID_LOCK_USER'
            );
        }

        return 'gestphar:trash:confirmation-lock:'
            . $userId;
    }

    // ============================================
    // PREPARATION DES VERROUS MULTIPLES
    // ============================================

    public function recordKeys(
        array $items
    ): array {

        if (
            $items === []

            || count($items) > $this->maximumItems()
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_INVALID_LOCK_SELECTION'
            );
        }

        $keys = [];

        foreach ($items as $item) {

            if (
                !is_array($item)

                || !isset(
                    $item['resource'],
                    $item['id']
                )

                || !is_string($item['resource'])

                || !is_int($item['id'])
            ) {

                throw new RuntimeException(
                    'GESTPHAR_TRASH_INVALID_LOCK_ITEM'
                );
            }

            $keys[] = $this->recordKey(
                $item['resource'],
                $item['id']
            );
        }

        $keys = array_values(
            array_unique($keys)
        );

        sort($keys, SORT_STRING);

        return $keys;
    }

    // ============================================
    // MESSAGE DE CONFLIT
    // ============================================

    private function conflict(): ValidationException
    {
        return ValidationException::withMessages([
            'selection' => app()->getLocale() === 'en'

                ? 'Another operation is in progress. Please try again.'

                : 'Une autre opération est en cours. Veuillez réessayer.',
        ]);
    }

    // ============================================
    // EXECUTION SOUS VERROUS
    // ============================================

    private function execute(
        array $keys,
        callable $callback
    ): mixed {

        // GESTPHAR_LOCK_DURATION_J04

        if (DB::connection()->transactionLevel() !== 0) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_LOCK_REQUIRES_OUTER_CONTEXT'
            );
        }

        $provider = $this->provider();

        $lease = $this->leaseSeconds();

        $margin = $this->minimumRemainingSeconds();

        $keys = array_values(
            array_unique($keys)
        );

        sort($keys, SORT_STRING);

        if (
            $keys === []
            || count($keys) > $this->maximumItems()
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_INVALID_LOCK_SELECTION'
            );
        }

        $acquired = [];

        $startedAt = hrtime(true);

        try {

            foreach ($keys as $key) {

                $elapsed = (
                    hrtime(true) - $startedAt
                ) / 1_000_000_000;

                if ($elapsed >= ($lease - $margin)) {

                    throw $this->conflict();
                }

                $lock = $provider->lock(
                    $key,
                    $lease
                );

                if (!$lock->get()) {

                    throw $this->conflict();
                }

                $acquired[] = $lock;
            }

            // Verifier que tous les verrous
            // appartiennent toujours a cette operation.

            foreach ($acquired as $lock) {

                if (
                    !method_exists(
                        $lock,
                        'isOwnedByCurrentProcess'
                    )

                    || !$lock->isOwnedByCurrentProcess()
                ) {

                    throw $this->conflict();
                }
            }

            // Verification de la marge disponible
            // avant l'execution du traitement.

            $elapsed = (
                hrtime(true) - $startedAt
            ) / 1_000_000_000;

            if ($elapsed >= ($lease - $margin)) {

                throw $this->conflict();
            }

            if (self::$activeDeadline !== null) {

                throw new \RuntimeException(
                    'GESTPHAR_TRASH_NESTED_LOCK_CONTEXT'
                );
            }

            self::$activeDeadline = $startedAt
                + (($lease - $margin) * 1_000_000_000);

            try {

                self::assertActiveDeadline();

                return $callback();

            } finally {

                self::$activeDeadline = null;
            }

        } finally {

            foreach (array_reverse($acquired) as $lock) {

                try {

                    // Ne jamais utiliser forceRelease().
                    // La liberation normale respecte
                    // le proprietaire du verrou.

                    $lock->release();

                } catch (Throwable $exception) {

                    report($exception);
                }
            }
        }
    }

    // ============================================
    // VERROU INDIVIDUEL
    // ============================================

    public function withRecord(
        string $resource,
        int $id,
        callable $callback
    ): mixed {

        return $this->execute(
            [
                $this->recordKey(
                    $resource,
                    $id
                ),
            ],
            $callback
        );
    }

    // ============================================
    // VERROUS GROUPES
    // ============================================

    public function withRecords(
        array $items,
        callable $callback
    ): mixed {

        return $this->execute(
            $this->recordKeys($items),
            $callback
        );
    }

    // ============================================
    // VERROU DE NETTOYAGE
    // ============================================

    public function withCleanup(
        callable $callback
    ): mixed {

        return $this->execute(
            [$this->cleanupKey()],
            $callback
        );
    }

    // ============================================
    // VERROU DE CONFIRMATION
    // ============================================

    public function withPasswordConfirmation(
        int $userId,
        callable $callback
    ): mixed {

        return $this->execute(
            [$this->passwordKey($userId)],
            $callback
        );
    }

    // ============================================
    // ETAT TECHNIQUE
    // ============================================

    public function status(): array
    {
        return [
            'cache_driver' => config('cache.default'),

            'cache_store' => get_class(
                Cache::store()->getStore()
            ),

            'supported' => $this->supported(),

            'lease_seconds' => $this->leaseSeconds(),

            'maximum_items' => $this->maximumItems(),

            'protected_resources' => self::RESOURCES,

            'cleanup_lock' => $this->cleanupKey(),

            'deletion_enabled' => app(
                TrashDeletionService::class
            )->enabled(),

            'automatic_cleanup' => config(
                'trash.retention.automatic_cleanup',
                false
            ),
        ];
    }
}