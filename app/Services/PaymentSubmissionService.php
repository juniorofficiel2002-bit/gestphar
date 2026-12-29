<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class PaymentSubmissionService
{
    public function __construct(
        private readonly PaymentAttemptService $attempts,
        private readonly SimplyPayeService $simplyPaye
    ) {
    }

    // ============================================
    // DISPONIBILITE DE L'INFRASTRUCTURE
    // ============================================

    public function infrastructureAvailable(): bool
    {
        return Schema::hasTable('orders')
            && Schema::hasTable('payment_attempts')
            && Schema::hasColumns('payment_attempts', [
                'status',
                'idempotency_key',
                'provider_order_number',
                'initiated_at',
                'submitted_at',
                'requires_review',
                'failure_code',
                'last_http_status',
                'next_check_at',
            ]);
    }

    public function available(): bool
    {
        return $this->infrastructureAvailable()

            && $this->simplyPaye->isConfigured()

            && $this->simplyPaye->mobileMoneyEnabled()

            && $this->simplyPaye->validWebhookUrl()

            && (
                app()->environment('production')
                    === $this->simplyPaye->isProduction()
            );
    }

    // ============================================
    // SOUMISSION PRINCIPALE
    // ============================================

    public function submit(Order $order): PaymentAttempt
    {
        if (!$this->available()) {
            throw new RuntimeException(
                'PAYMENT_SUBMISSION_UNAVAILABLE'
            );
        }

        // Ne jamais transmettre une demande HTTP
        // avant la validation de la transaction SQL.

        if (DB::transactionLevel() !== 0) {
            throw new RuntimeException(
                'PAYMENT_SUBMISSION_INSIDE_TRANSACTION'
            );
        }

        $attempt = $this->attempts
            ->createInitialAttempt($order);

        $claimed = $this->claimSubmission(
            $order,
            $attempt
        );

        if (!$claimed) {
            return $attempt->fresh();
        }

        try {

            $freshOrder = $order->fresh();

            $freshAttempt = $attempt->fresh();

            if (!$freshOrder || !$freshAttempt) {
                throw new RuntimeException(
                    'PAYMENT_RECORD_UNAVAILABLE'
                );
            }

            $this->validateSnapshot(
                $freshOrder,
                $freshAttempt
            );

            $result = $this->simplyPaye
                ->initiateMobileMoney(
                    $freshOrder,
                    $freshAttempt->idempotency_key
                );

            if (
                ($result['success'] ?? false) === true

                && ($result['status'] ?? null)
                    === 'submitted'

                && is_string(
                    $result['order_number'] ?? null
                )

                && filled($result['order_number'])
            ) {

                return $this->recordSubmission(
                    $freshOrder,
                    $freshAttempt,
                    $result
                );
            }

            return $this->markUncertain(
                $freshAttempt,
                $result['reason'] ?? 'UNKNOWN_RESULT',
                $result['http_status'] ?? null
            );

        } catch (Throwable $exception) {

            $this->logFailure(
                $attempt,
                $exception
            );

            return $this->markUncertain(
                $attempt,
                'SUBMISSION_RESULT_UNCERTAIN'
            );
        }
    }

    // ============================================
    // RESERVATION ATOMIQUE DE LA SOUMISSION
    // ============================================

    private function claimSubmission(
        Order $order,
        PaymentAttempt $attempt
    ): bool {

        return DB::transaction(function () use (
            $order,
            $attempt
        ): bool {

            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedAttempt = PaymentAttempt::query()
                ->whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedAttempt->status
                    !== PaymentAttempt::STATUS_CREATED
            ) {
                return false;
            }

            $this->validateSnapshot(
                $lockedOrder,
                $lockedAttempt
            );

            // Comparaison atomique du statut.
            // Une seule requete peut passer de
            // created vers processing.

            $updated = PaymentAttempt::query()

                ->whereKey($lockedAttempt->getKey())

                ->where(
                    'status',
                    PaymentAttempt::STATUS_CREATED
                )

                ->where('requires_review', false)

                ->whereNull('provider_order_number')

                ->whereNull('initiated_at')

                ->update([

                    'status' =>
                        PaymentAttempt::STATUS_PROCESSING,

                    'initiated_at' => now(),

                    'updated_at' => now(),

                ]);

            return $updated === 1;

        }, 3);
    }

    // ============================================
    // VERIFICATION DES DONNEES FINANCIERES
    // ============================================

    private function validateSnapshot(
        Order $order,
        PaymentAttempt $attempt
    ): void {

        if (
            (string) $attempt->order_id
                !== (string) $order->getKey()

            || $attempt->trashed()

            || !$order->isPending()

            || $order->isBlocked()

            || $order->requiresReview()

            || $order->hasLicense()

            || $order->hasConfirmedPayment()

            || filled($order->simplypaye_order_number)

            || $attempt->hasProviderOrderNumber()

            || $attempt->needsReview()

            || $attempt->provider
                !== PaymentAttempt::PROVIDER_SIMPLYPAYE

            || $attempt->payment_method
                !== PaymentAttempt::METHOD_MOBILE_MONEY

            || $attempt->mode
                !== $this->simplyPaye->mode()

            || $attempt->currency
                !== $order->currency

            || (string) $attempt->amount
                !== (string) $order->amount

            || $attempt->phone
                !== $this->attempts->normalizePhone(
                    (string) $order->phone
                )

            || !$this->simplyPaye->validIdempotencyKey(
                $attempt->idempotency_key
            )
        ) {

            throw new RuntimeException(
                'PAYMENT_SNAPSHOT_MISMATCH'
            );
        }
    }

    // ============================================
    // ENREGISTREMENT DE LA REPONSE SIMPLYPAYE
    // ============================================

    private function recordSubmission(
        Order $order,
        PaymentAttempt $attempt,
        array $result
    ): PaymentAttempt {

        return DB::transaction(function () use (
            $order,
            $attempt,
            $result
        ): PaymentAttempt {

            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedAttempt = PaymentAttempt::query()
                ->whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedAttempt->status
                    !== PaymentAttempt::STATUS_PROCESSING
            ) {
                return $lockedAttempt;
            }

            $orderNumber = trim(
                $result['order_number']
            );

            if (
                !preg_match(
                    '/^[A-Za-z0-9_-]{1,255}$/D',
                    $orderNumber
                )
            ) {
                throw new RuntimeException(
                    'PAYMENT_INVALID_PROVIDER_NUMBER'
                );
            }

            $this->validateSnapshot(
                $lockedOrder,
                $lockedAttempt
            );

            $duplicate = PaymentAttempt::withTrashed()

                ->where(
                    'provider',
                    $lockedAttempt->provider
                )

                ->where(
                    'mode',
                    $lockedAttempt->mode
                )

                ->where(
                    'provider_order_number',
                    $orderNumber
                )

                ->where(
                    'id',
                    '<>',
                    $lockedAttempt->id
                )

                ->exists();

            if ($duplicate) {
                throw new RuntimeException(
                    'PAYMENT_DUPLICATE_PROVIDER_NUMBER'
                );
            }

            $lockedAttempt->forceFill([

                'provider_order_number' =>
                    $orderNumber,

                'status' =>
                    PaymentAttempt::STATUS_SUBMITTED,

                'submitted_at' => now(),

                'last_http_status' =>
                    $result['http_status'] ?? null,

                'failure_code' => null,

                'failure_reason' => null,

                'requires_review' => false,

                'next_check_at' =>
                    now()->addMinute(),

            ]);

            $lockedAttempt->saveOrFail();

            $lockedOrder->forceFill([

                'simplypaye_order_number' =>
                    $orderNumber,

            ]);

            $lockedOrder->saveOrFail();

            return $lockedAttempt;

        }, 3);
    }

    // ============================================
    // RESULTAT FINANCIER INCERTAIN
    // ============================================

    private function markUncertain(
        PaymentAttempt $attempt,
        string $reason,
        ?int $httpStatus = null
    ): PaymentAttempt {

        $allowedReasons = [

            'HTTP_RESPONSE_UNCERTAIN',

            'INVALID_PROVIDER_RESPONSE',

            'ORDER_NUMBER_MISSING',

            'CONNECTION_OR_PROCESSING_ERROR',

            'TRANSACTION_ALREADY_EXISTS',

            'SUBMISSION_RESULT_UNCERTAIN',

        ];

        $reason = in_array(
            $reason,
            $allowedReasons,
            true
        )
            ? $reason
            : 'SUBMISSION_RESULT_UNCERTAIN';

        return DB::transaction(function () use (
            $attempt,
            $reason,
            $httpStatus
        ): PaymentAttempt {

            $lockedAttempt = PaymentAttempt::query()

                ->whereKey($attempt->getKey())

                ->lockForUpdate()

                ->firstOrFail();

            // Ne jamais ecraser une confirmation
            // ou une transition deja enregistree.

            if (
                $lockedAttempt->status
                    !== PaymentAttempt::STATUS_PROCESSING
            ) {
                return $lockedAttempt;
            }

            $lockedAttempt->forceFill([

                'status' =>
                    PaymentAttempt::STATUS_REQUIRES_REVIEW,

                'requires_review' => true,

                'failure_code' => $reason,

                'failure_reason' => null,

                'last_http_status' => $httpStatus,

                'next_check_at' =>
                    $lockedAttempt->hasProviderOrderNumber()
                        ? now()->addMinute()
                        : null,

            ]);

            $lockedAttempt->saveOrFail();

            return $lockedAttempt;

        }, 3);
    }

    // ============================================
    // JOURNALISATION SANS DONNEES SENSIBLES
    // ============================================

    private function logFailure(
        PaymentAttempt $attempt,
        Throwable $exception
    ): void {

        try {

            Log::warning(
                'GESTPHAR payment submission requires review',
                [

                    'attempt_id' => $attempt->id,

                    'order_id' => $attempt->order_id,

                    'exception' => get_class(
                        $exception
                    ),

                ]
            );

        } catch (Throwable) {
            // Aucun changement financier.
        }
    }

    // ============================================
    // DIAGNOSTIC SANS APPEL EXTERNE
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' => true,

            'infrastructure_available' =>
                $this->infrastructureAvailable(),

            'submission_available' =>
                $this->available(),

            'provider' =>
                PaymentAttempt::PROVIDER_SIMPLYPAYE,

            'mode' =>
                $this->simplyPaye->mode(),

            'persistent_idempotency' => true,

            'atomic_submission_claim' => true,

            'financial_snapshot_validation' => true,

            'submission_before_http_recorded' => true,

            'http_inside_transaction_allowed' => false,

            'uncertain_result_requires_review' => true,

            'automatic_debit_retry' => false,

            'direct_payment_confirmation' => false,

            'direct_license_generation' => false,

            'direct_loyalty_reward' => false,

            'direct_email_sending' => false,

        ];
    }
}