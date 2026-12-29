<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Models\CommercialDelivery;
use App\Models\OrderNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CommercialDeliveryService
{
    public const DEFAULT_BATCH_SIZE = 50;

    public const MAXIMUM_BATCH_SIZE = 200;

    public const MAXIMUM_ATTEMPTS = 5;

    public const PROCESSING_TIMEOUT = 300;

    public function __construct(
        private readonly LicenseGeneratorService $licenses,
        private readonly LoyaltyService $loyalty,
        private readonly OrderNotificationService $notifications
    ) {
    }

    // ============================================
    // INFRASTRUCTURE
    // ============================================

    public function infrastructureAvailable(): bool
    {
        return Schema::hasTable('orders')
            && Schema::hasTable('licenses')
            && Schema::hasTable('settings')
            && Schema::hasTable('commercial_deliveries')
            && Schema::hasTable('loyalty_accounts')
            && Schema::hasTable('loyalty_transactions')
            && Schema::hasTable('order_notifications');
    }

    public function enabled(): bool
    {
        return app()->environment('production')

            && config(
                'commercial-delivery.enabled',
                false
            ) === true

            && $this->infrastructureAvailable();
    }

    public function recoveryEnabled(): bool
    {
        return $this->enabled()

            && config(
                'commercial-delivery.recovery_enabled',
                false
            ) === true;
    }

    // ============================================
    // AUTORISATION ADMINISTRATIVE
    // ============================================

    private function requireAdministrator(): User
    {
        $user = auth()->user();

        if (!$user instanceof User) {

            throw new AuthorizationException(
                'Authentification obligatoire.'
            );
        }

        $administrator = User::query()
            ->find($user->getKey());

        if (
            !$administrator
            || !$administrator->is_admin
        ) {

            throw new AuthorizationException(
                'Action réservée aux administrateurs.'
            );
        }

        return $administrator;
    }

    // ============================================
    // ELIGIBILITE COMMERCIALE
    // ============================================

    public function eligible(Order $order): bool
    {
        return $order->exists

            && $order->isPaid()

            && $order->hasSupportedCurrency()

            && $order->hasRecordedConfirmation()

            && !$order->isBlocked()

            && !$order->requiresReview()

            && !$order->isLegacyPaidOrder()

            && $this->licenses
                ->canGenerateForOrder($order);
    }

    // ============================================
    // ENREGISTREMENT TRANSACTIONNEL
    // ============================================

    public function register(
        Order $order
    ): CommercialDelivery {

        if (!$this->enabled()) {

            throw new RuntimeException(
                'COMMERCIAL_DELIVERY_DISABLED'
            );
        }

        return DB::transaction(function () use (
            $order
        ): CommercialDelivery {

            $lockedOrder = Order::query()

                ->whereKey($order->getKey())

                ->lockForUpdate()

                ->firstOrFail();

            if (!$this->eligible($lockedOrder)) {

                throw new RuntimeException(
                    'COMMERCIAL_ORDER_NOT_ELIGIBLE'
                );
            }

            $existing = CommercialDelivery::query()

                ->where(
                    'order_id',
                    $lockedOrder->getKey()
                )

                ->first();

            if ($existing !== null) {

                return $existing;
            }

            $delivery = new CommercialDelivery;

            $delivery->forceFill([

                'order_id' =>
                    $lockedOrder->getKey(),

                'status' =>
                    CommercialDelivery::STATUS_PENDING,

                'license_status' =>
                    CommercialDelivery::STEP_PENDING,

                'loyalty_status' =>
                    CommercialDelivery::STEP_PENDING,

                'notification_status' =>
                    CommercialDelivery::STEP_PENDING,

                'attempts' => 0,

                'max_attempts' =>
                    self::MAXIMUM_ATTEMPTS,

                'requires_review' => false,

            ]);

            $delivery->saveOrFail();

            return $delivery;

        }, 3);
    }

    // ============================================
    // RECHERCHE DE LA LIVRAISON
    // ============================================

    public function findForOrder(
        Order $order
    ): ?CommercialDelivery {

        if (
            !$order->exists
            || !$this->infrastructureAvailable()
        ) {

            return null;
        }

        return CommercialDelivery::query()

            ->where(
                'order_id',
                $order->getKey()
            )

            ->first();
    }

    // ============================================
    // RESERVATION DU TRAITEMENT
    // ============================================

    private function claim(
        CommercialDelivery $delivery
    ): ?string {

        $token = Str::random(64);

        $updated = CommercialDelivery::query()

            ->whereKey($delivery->getKey())

            ->retryCandidates()

            ->update([

                'status' =>
                    CommercialDelivery::STATUS_PROCESSING,

                'processing_token' => $token,

                'processing_started_at' => now(),

                'last_attempt_at' => now(),

                'attempts' => DB::raw('attempts + 1'),

                'next_attempt_at' => null,

                'updated_at' => now(),

            ]);

        return $updated === 1

            ? $token

            : null;
    }

    // ============================================
    // VERIFICATION DU TRAITEMENT ACTIF
    // ============================================

    private function lockedDelivery(
        int $deliveryId,
        string $token
    ): CommercialDelivery {

        return CommercialDelivery::query()

            ->whereKey($deliveryId)

            ->where(
                'status',
                CommercialDelivery::STATUS_PROCESSING
            )

            ->where('processing_token', $token)

            ->where('requires_review', false)

            ->lockForUpdate()

            ->firstOrFail();
    }

    // ============================================
    // TRAITEMENT COMMERCIAL
    // ============================================

    public function process(
        Order $order
    ): CommercialDelivery {

        if (!$this->enabled()) {

            throw new RuntimeException(
                'COMMERCIAL_DELIVERY_DISABLED'
            );
        }

        if (DB::transactionLevel() !== 0) {

            throw new RuntimeException(
                'COMMERCIAL_PROCESS_INSIDE_TRANSACTION'
            );
        }

        $delivery = $this->register($order);

        if (
            $delivery->isCompleted()
            || $delivery->needsReview()
        ) {

            return $delivery;
        }

        $token = $this->claim($delivery);

        if ($token === null) {

            return $delivery->refresh();
        }

        try {

            $this->processLicense(
                $delivery,
                $token
            );

            $this->processLoyalty(
                $delivery,
                $token
            );

            $this->processNotification(
                $delivery,
                $token
            );

            $this->complete(
                $delivery,
                $token
            );

        } catch (Throwable $exception) {

            $this->recordFailure(
                $delivery,
                $token,
                $exception
            );
        }

        return $delivery->refresh();
    }

    // ============================================
    // ETAPE 01 : LICENCE
    // ============================================

    private function processLicense(
        CommercialDelivery $delivery,
        string $token
    ): void {

        DB::transaction(function () use (
            $delivery,
            $token
        ): void {

            $order = Order::query()

                ->whereKey($delivery->order_id)

                ->lockForUpdate()

                ->firstOrFail();

            $locked = $this->lockedDelivery(
                (int) $delivery->getKey(),
                $token
            );

            if (!$this->eligible($order)) {

                throw new RuntimeException(
                    'COMMERCIAL_ORDER_NOT_ELIGIBLE'
                );
            }

            $license = $order->license()->first();

            if (
                !$license
                && $locked->licenseCompleted()
            ) {

                throw new RuntimeException(
                    'COMMERCIAL_PREVIOUS_LICENSE_MISSING'
                );
            }

            if (!$license) {

                if (
                    config(
                        'commercial-delivery.license_generation_enabled'
                    ) !== true
                ) {

                    throw new RuntimeException(
                        'COMMERCIAL_LICENSE_GENERATION_DISABLED'
                    );
                }

                $license = $this->licenses
                    ->createForOrder($order);
            }

            if (
                !$this->licenses->validFormat(
                    $license->license_key
                )
            ) {

                throw new RuntimeException(
                    'COMMERCIAL_INVALID_LICENSE'
                );
            }

            $locked->forceFill([

                'license_status' =>
                    CommercialDelivery::STEP_COMPLETED,

                'license_completed_at' =>
                    $locked->license_completed_at
                        ?? now(),

            ])->saveOrFail();

        }, 3);
    }

    // ============================================
    // ETAPE 02 : FIDELITE
    // ============================================

    private function processLoyalty(
        CommercialDelivery $delivery,
        string $token
    ): void {

        DB::transaction(function () use (
            $delivery,
            $token
        ): void {

            $order = Order::query()

                ->whereKey($delivery->order_id)

                ->lockForUpdate()

                ->firstOrFail();

            $locked = $this->lockedDelivery(
                (int) $delivery->getKey(),
                $token
            );

            if (
                !$this->eligible($order)
                || !$order->hasLicense()
                || !$locked->licenseCompleted()
            ) {

                throw new RuntimeException(
                    'COMMERCIAL_LOYALTY_NOT_ELIGIBLE'
                );
            }

            $existing = $this->loyalty
                ->findPurchaseReward($order);

            if (
                !$existing
                && (
                    $order->hasRecordedLoyaltyReward()

                    || $locked->loyalty_status ===
                        CommercialDelivery::STEP_COMPLETED
                )
            ) {

                throw new RuntimeException(
                    'COMMERCIAL_LOYALTY_RECORD_MISSING'
                );
            }

            if ($existing !== null) {

                // Reutiliser les controles du service
                // de fidelite, notamment le proprietaire.

                $reward = $this->loyalty
                    ->rewardOrder($order);

                if ($reward === null) {

                    throw new RuntimeException(
                        'COMMERCIAL_LOYALTY_INCONSISTENT'
                    );
                }

                $locked->forceFill([

                    'loyalty_status' =>
                        CommercialDelivery::STEP_COMPLETED,

                    'loyalty_completed_at' =>
                        $locked->loyalty_completed_at
                            ?? now(),

                ])->saveOrFail();

                return;
            }

            if ($locked->loyaltyCompleted()) {

                return;
            }

            if (

                config(
                    'commercial-delivery.loyalty_reward_enabled'
                ) !== true

                || !$this->loyalty->isEnabled()

                || $order->user_id === null

            ) {

                $locked->forceFill([

                    'loyalty_status' =>
                        CommercialDelivery::STEP_SKIPPED,

                ])->saveOrFail();

                return;
            }

            $customer = User::query()

                ->whereKey($order->user_id)

                ->lockForUpdate()

                ->first();

            if (!$customer) {

                throw new RuntimeException(
                    'COMMERCIAL_CUSTOMER_MISSING'
                );
            }

            if ($customer->is_admin) {

                $locked->forceFill([

                    'loyalty_status' =>
                        CommercialDelivery::STEP_SKIPPED,

                ])->saveOrFail();

                return;
            }

            $reward = $this->loyalty
                ->rewardOrder($order);

            if ($reward === null) {

                throw new RuntimeException(
                    'COMMERCIAL_LOYALTY_REVIEW_REQUIRED'
                );
            }

            $locked->forceFill([

                'loyalty_status' =>
                    CommercialDelivery::STEP_COMPLETED,

                'loyalty_completed_at' => now(),

            ])->saveOrFail();

        }, 3);
    }

    // ============================================
    // ETAPE 03 : NOTIFICATION COMMERCIALE
    // ============================================

    private function processNotification(
        CommercialDelivery $delivery,
        string $token
    ): void {

        DB::transaction(function () use (
            $delivery,
            $token
        ): void {

            $order = Order::query()

                ->whereKey($delivery->order_id)

                ->lockForUpdate()

                ->firstOrFail();

            $locked = $this->lockedDelivery(
                (int) $delivery->getKey(),
                $token
            );

            if (
                !$this->eligible($order)
                || !$order->hasLicense()
            ) {

                throw new RuntimeException(
                    'COMMERCIAL_NOTIFICATION_NOT_ELIGIBLE'
                );
            }

            $existing = $order->allNotifications()

                ->where(
                    'type',
                    OrderNotification::TYPE_ORDER_CONFIRMATION
                )

                ->where('is_manual_resend', false)

                ->first();

            if ($existing !== null) {

                // Ne pas recréer une notification
                // supprimée, annulée ou incertaine.

                if (

                    $existing->trashed()

                    || in_array(
                        $existing->status,
                        [
                            OrderNotification::STATUS_CANCELLED,
                            OrderNotification::STATUS_REQUIRES_REVIEW,
                            OrderNotification::STATUS_FAILED,
                        ],
                        true
                    )

                ) {

                    throw new RuntimeException(
                        'COMMERCIAL_NOTIFICATION_REVIEW_REQUIRED'
                    );
                }

                // Vérifier également le destinataire
                // enregistré via le service HMAC.

                $this->notifications
                    ->registerConfirmation($order);

                $locked->forceFill([

                    'notification_status' =>
                        CommercialDelivery::STEP_COMPLETED,

                    'notification_registered_at' =>
                        $locked->notification_registered_at
                            ?? $existing->created_at
                            ?? now(),

                ])->saveOrFail();

                return;
            }

            if (

                $locked->notification_status ===
                    CommercialDelivery::STEP_COMPLETED

                || $order->hasConfirmationEmailBeenSent()

            ) {

                throw new RuntimeException(
                    'COMMERCIAL_NOTIFICATION_RECORD_MISSING'
                );
            }

            if ($locked->notificationCompleted()) {

                return;
            }

            if (

                config(
                    'commercial-delivery.notification_registration_enabled'
                ) !== true

                || Setting::get(
                    'notify_activation',
                    'true'
                ) !== 'true'

            ) {

                $locked->forceFill([

                    'notification_status' =>
                        CommercialDelivery::STEP_SKIPPED,

                ])->saveOrFail();

                return;
            }

            $notification = $this->notifications
                ->registerConfirmation($order);

            if (

                $notification->trashed()

                || $notification->is_manual_resend

                || in_array(
                    $notification->status,
                    [
                        OrderNotification::STATUS_CANCELLED,
                        OrderNotification::STATUS_FAILED,
                        OrderNotification::STATUS_REQUIRES_REVIEW,
                    ],
                    true
                )

            ) {

                throw new RuntimeException(
                    'COMMERCIAL_NOTIFICATION_REVIEW_REQUIRED'
                );
            }

            $locked->forceFill([

                'notification_status' =>
                    CommercialDelivery::STEP_COMPLETED,

                'notification_registered_at' => now(),

            ])->saveOrFail();

        }, 3);
    }

    // ============================================
    // FINALISATION DE LA LIVRAISON
    // ============================================

    private function complete(
        CommercialDelivery $delivery,
        string $token
    ): void {

        DB::transaction(function () use (
            $delivery,
            $token
        ): void {

            $order = Order::query()

                ->whereKey($delivery->order_id)

                ->lockForUpdate()

                ->firstOrFail();

            $locked = $this->lockedDelivery(
                (int) $delivery->getKey(),
                $token
            );

            if (
                !$this->eligible($order)
                || !$locked->allStepsCompleted()
            ) {

                throw new RuntimeException(
                    'COMMERCIAL_DELIVERY_INCOMPLETE'
                );
            }

            $locked->forceFill([

                'status' =>
                    CommercialDelivery::STATUS_COMPLETED,

                'completed_at' => now(),

                'processing_token' => null,

                'processing_started_at' => null,

                'next_attempt_at' => null,

                'last_error_code' => null,

                'requires_review' => false,

            ])->saveOrFail();

        }, 3);
    }

    // ============================================
    // GESTION SECURISEE DES INCIDENTS
    // ============================================

    private function recordFailure(
        CommercialDelivery $delivery,
        string $token,
        Throwable $exception
    ): void {

        CommercialDelivery::query()

            ->whereKey($delivery->getKey())

            ->where('processing_token', $token)

            ->where(
                'status',
                CommercialDelivery::STATUS_PROCESSING
            )

            ->update([

                'status' =>
                    CommercialDelivery::STATUS_REQUIRES_REVIEW,

                'requires_review' => true,

                'last_error_code' =>
                    'COMMERCIAL_DELIVERY_REVIEW_REQUIRED',

                'processing_token' => null,

                'processing_started_at' => null,

                'next_attempt_at' => null,

                'updated_at' => now(),

            ]);

        Log::warning(

            'GESTPHAR: commercial delivery requires review.',

            [

                'delivery_id' =>
                    $delivery->getKey(),

                'order_id' =>
                    $delivery->order_id,

                'exception' =>
                    get_class($exception),

            ]
        );
    }

    // ============================================
    // SYNCHRONISATION DE LA LICENCE EXISTANTE
    // ============================================

    public function synchronizeLicense(
        CommercialDelivery $delivery
    ): CommercialDelivery {

        if (!$this->enabled()) {

            throw new RuntimeException(
                'COMMERCIAL_DELIVERY_DISABLED'
            );
        }

        return DB::transaction(function () use (
            $delivery
        ): CommercialDelivery {

            $order = Order::query()

                ->whereKey($delivery->order_id)

                ->lockForUpdate()

                ->firstOrFail();

            $locked = CommercialDelivery::query()

                ->whereKey($delivery->getKey())

                ->lockForUpdate()

                ->firstOrFail();

            if (

                !$this->eligible($order)

                || $locked->needsReview()

                || $locked->isProcessing()

            ) {

                throw new RuntimeException(
                    'COMMERCIAL_DELIVERY_NOT_ELIGIBLE'
                );
            }

            $license = $order->license()->first();

            if (!$license) {

                if ($locked->licenseCompleted()) {

                    $locked->forceFill([

                        'status' =>
                            CommercialDelivery::STATUS_REQUIRES_REVIEW,

                        'license_status' =>
                            CommercialDelivery::STEP_REQUIRES_REVIEW,

                        'requires_review' => true,

                        'last_error_code' =>
                            'COMMERCIAL_LICENSE_MISSING',

                        'completed_at' => null,

                    ])->saveOrFail();
                }

                return $locked;
            }

            if (
                !$this->licenses->validFormat(
                    $license->license_key
                )
            ) {

                $locked->forceFill([

                    'status' =>
                        CommercialDelivery::STATUS_REQUIRES_REVIEW,

                    'license_status' =>
                        CommercialDelivery::STEP_REQUIRES_REVIEW,

                    'requires_review' => true,

                    'last_error_code' =>
                        'COMMERCIAL_INVALID_LICENSE',

                    'completed_at' => null,

                ])->saveOrFail();

                return $locked;
            }

            $locked->forceFill([

                'license_status' =>
                    CommercialDelivery::STEP_COMPLETED,

                'license_completed_at' =>
                    $locked->license_completed_at
                        ?? now(),

            ]);

            if ($locked->isPending()) {

                $locked->status =
                    CommercialDelivery::STATUS_PARTIAL;
            }

            $locked->saveOrFail();

            return $locked;

        }, 3);
    }

    // ============================================
    // TRAITEMENT ADMINISTRATIF
    // ============================================

    public function processManually(
        Order $order
    ): CommercialDelivery {

        $this->requireAdministrator();

        return $this->process($order);
    }

    // ============================================
    // STATISTIQUES
    // ============================================

    public function statistics(): array
    {
        $this->requireAdministrator();

        if (!$this->infrastructureAvailable()) {

            return [

                'infrastructure_available' => false,

                'total' => 0,

            ];
        }

        return [

            'infrastructure_available' => true,

            'total' =>
                CommercialDelivery::count(),

            'pending' =>
                CommercialDelivery::pending()->count(),

            'processing' =>
                CommercialDelivery::processing()->count(),

            'partial' =>
                CommercialDelivery::query()

                    ->where(
                        'status',
                        CommercialDelivery::STATUS_PARTIAL
                    )

                    ->count(),

            'completed' =>
                CommercialDelivery::completed()->count(),

            'requires_review' =>
                CommercialDelivery::awaitingReview()->count(),

            'retry_candidates' =>
                CommercialDelivery::retryCandidates()->count(),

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

            'enabled' =>
                $this->enabled(),

            'recovery_enabled' =>
                $this->recoveryEnabled(),

            'production_only' => true,

            'recorded_confirmation_required' => true,

            'paid_order_required' => true,

            'unique_delivery_per_order' => true,

            'transactional_registration' => true,

            'atomic_processing_claim' => true,

            'processing_token_required' => true,

            'license_generation_integrated' => true,

            'license_synchronization' => true,

            'loyalty_service_integrated' => true,

            'notification_registry_integrated' => true,

            'existing_license_preserved' => true,

            'automatic_license_regeneration' => false,

            'automatic_blind_retry' => false,

            'historical_unverified_delivery' => false,

            'automatic_payment_initiation' => false,

            'automatic_payment_confirmation' => false,

            'direct_email_sending' => false,

        ];
    }
}