<?php

namespace App\Jobs;

use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\OrderNotification;
use App\Models\Setting;
use App\Services\LicenseGeneratorService;
use App\Services\OrderNotificationSecurityService;
use App\Services\OrderNotificationFailureService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SendOrderConfirmationJob implements
    ShouldQueue,
    ShouldBeEncrypted
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public const QUEUE_NAME = 'order-notifications';

    public const MAX_ATTEMPTS = 5;

    public const PROCESSING_TIMEOUT = 240;

    public int $tries = 1;

    public int $timeout = 90;

    public bool $failOnTimeout = true;

    // ============================================
    // CONSTRUCTEUR
    // ============================================

    public function __construct(
        public readonly int $notificationId
    ) {
        if ($notificationId <= 0) {
            throw new RuntimeException(
                'NOTIFICATION_INVALID_ID'
            );
        }

        $this->onQueue(self::QUEUE_NAME);

        $this->afterCommit();
    }

    // ============================================
    // TRAITEMENT PRINCIPAL
    // ============================================

    public function handle(
        OrderNotificationSecurityService $security,
        OrderNotificationFailureService $failure
    ): void {

        if (!app()->environment('production')) {
            return;
        }

        if (!$security->sendingAllowed()) {

            $this->deferQueuedNotification();

            return;
        }

        $token = (string) Str::uuid();

        $notification = $this->claimNotification(
            $token
        );

        if ($notification === null) {
            return;
        }

        // ========================================
        // PHASE 1 : PREPARATION
        // ========================================

        try {

            $order = $this->resolveOrder(
                $notification
            );

            $this->validateNotification(
                $notification,
                $order
            );

            $email = $this->validateRecipient(
                $notification,
                $order,
                $security
            );

            $mailer = Mail::mailer('smtp');

        } catch (Throwable $exception) {

            $this->handleFailure(
                $token,
                $failure,
                OrderNotificationFailureService::PHASE_PREPARATION,
                'NOTIFICATION_PREPARATION_FAILED',
                false
            );

            $this->logFailure(
                'preparation',
                $exception
            );

            return;
        }

        // ========================================
        // PHASE 2 : VALIDATION FINALE
        // ========================================

        try {

            if (!$security->sendingAllowed()) {

                $this->handleFailure(
                    $token,
                    $failure,
                    OrderNotificationFailureService::PHASE_FINAL_VALIDATION,
                    'NOTIFICATION_SENDING_DISABLED',
                    false
                );

                return;
            }

            $freshNotification = OrderNotification::query()
                ->findOrFail($this->notificationId);

            if (!$this->ownsProcessingLock(
                $freshNotification,
                $token
            )) {
                return;
            }

            $freshOrder = $this->resolveOrder(
                $freshNotification
            );

            $this->validateNotification(
                $freshNotification,
                $freshOrder
            );

            $freshEmail = $this->validateRecipient(
                $freshNotification,
                $freshOrder,
                $security
            );

            if (!hash_equals($email, $freshEmail)) {

                $this->handleFailure(
                    $token,
                    $failure,
                    OrderNotificationFailureService::PHASE_FINAL_VALIDATION,
                    'NOTIFICATION_RECIPIENT_CHANGED',
                    false
                );

                return;
            }

            $mailable = new OrderConfirmation(
                $freshOrder,
                $freshNotification->locale
            );

        } catch (Throwable $exception) {

            $this->handleFailure(
                $token,
                $failure,
                OrderNotificationFailureService::PHASE_FINAL_VALIDATION,
                'NOTIFICATION_FINAL_VALIDATION_FAILED',
                false
            );

            $this->logFailure(
                'final_validation',
                $exception
            );

            return;
        }

        // ========================================
        // PHASE 3 : TRANSMISSION SMTP
        // ========================================

        try {

            $sentMessage = $mailer
                ->to($freshEmail)
                ->locale($freshNotification->locale)
                ->send($mailable);

            if ($sentMessage === null) {

                throw new RuntimeException(
                    'NOTIFICATION_SEND_NOT_CONFIRMED'
                );
            }

        } catch (Throwable $exception) {

            $this->handleFailure(
                $token,
                $failure,
                OrderNotificationFailureService::PHASE_SMTP_TRANSMISSION,
                'NOTIFICATION_SMTP_RESULT_UNCERTAIN',
                true
            );

            $this->logFailure(
                'smtp_transmission',
                $exception
            );

            return;
        }

        // ========================================
        // PHASE 4 : ENREGISTREMENT
        // ========================================

        try {

            $this->markAsSent($token);

        } catch (Throwable $exception) {

            $this->handleFailure(
                $token,
                $failure,
                OrderNotificationFailureService::PHASE_SENT_RECORDING,
                'NOTIFICATION_SENT_RECORD_FAILED',
                true
            );

            $this->logFailure(
                'sent_recording',
                $exception
            );
        }
    }

    // ============================================
    // REPORT DES NOTIFICATIONS DESACTIVEES
    // ============================================

    private function deferQueuedNotification(): void
    {
        OrderNotification::query()

            ->whereKey($this->notificationId)

            ->where(
                'status',
                OrderNotification::STATUS_QUEUED
            )

            ->update([

                'status' =>
                    OrderNotification::STATUS_PENDING,

                'next_attempt_at' =>
                    now()->addMinutes(5),

                'last_error_code' =>
                    'NOTIFICATION_SENDING_DISABLED',

                'updated_at' =>
                    now(),

            ]);
    }

    // ============================================
    // RESERVATION TRANSACTIONNELLE
    // ============================================

    private function claimNotification(
        string $token
    ): ?OrderNotification {

        return DB::transaction(function () use (
            $token
        ): ?OrderNotification {

            $notification = OrderNotification::query()
                ->whereKey($this->notificationId)
                ->lockForUpdate()
                ->first();

            if ($notification === null) {
                return null;
            }

            if (
                $notification->status
                    !== OrderNotification::STATUS_QUEUED
            ) {
                return null;
            }

            if (
                !$notification->hasValidAttemptLimits()
                || !$notification->canRetry()
            ) {
                return null;
            }

            if (
                $notification->next_attempt_at !== null
                && $notification->next_attempt_at->isFuture()
            ) {
                return null;
            }

            if (
                $notification->attempts
                    >= self::MAX_ATTEMPTS
            ) {
                return null;
            }

            $notification->forceFill([

                'status' =>
                    OrderNotification::STATUS_PROCESSING,

                'attempts' =>
                    $notification->attempts + 1,

                'processing_token' =>
                    $token,

                'processing_started_at' =>
                    now(),

                'last_attempt_at' =>
                    now(),

                'next_attempt_at' =>
                    null,

                'last_error_code' =>
                    null,

            ]);

            $notification->saveOrFail();

            return $notification;

        }, 3);
    }

    // ============================================
    // VERIFICATION DU VERROU
    // ============================================

    private function ownsProcessingLock(
        OrderNotification $notification,
        string $token
    ): bool {

        return

            $notification->isProcessing()

            && !$notification->trashed()

            && is_string(
                $notification->processing_token
            )

            && hash_equals(
                $notification->processing_token,
                $token
            )

            && $notification->processing_started_at !== null

            && $notification->processing_started_at
                ->greaterThan(
                    now()->subSeconds(
                        self::PROCESSING_TIMEOUT
                    )
                );
    }

    // ============================================
    // RECUPERATION DE LA COMMANDE
    // ============================================

    private function resolveOrder(
        OrderNotification $notification
    ): Order {

        return Order::query()

            ->with([
                'user',
                'license',
                'purchaseLoyaltyTransaction',
            ])

            ->findOrFail(
                $notification->order_id
            );
    }

    // ============================================
    // VALIDATION COMMERCIALE
    // ============================================

    private function validateNotification(
        OrderNotification $notification,
        Order $order
    ): void {

        if (
            $notification->type
                !== OrderNotification::TYPE_ORDER_CONFIRMATION
        ) {

            throw new RuntimeException(
                'NOTIFICATION_INVALID_TYPE'
            );
        }

        if (
            !$notification->hasValidChannel()
            || !$notification->hasValidLocale()
        ) {

            throw new RuntimeException(
                'NOTIFICATION_INVALID_CONFIGURATION'
            );
        }

        if (
            !$order->isPaid()
            || !$order->hasRecordedConfirmation()
        ) {

            throw new RuntimeException(
                'NOTIFICATION_CONFIRMATION_REQUIRED'
            );
        }

        if (!$order->hasSupportedCurrency()) {

            throw new RuntimeException(
                'NOTIFICATION_INVALID_CURRENCY'
            );
        }

        if ($order->license === null) {

            throw new RuntimeException(
                'NOTIFICATION_LICENSE_REQUIRED'
            );
        }

        if (!app(LicenseGeneratorService::class)
            ->validFormat(
                $order->license->license_key
            )
        ) {

            throw new RuntimeException(
                'NOTIFICATION_INVALID_LICENSE'
            );
        }

        if ($notification->isManualResend()) {

            if (!$notification->hasManualResendReason()) {

                throw new RuntimeException(
                    'NOTIFICATION_INVALID_MANUAL_RESEND'
                );
            }

            $administrator = $notification
                ->requestedBy()
                ->first();

            if (
                $administrator === null
                || !$administrator->is_admin
            ) {

                throw new RuntimeException(
                    'NOTIFICATION_ADMIN_PERMISSION_REVOKED'
                );
            }

        } elseif (
            $order->hasConfirmationEmailBeenSent()
        ) {

            throw new RuntimeException(
                'NOTIFICATION_ALREADY_SENT'
            );
        }

        if (!filter_var(
            Setting::get(
                'notify_activation',
                'true'
            ),
            FILTER_VALIDATE_BOOLEAN
        )) {

            throw new RuntimeException(
                'NOTIFICATION_DISABLED'
            );
        }
    }

    // ============================================
    // VERIFICATION HMAC
    // ============================================

    private function validateRecipient(
        OrderNotification $notification,
        Order $order,
        OrderNotificationSecurityService $security
    ): string {

        $email = $security->normalizeRecipient(
            $order->email
        );

        if ($email === null) {

            throw new RuntimeException(
                'NOTIFICATION_INVALID_RECIPIENT'
            );
        }

        if (!$security->verifyRecipient(
            $email,
            $notification->recipient_hash
        )) {

            throw new RuntimeException(
                'NOTIFICATION_RECIPIENT_MISMATCH'
            );
        }

        return $email;
    }

    // ============================================
    // CLASSIFICATION ET TRAITEMENT DES INCIDENTS
    // ============================================

    private function handleFailure(
        string $token,
        OrderNotificationFailureService $failure,
        string $phase,
        string $errorCode,
        bool $transmissionStarted
    ): void {

        try {

            DB::transaction(function () use (
                $token,
                $failure,
                $phase,
                $errorCode,
                $transmissionStarted
            ): void {

                $notification = OrderNotification::query()

                    ->whereKey($this->notificationId)

                    ->lockForUpdate()

                    ->first();

                if (
                    $notification === null
                    || !$this->ownsProcessingLock(
                        $notification,
                        $token
                    )
                ) {
                    return;
                }

                $decision = $failure->classify(

                    $phase,

                    $errorCode,

                    (int) $notification->attempts,

                    min(
                        self::MAX_ATTEMPTS,
                        (int) $notification->max_attempts
                    ),

                    $transmissionStarted

                );

                $notification->forceFill([

                    'status' =>
                        $decision['status'],

                    'last_error_code' =>
                        $decision['error_code'],

                    'next_attempt_at' =>
                        $decision['retry_allowed']

                            ? now()->addSeconds(
                                $decision['retry_delay_seconds']
                            )

                            : null,

                    'failed_at' =>
                        $decision['status']
                            === OrderNotification::STATUS_FAILED

                            ? now()

                            : null,

                    'processing_token' =>
                        null,

                    'processing_started_at' =>
                        null,

                ]);

                $notification->saveOrFail();

            }, 3);

        } catch (Throwable $exception) {

            $this->logFailure(
                'failure_recording',
                $exception
            );

            // La maintenance recuperera
            // le traitement interrompu.
        }
    }

    // ============================================
    // ENREGISTREMENT DE L'ENVOI
    // ============================================

    private function markAsSent(
        string $token
    ): void {

        DB::transaction(function () use (
            $token
        ): void {

            $snapshot = OrderNotification::query()
                ->findOrFail($this->notificationId);

            $order = Order::query()

                ->whereKey($snapshot->order_id)

                ->lockForUpdate()

                ->firstOrFail();

            $notification = OrderNotification::query()

                ->whereKey($this->notificationId)

                ->lockForUpdate()

                ->firstOrFail();

            if (!$this->ownsProcessingLock(
                $notification,
                $token
            )) {

                throw new RuntimeException(
                    'NOTIFICATION_PROCESSING_LOCK_LOST'
                );
            }

            $sentAt = now();

            $notification->forceFill([

                'status' =>
                    OrderNotification::STATUS_SENT,

                'sent_at' =>
                    $sentAt,

                'failed_at' =>
                    null,

                'next_attempt_at' =>
                    null,

                'processing_token' =>
                    null,

                'processing_started_at' =>
                    null,

                'last_error_code' =>
                    null,

            ]);

            $notification->saveOrFail();

            if (
                $order->confirmation_email_sent_at === null
            ) {

                $order->forceFill([

                    'confirmation_email_sent_at' =>
                        $sentAt,

                ]);

                $order->saveOrFail();
            }

        }, 3);
    }

    // ============================================
    // JOURNALISATION SECURISEE
    // ============================================

    private function logFailure(
        string $stage,
        Throwable $exception
    ): void {

        Log::warning(
            'GESTPHAR : notification commerciale a verifier.',
            [
                'notification_id' =>
                    $this->notificationId,

                'stage' =>
                    $stage,

                'exception' =>
                    get_class($exception),
            ]
        );
    }

    // ============================================
    // INTERRUPTION DU JOB
    // ============================================

    public function failed(
        ?Throwable $exception
    ): void {

        Log::warning(
            'GESTPHAR : interruption du job de notification.',
            [
                'notification_id' =>
                    $this->notificationId,

                'exception' =>
                    $exception !== null
                        ? get_class($exception)
                        : null,
            ]
        );

        // Aucun renvoi automatique aveugle.
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public static function configurationStatus(): array
    {
        return [

            'queue' => self::QUEUE_NAME,

            'job_timeout_seconds' => 90,

            'processing_timeout_seconds' =>
                self::PROCESSING_TIMEOUT,

            'registry_max_attempts' =>
                self::MAX_ATTEMPTS,

            'encrypted_queue_payload' => true,

            'dispatch_after_commit' => true,

            'transactional_dispatch_override_supported' => true,

            'production_only' => true,

            'sending_switch_required' => true,

            'dedicated_hmac_required' => true,

            'recipient_hmac_verification' => true,

            'recipient_revalidation_before_send' => true,

            'smtp_transport_required' => true,

            'tls_required' => true,

            'log_mailer_allowed' => false,

            'recorded_confirmation_required' => true,

            'license_required' => true,

            'manual_resend_permission_rechecked' => true,

            'transactional_processing_claim' => true,

            'processing_token_required' => true,

            'failure_classifier_integrated' => true,

            'safe_retry_supported' => true,

            'disabled_sending_deferral' => true,

            'uncertain_smtp_result_requires_review' => true,

            'automatic_blind_retry' => false,

        ];
    }
}