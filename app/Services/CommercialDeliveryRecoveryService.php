<?php

namespace App\Services;

use App\Models\Order;
use App\Models\CommercialDelivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CommercialDeliveryRecoveryService
{
    public const PROCESSING_TIMEOUT = 300;

    public const DEFAULT_BATCH_SIZE = 50;

    public const MAXIMUM_BATCH_SIZE = 200;

    public function __construct(
        private readonly CommercialDeliveryService $delivery
    ) {
    }

    // ============================================
    // INFRASTRUCTURE
    // ============================================

    public function infrastructureAvailable(): bool
    {
        return $this->delivery
            ->infrastructureAvailable();
    }

    public function enabled(): bool
    {
        return $this->delivery
            ->recoveryEnabled();
    }

    // ============================================
    // CONFIGURATION
    // ============================================

    public function processingTimeout(): int
    {
        return max(
            self::PROCESSING_TIMEOUT,
            min(
                86400,
                (int) config(
                    'commercial-delivery.processing_timeout_seconds',
                    self::PROCESSING_TIMEOUT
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
    // LIVRAISONS BLOQUEES
    // ============================================

    private function stalledQuery(): Builder
    {
        $cutoff = now()->subSeconds(
            $this->processingTimeout()
        );

        return CommercialDelivery::query()

            ->where(
                'status',
                CommercialDelivery::STATUS_PROCESSING
            )

            ->where(function (
                Builder $query
            ) use ($cutoff): void {

                $query->where(
                    'processing_started_at',
                    '<=',
                    $cutoff
                )

                    ->orWhere(function (
                        Builder $fallback
                    ) use ($cutoff): void {

                        $fallback

                            ->whereNull(
                                'processing_started_at'
                            )

                            ->where(
                                'updated_at',
                                '<=',
                                $cutoff
                            );

                    });

            });
    }

    // ============================================
    // LIVRAISONS EN ATTENTE
    // ============================================

    private function pendingQuery(): Builder
    {
        return CommercialDelivery::query()

            ->retryCandidates()

            ->whereHas(
                'order',
                function (Builder $query): void {

                    $query->where(
                        'status',
                        Order::STATUS_PAID
                    );

                }
            );
    }

    // ============================================
    // STATISTIQUES
    // ============================================

    public function statistics(): array
    {
        if (!$this->infrastructureAvailable()) {

            return [

                'infrastructure_available' => false,

                'total' => 0,

                'pending' => 0,

                'processing' => 0,

                'stalled' => 0,

                'partial' => 0,

                'completed' => 0,

                'failed' => 0,

                'requires_review' => 0,

                'retry_candidates' => 0,

            ];
        }

        return [

            'infrastructure_available' => true,

            'total' =>
                CommercialDelivery::count(),

            'pending' =>
                CommercialDelivery::pending()
                    ->count(),

            'processing' =>
                CommercialDelivery::processing()
                    ->count(),

            'stalled' =>
                $this->stalledQuery()->count(),

            'partial' =>
                CommercialDelivery::query()

                    ->where(
                        'status',
                        CommercialDelivery::STATUS_PARTIAL
                    )

                    ->count(),

            'completed' =>
                CommercialDelivery::completed()
                    ->count(),

            'failed' =>
                CommercialDelivery::query()

                    ->where(
                        'status',
                        CommercialDelivery::STATUS_FAILED
                    )

                    ->count(),

            'requires_review' =>
                CommercialDelivery::awaitingReview()
                    ->count(),

            'retry_candidates' =>
                $this->pendingQuery()->count(),

        ];
    }

    // ============================================
    // SIMULATION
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

                'selected' => 0,

                'modified' => 0,

                'processed' => 0,

            ];
        }

        $stalled = $this->stalledQuery()

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id')

            ->count();

        $remaining = max(
            0,
            $limit - $stalled
        );

        $pending = $remaining > 0

            ? $this->pendingQuery()

                ->orderBy('id')

                ->limit($remaining)

                ->pluck('id')

                ->count()

            : 0;

        return [

            'available' => true,

            'simulation' => true,

            'limit' => $limit,

            'stalled' =>
                $this->stalledQuery()->count(),

            'pending' =>
                $this->pendingQuery()->count(),

            'selected' =>
                $stalled + $pending,

            'selected_stalled' => $stalled,

            'selected_pending' => $pending,

            'modified' => 0,

            'processed' => 0,

            'new_payments' => 0,

            'direct_emails_sent' => 0,

        ];
    }

    // ============================================
    // TRAITEMENTS INTERROMPUS
    // ============================================

    private function recoverStalled(
        int $limit
    ): array {

        $ids = $this->stalledQuery()

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $modified = 0;

        foreach ($ids as $id) {

            $updated = DB::transaction(

                function () use ($id): int {

                    return $this->stalledQuery()

                        ->whereKey($id)

                        ->update([

                            'status' =>
                                CommercialDelivery::STATUS_REQUIRES_REVIEW,

                            'requires_review' => true,

                            'last_error_code' =>
                                'COMMERCIAL_PROCESSING_TIMEOUT',

                            'processing_token' => null,

                            'processing_started_at' => null,

                            'next_attempt_at' => null,

                            'completed_at' => null,

                            'updated_at' => now(),

                        ]);

                },

                3

            );

            $modified += $updated;
        }

        return [

            'selected' => $ids->count(),

            'modified' => $modified,

            'skipped' =>
                $ids->count() - $modified,

        ];
    }

    // ============================================
    // PLACEMENT EN VERIFICATION
    // ============================================

    private function markIneligibleForReview(
        CommercialDelivery $delivery
    ): bool {

        return DB::transaction(

            function () use ($delivery): bool {

                $order = Order::query()

                    ->whereKey($delivery->order_id)

                    ->lockForUpdate()

                    ->first();

                $locked = CommercialDelivery::query()

                    ->whereKey($delivery->getKey())

                    ->retryCandidates()

                    ->lockForUpdate()

                    ->first();

                if (!$locked) {

                    return false;
                }

                if (
                    $order
                    && $this->delivery->eligible($order)
                ) {

                    return false;
                }

                $locked->forceFill([

                    'status' =>
                        CommercialDelivery::STATUS_REQUIRES_REVIEW,

                    'requires_review' => true,

                    'last_error_code' =>
                        'COMMERCIAL_ORDER_NOT_ELIGIBLE',

                    'processing_token' => null,

                    'processing_started_at' => null,

                    'next_attempt_at' => null,

                    'completed_at' => null,

                ])->saveOrFail();

                return true;

            },

            3

        );
    }

    // ============================================
    // TRAITEMENT DES LIVRAISONS EN ATTENTE
    // ============================================

    private function recoverPending(
        int $limit
    ): array {

        $ids = $this->pendingQuery()

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $result = [

            'selected' => $ids->count(),

            'processed' => 0,

            'completed' => 0,

            'requires_review' => 0,

            'skipped' => 0,

            'errors' => 0,

        ];

        foreach ($ids as $id) {

            try {

                if (!$this->enabled()) {

                    break;
                }

                $delivery = CommercialDelivery::query()

                    ->whereKey($id)

                    ->retryCandidates()

                    ->first();

                if (!$delivery) {

                    $result['skipped']++;

                    continue;
                }

                $order = Order::query()

                    ->find($delivery->order_id);

                if (
                    !$order
                    || !$this->delivery->eligible($order)
                ) {

                    if (
                        $this->markIneligibleForReview(
                            $delivery
                        )
                    ) {

                        $result['requires_review']++;

                    } else {

                        $result['skipped']++;
                    }

                    continue;
                }

                // Le service central effectue
                // lui-meme la reservation atomique.

                $processed = $this->delivery
                    ->process($order);

                $result['processed']++;

                if ($processed->isCompleted()) {

                    $result['completed']++;

                } elseif ($processed->needsReview()) {

                    $result['requires_review']++;

                } else {

                    $result['skipped']++;
                }

            } catch (Throwable $exception) {

                $result['errors']++;

                Log::warning(

                    'GESTPHAR: commercial recovery failed.',

                    [

                        'delivery_id' => $id,

                        'exception' =>
                            get_class($exception),

                    ]

                );
            }
        }

        return $result;
    }

    // ============================================
    // MAINTENANCE COMMERCIALE COMPLETE
    // ============================================

    public function recover(
        int $limit = self::DEFAULT_BATCH_SIZE
    ): array {

        if (!$this->enabled()) {

            throw new RuntimeException(
                'COMMERCIAL_RECOVERY_DISABLED'
            );
        }

        if (DB::transactionLevel() !== 0) {

            throw new RuntimeException(
                'COMMERCIAL_RECOVERY_INSIDE_TRANSACTION'
            );
        }

        $limit = $this->normalizeBatchSize(
            $limit
        );

        // 01. Isoler les traitements interrompus.

        $stalled = $this->recoverStalled(
            $limit
        );

        // 02. Respecter la limite globale du lot.

        $remaining = max(

            0,

            $limit - $stalled['selected']

        );

        $pending = [

            'selected' => 0,

            'processed' => 0,

            'completed' => 0,

            'requires_review' => 0,

            'skipped' => 0,

            'errors' => 0,

        ];

        // 03. Traiter les livraisons admissibles.

        if (
            $remaining > 0
            && $this->enabled()
        ) {

            $pending = $this->recoverPending(
                $remaining
            );
        }

        return [

            'available' => true,

            'simulation' => false,

            'limit' => $limit,

            'selected' =>
                $stalled['selected']
                + $pending['selected'],

            'modified' =>
                $stalled['modified'],

            'stalled_selected' =>
                $stalled['selected'],

            'stalled_requires_review' =>
                $stalled['modified'],

            'pending_selected' =>
                $pending['selected'],

            'pending_processed' =>
                $pending['processed'],

            'completed' =>
                $pending['completed'],

            'requires_review' =>
                $stalled['modified']
                + $pending['requires_review'],

            'skipped' =>
                $stalled['skipped']
                + $pending['skipped'],

            'errors' =>
                $pending['errors'],

            'new_payments' => 0,

            'payment_confirmations' => 0,

            'direct_emails_sent' => 0,

        ];
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' => true,

            'infrastructure_available' =>
                $this->infrastructureAvailable(),

            'recovery_enabled' =>
                $this->enabled(),

            'processing_timeout_seconds' =>
                $this->processingTimeout(),

            'default_batch_size' =>
                self::DEFAULT_BATCH_SIZE,

            'maximum_batch_size' =>
                self::MAXIMUM_BATCH_SIZE,

            'simulation_available' => true,

            'pending_delivery_processing' => true,

            'conditional_status_update' => true,

            'central_delivery_service_integrated' => true,

            'interrupted_delivery_requires_review' => true,

            'unverified_historical_orders_allowed' => false,

            'automatic_blind_retry' => false,

            'automatic_payment_initiation' => false,

            'automatic_payment_confirmation' => false,

            'direct_email_sending' => false,

        ];
    }
}