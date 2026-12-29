<?php

namespace App\Services;

use App\Jobs\SendOrderConfirmationJob;
use App\Models\OrderNotification;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OrderNotificationRecoveryService
{
    // ============================================
    // CONFIGURATION
    // ============================================

    public const DEFAULT_BATCH_SIZE = 50;

    public const MAX_BATCH_SIZE = 200;

    public const PROCESSING_TIMEOUT_SECONDS = 240;

    public const QUEUED_TIMEOUT_SECONDS = 900;

    public const RETRY_DELAYS = [
        1 => 60,
        2 => 300,
        3 => 900,
        4 => 3600,
    ];

    // ============================================
    // DELAIS DE NOUVELLE TENTATIVE
    // ============================================

    public function retryDelay(
        int $attempts
    ): ?int {

        return self::RETRY_DELAYS[$attempts]
            ?? null;
    }

    // ============================================
    // LIMITATION DES LOTS
    // ============================================

    public function normalizeBatchSize(
        int $limit
    ): int {

        return max(
            1,
            min(
                self::MAX_BATCH_SIZE,
                $limit
            )
        );
    }

    // ============================================
    // VERIFICATION DE L'INFRASTRUCTURE
    // ============================================

    public function infrastructureAvailable(): bool
    {
        return Schema::hasTable('order_notifications')

            && Schema::hasTable('orders')

            && Schema::hasTable('jobs');
    }

    // ============================================
    // VERIFICATION DES CONNEXIONS SQL
    // ============================================

    public function queueDatabaseCompatible(): bool
    {
        $databaseConnection = config(
            'database.default'
        );

        $queueConnection = config(
            'queue.connections.database.connection'
        ) ?: $databaseConnection;

        $notificationConnection =
            (new OrderNotification())
                ->getConnection()
                ->getName();

        return

            config('queue.default') === 'database'

            && config('queue.connections.database.driver')
                === 'database'

            && $queueConnection === $databaseConnection

            && $notificationConnection === $databaseConnection

            && config('queue.connections.database.table')
                === 'jobs';
    }

    // ============================================
    // RECUPERATION DES TRAITEMENTS INTERROMPUS
    // ============================================

    public function recoverStaleProcessing(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): int {

        if (!$this->infrastructureAvailable()) {
            return 0;
        }

        $limit = $this->normalizeBatchSize($limit);

        $expiration = now()->subSeconds(
            self::PROCESSING_TIMEOUT_SECONDS
        );

        $ids = OrderNotification::query()

            ->processing()

            ->where(function ($query) use ($expiration) {

                $query->whereNull('processing_started_at')

                    ->orWhere(
                        'processing_started_at',
                        '<=',
                        $expiration
                    );

            })

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $recovered = 0;

        foreach ($ids as $id) {

            $recovered += OrderNotification::query()

                ->whereKey($id)

                ->where(
                    'status',
                    OrderNotification::STATUS_PROCESSING
                )

                ->where(function ($query) use ($expiration) {

                    $query->whereNull('processing_started_at')

                        ->orWhere(
                            'processing_started_at',
                            '<=',
                            $expiration
                        );

                })

                ->update([

                    'status' =>
                        OrderNotification::STATUS_REQUIRES_REVIEW,

                    'last_error_code' =>
                        'NOTIFICATION_PROCESSING_INTERRUPTED',

                    'processing_token' =>
                        null,

                    'processing_started_at' =>
                        null,

                    'next_attempt_at' =>
                        null,

                    'updated_at' =>
                        now(),

                ]);
        }

        if ($recovered > 0) {

            Log::warning(
                'GESTPHAR : notifications interrompues a verifier.',
                [
                    'total' => $recovered,
                ]
            );
        }

        return $recovered;
    }

    // ============================================
    // RECUPERATION DES FILES BLOQUEES
    // ============================================

    public function recoverStaleQueued(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): int {

        if (!$this->infrastructureAvailable()) {
            return 0;
        }

        $limit = $this->normalizeBatchSize($limit);

        $expiration = now()->subSeconds(
            self::QUEUED_TIMEOUT_SECONDS
        );

        $ids = OrderNotification::query()

            ->queued()

            ->where(
                'updated_at',
                '<=',
                $expiration
            )

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $recovered = 0;

        foreach ($ids as $id) {

            $recovered += OrderNotification::query()

                ->whereKey($id)

                ->where(
                    'status',
                    OrderNotification::STATUS_QUEUED
                )

                ->where(
                    'updated_at',
                    '<=',
                    $expiration
                )

                ->update([

                    'status' =>
                        OrderNotification::STATUS_REQUIRES_REVIEW,

                    'last_error_code' =>
                        'NOTIFICATION_QUEUE_DELAY_EXCEEDED',

                    'next_attempt_at' =>
                        null,

                    'updated_at' =>
                        now(),

                ]);
        }

        return $recovered;
    }

    // ============================================
    // TENTATIVES EPUISEES
    // ============================================

    public function markExhaustedNotifications(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): int {

        if (!$this->infrastructureAvailable()) {
            return 0;
        }

        $limit = $this->normalizeBatchSize($limit);

        $statuses = [

            OrderNotification::STATUS_PENDING,

            OrderNotification::STATUS_RETRYING,

        ];

        $ids = OrderNotification::query()

            ->whereIn('status', $statuses)

            ->whereColumn(
                'attempts',
                '>=',
                'max_attempts'
            )

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $failed = 0;

        foreach ($ids as $id) {

            $failed += OrderNotification::query()

                ->whereKey($id)

                ->whereIn('status', $statuses)

                ->whereColumn(
                    'attempts',
                    '>=',
                    'max_attempts'
                )

                ->update([

                    'status' =>
                        OrderNotification::STATUS_FAILED,

                    'failed_at' =>
                        now(),

                    'next_attempt_at' =>
                        null,

                    'last_error_code' =>
                        'NOTIFICATION_ATTEMPTS_EXHAUSTED',

                    'updated_at' =>
                        now(),

                ]);
        }

        return $failed;
    }

    // ============================================
    // NOTIFICATIONS DISPONIBLES
    // ============================================

    public function dueNotificationIds(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): array {

        if (!$this->infrastructureAvailable()) {
            return [];
        }

        $limit = $this->normalizeBatchSize($limit);

        return OrderNotification::query()

            ->due()

            ->whereIn('status', [

                OrderNotification::STATUS_PENDING,

                OrderNotification::STATUS_RETRYING,

            ])

            ->where(
                'type',
                OrderNotification::TYPE_ORDER_CONFIRMATION
            )

            ->where(
                'channel',
                OrderNotification::CHANNEL_EMAIL
            )

            ->whereColumn(
                'attempts',
                '<',
                'max_attempts'
            )

            ->where(
                'attempts',
                '<',
                SendOrderConfirmationJob::MAX_ATTEMPTS
            )

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id')

            ->map(fn ($id) => (int) $id)

            ->all();
    }

    // ============================================
    // PROGRAMMATION TRANSACTIONNELLE
    // ============================================

    public function dispatchNotification(
        int $notificationId
    ): bool {

        if (
            $notificationId <= 0
            || !$this->infrastructureAvailable()
        ) {
            return false;
        }

        $security = app(
            OrderNotificationSecurityService::class
        );

        if (!$security->sendingAllowed()) {
            return false;
        }

        if (!$this->queueDatabaseCompatible()) {

            throw new RuntimeException(
                'NOTIFICATION_QUEUE_DATABASE_MISMATCH'
            );
        }

        return DB::transaction(function () use (
            $notificationId,
            $security
        ): bool {

            if (!$security->sendingAllowed()) {
                return false;
            }

            $notification = OrderNotification::query()

                ->whereKey($notificationId)

                ->lockForUpdate()

                ->first();

            if ($notification === null) {
                return false;
            }

            if (!in_array(
                $notification->status,
                [
                    OrderNotification::STATUS_PENDING,
                    OrderNotification::STATUS_RETRYING,
                ],
                true
            )) {
                return false;
            }

            if (
                !$notification->hasValidAttemptLimits()
                || !$notification->canRetry()
            ) {
                return false;
            }

            if (
                $notification->attempts
                    >= SendOrderConfirmationJob::MAX_ATTEMPTS
            ) {
                return false;
            }

            if (
                $notification->next_attempt_at !== null
                && $notification->next_attempt_at->isFuture()
            ) {
                return false;
            }

            if (

                $notification->type
                    !== OrderNotification::TYPE_ORDER_CONFIRMATION

                || !$notification->hasValidChannel()

                || !$notification->hasValidLocale()

            ) {
                return false;
            }

            $notification->forceFill([

                'status' =>
                    OrderNotification::STATUS_QUEUED,

                'last_error_code' =>
                    null,

                'updated_at' =>
                    now(),

            ]);

            $notification->saveOrFail();

            // Exception volontaire a afterCommit :
            // le job et la notification utilisent
            // la meme transaction SQL.

            $job = (new SendOrderConfirmationJob(
                $notificationId
            ))

                ->onConnection('database')

                ->onQueue(
                    SendOrderConfirmationJob::QUEUE_NAME
                )

                ->beforeCommit();

            Bus::dispatch($job);

            return true;

        }, 3);
    }

    // ============================================
    // PROGRAMMATION PAR LOTS
    // ============================================

    public function dispatchDueNotifications(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): int {

        if (!app(
            OrderNotificationSecurityService::class
        )->sendingAllowed()) {

            return 0;
        }

        $ids = $this->dueNotificationIds($limit);

        $dispatched = 0;

        foreach ($ids as $id) {

            if ($this->dispatchNotification($id)) {

                $dispatched++;
            }
        }

        return $dispatched;
    }

    // ============================================
    // CYCLE COMPLET DE MAINTENANCE
    // ============================================

    public function runMaintenance(
        int $limit = self::DEFAULT_BATCH_SIZE,
        bool $dispatch = false
    ): array {

        $limit = $this->normalizeBatchSize($limit);

        if (!$this->infrastructureAvailable()) {

            return [

                'available' => false,

                'recovered_processing' => 0,

                'recovered_queued' => 0,

                'exhausted' => 0,

                'dispatched' => 0,

            ];
        }

        $security = app(
            OrderNotificationSecurityService::class
        );

        $sendingAllowed = $security->sendingAllowed();

        return [

            'available' => true,

            'recovered_processing' =>
                $this->recoverStaleProcessing($limit),

            // Ne pas considerer une file volontairement
            // suspendue comme un incident.

            'recovered_queued' =>
                $sendingAllowed

                    ? $this->recoverStaleQueued($limit)

                    : 0,

            'exhausted' =>
                $this->markExhaustedNotifications($limit),

            'dispatched' =>
                $dispatch && $sendingAllowed

                    ? $this->dispatchDueNotifications($limit)

                    : 0,

        ];
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'infrastructure_available' =>
                $this->infrastructureAvailable(),

            'default_batch_size' =>
                self::DEFAULT_BATCH_SIZE,

            'maximum_batch_size' =>
                self::MAX_BATCH_SIZE,

            'processing_timeout_seconds' =>
                self::PROCESSING_TIMEOUT_SECONDS,

            'queued_timeout_seconds' =>
                self::QUEUED_TIMEOUT_SECONDS,

            'retry_delays_seconds' =>
                self::RETRY_DELAYS,

            'dispatch_enabled' =>
                config(
                    'order-notifications.dispatch_enabled',
                    false
                ) === true,

            'production_dispatch_only' => true,

            'uncertain_delivery_requires_review' => true,

            'automatic_blind_retry' => false,

            'batch_processing_enabled' => true,

            'queue_database_compatible' =>
                $this->queueDatabaseCompatible(),

            'transactional_queue_dispatch' => true,

            'paused_queue_recovery_protection' => true,

            'queue' =>
                SendOrderConfirmationJob::QUEUE_NAME,

        ];
    }
}