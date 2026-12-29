<?php

namespace App\Services;

use App\Models\PaymentAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class PaymentAttemptRecoveryService
{
    public const DEFAULT_BATCH_SIZE = 50;

    public const MAXIMUM_BATCH_SIZE = 200;

    public const PROCESSING_TIMEOUT_SECONDS = 300;

    public const RECOVERY_ERROR_CODE =
        'PAYMENT_PROCESSING_TIMEOUT';

    // ============================================
    // DISPONIBILITE DE L'INFRASTRUCTURE
    // ============================================

    public function infrastructureAvailable(): bool
    {
        return Schema::hasTable('payment_attempts')

            && Schema::hasColumns(
                'payment_attempts',
                [

                    'id',

                    'status',

                    'initiated_at',

                    'provider_order_number',

                    'requires_review',

                    'failure_code',

                    'failure_reason',

                    'next_check_at',

                    'updated_at',

                    'deleted_at',

                ]
            );
    }

    // ============================================
    // CONFIGURATION DES TRAITEMENTS
    // ============================================

    public function processingTimeout(): int
    {
        return max(

            self::PROCESSING_TIMEOUT_SECONDS,

            min(

                86400,

                (int) config(

                    'payment-recovery.processing_timeout_seconds',

                    self::PROCESSING_TIMEOUT_SECONDS

                )

            )

        );
    }

    public function normalizeBatchSize(
        int $limit
    ): int {

        return max(

            1,

            min(

                self::MAXIMUM_BATCH_SIZE,

                $limit

            )

        );
    }

    // ============================================
    // AUTORISATION DE LA MAINTENANCE AUTOMATIQUE
    // ============================================

    public function automaticRecoveryAllowed(): bool
    {
        return app()->environment('production')

            && config(
                'payment-recovery.enabled',
                false
            ) === true

            && $this->infrastructureAvailable();
    }

    // ============================================
    // RECHERCHE DES TENTATIVES BLOQUEES
    // ============================================

    private function stalledQuery(): Builder
    {
        $cutoff = now()->subSeconds(
            $this->processingTimeout()
        );

        return PaymentAttempt::query()

            ->where(

                'status',

                PaymentAttempt::STATUS_PROCESSING

            )

            ->where(function (
                Builder $query
            ) use ($cutoff): void {

                $query->where(

                    'initiated_at',

                    '<=',

                    $cutoff

                )

                    ->orWhere(function (
                        Builder $fallback
                    ) use ($cutoff): void {

                        $fallback

                            ->whereNull('initiated_at')

                            ->where(

                                'updated_at',

                                '<=',

                                $cutoff

                            );

                    });

            });
    }

    // ============================================
    // STATISTIQUES FINANCIERES
    // ============================================

    public function statistics(): array
    {
        if (!$this->infrastructureAvailable()) {

            return [

                'infrastructure_available' => false,

                'total' => 0,

                'processing' => 0,

                'stalled_processing' => 0,

                'requires_review' => 0,

                'review_with_provider_number' => 0,

                'review_without_provider_number' => 0,

            ];
        }

        $review = PaymentAttempt::query()

            ->where(function (
                Builder $query
            ): void {

                $query

                    ->where(

                        'status',

                        PaymentAttempt::STATUS_REQUIRES_REVIEW

                    )

                    ->orWhere(

                        'requires_review',

                        true

                    );

            });

        return [

            'infrastructure_available' => true,

            'total' =>
                PaymentAttempt::query()->count(),

            'processing' =>
                PaymentAttempt::query()

                    ->where(

                        'status',

                        PaymentAttempt::STATUS_PROCESSING

                    )

                    ->count(),

            'stalled_processing' =>
                $this->stalledQuery()->count(),

            'requires_review' =>
                (clone $review)->count(),

            'review_with_provider_number' =>
                (clone $review)

                    ->whereNotNull(
                        'provider_order_number'
                    )

                    ->where(
                        'provider_order_number',
                        '<>',
                        ''
                    )

                    ->count(),

            'review_without_provider_number' =>
                (clone $review)

                    ->where(function (
                        Builder $query
                    ): void {

                        $query

                            ->whereNull(
                                'provider_order_number'
                            )

                            ->orWhere(

                                'provider_order_number',

                                ''

                            );

                    })

                    ->count(),

        ];
    }

    // ============================================
    // SIMULATION SANS MODIFICATION
    // ============================================

    public function preview(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): array {

        $limit = $this->normalizeBatchSize(
            $limit
        );

        if (!$this->infrastructureAvailable()) {

            return [

                'available' => false,

                'simulation' => true,

                'limit' => $limit,

                'eligible' => 0,

                'selected' => 0,

                'modified' => 0,

                'external_requests' => 0,

            ];
        }

        return [

            'available' => true,

            'simulation' => true,

            'limit' => $limit,

            'eligible' =>
                $this->stalledQuery()->count(),

            'selected' =>
                $this->stalledQuery()

                    ->orderBy('id')

                    ->limit($limit)

                    ->pluck('id')

                    ->count(),

            'modified' => 0,

            'external_requests' => 0,

        ];
    }

    // ============================================
    // RECUPERATION AUTOMATIQUE
    // ============================================

    public function recover(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): array {

        if (!$this->automaticRecoveryAllowed()) {

            throw new RuntimeException(
                'PAYMENT_RECOVERY_DISABLED'
            );
        }

        return $this->recoverStalledAttempts(
            $limit
        );
    }

    // ============================================
    // RECUPERATION ISOLEE POUR LES TESTS
    // ============================================

    public function recoverForTesting(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): array {

        if (

            !app()->environment('testing')

            || config('database.default')
                !== 'sqlite'

            || config(
                'database.connections.sqlite.database'
            ) !== ':memory:'

            || !blank(config(
                'database.connections.sqlite.url'
            ))

            || DB::connection()->getDatabaseName()
                !== ':memory:'

        ) {

            throw new RuntimeException(
                'PAYMENT_RECOVERY_TEST_ENVIRONMENT_UNSAFE'
            );
        }

        return $this->recoverStalledAttempts(
            $limit
        );
    }

    // ============================================
    // TRAITEMENT DES TENTATIVES BLOQUEES
    // ============================================

    private function recoverStalledAttempts(
        int $limit
    ): array {

        if (!$this->infrastructureAvailable()) {

            throw new RuntimeException(
                'PAYMENT_RECOVERY_INFRASTRUCTURE_UNAVAILABLE'
            );
        }

        $limit = $this->normalizeBatchSize(
            $limit
        );

        $ids = $this->stalledQuery()

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $modified = 0;

        $skipped = 0;

        foreach ($ids as $id) {

            $recovered = DB::transaction(

                function () use ($id): bool {

                    $attempt = $this->stalledQuery()

                        ->whereKey($id)

                        ->lockForUpdate()

                        ->first();

                    if (!$attempt) {
                        return false;
                    }

                    // La mise a jour conditionnelle
                    // protege les changements concurrents.

                    $updated = $this->stalledQuery()

                        ->whereKey($attempt->getKey())

                        ->update([

                            'status' =>
                                PaymentAttempt::STATUS_REQUIRES_REVIEW,

                            'requires_review' => true,

                            'failure_code' =>
                                self::RECOVERY_ERROR_CODE,

                            'failure_reason' => null,

                            'next_check_at' =>

                                filled(
                                    $attempt->provider_order_number
                                )

                                    ? now()->addMinute()

                                    : null,

                            'updated_at' => now(),

                        ]);

                    return $updated === 1;

                },

                3

            );

            if ($recovered) {

                $modified++;

            } else {

                $skipped++;

            }
        }

        return [

            'available' => true,

            'simulation' => false,

            'limit' => $limit,

            'selected' => $ids->count(),

            'modified' => $modified,

            'skipped' => $skipped,

            'external_requests' => 0,

            'new_debits' => 0,

            'payment_confirmations' => 0,

        ];
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' => true,

            'environment' =>
                app()->environment(),

            'infrastructure_available' =>
                $this->infrastructureAvailable(),

            'processing_timeout_seconds' =>
                $this->processingTimeout(),

            'default_batch_size' =>
                self::DEFAULT_BATCH_SIZE,

            'maximum_batch_size' =>
                self::MAXIMUM_BATCH_SIZE,

            'recovery_enabled' =>
                config(
                    'payment-recovery.enabled',
                    false
                ),

            'scheduler_enabled' =>
                config(
                    'payment-recovery.scheduler_enabled',
                    false
                ),

            'automatic_recovery_allowed' =>
                $this->automaticRecoveryAllowed(),

            'production_only' => true,

            'simulation_available' => true,

            'transactional_recovery' => true,

            'conditional_status_update' => true,

            'uncertain_payment_requires_review' => true,

            'provider_number_preserved' => true,

            'idempotency_key_preserved' => true,

            'automatic_debit_retry' => false,

            'automatic_payment_confirmation' => false,

            'promotion_release_performed' => false,

            'license_generation_performed' => false,

            'external_request_performed' => false,

        ];
    }
}