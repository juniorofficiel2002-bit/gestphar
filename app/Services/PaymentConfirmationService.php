<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use App\Models\PromotionRedemption;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PaymentConfirmationService
{
    public function __construct(
        private readonly PaymentIntegrityService $integrity,
        private readonly LicenseGeneratorService $licenses,
        private readonly LoyaltyService $loyalty
    ) {
    }

    // ============================================
    // VERIFICATION ADMINISTRATIVE
    // ============================================

    private function requireAdministrator(): User
    {
        $authenticatedUser = auth()->user();

        if (!$authenticatedUser instanceof User) {

            throw new AuthorizationException(
                'Authentification obligatoire.'
            );
        }

        $administrator = User::query()
            ->find($authenticatedUser->getKey());

        if (
            !$administrator
            || !$administrator->is_admin
        ) {

            throw new AuthorizationException(
                'Cette opération est réservée aux administrateurs.'
            );
        }

        return $administrator;
    }

    // ============================================
    // CONFIRMATION MANUELLE
    // ============================================

    public function confirmManually(
        Order $order,
        string $reason
    ): Order {

        $administrator = $this->requireAdministrator();

        $normalizedReason = $this->integrity
            ->normalizeManualReason($reason);

        if ($normalizedReason === null) {

            throw ValidationException::withMessages([

                'reason' =>
                    'Le motif doit contenir entre 10 et 500 caractères.',

            ]);
        }

        if (
            !$order->exists
            || $order->getKey() === null
        ) {

            throw ValidationException::withMessages([

                'order' => 'Commande introuvable.',

            ]);
        }

        $confirmedOrder = DB::transaction(

            function () use (
                $order,
                $administrator,
                $normalizedReason
            ): Order {

                // 01. Verifier les droits.

                $admin = User::query()

                    ->whereKey($administrator->getKey())

                    ->lockForUpdate()

                    ->firstOrFail();

                if (!$admin->is_admin) {

                    throw new AuthorizationException(
                        'Autorisation administrative révoquée.'
                    );
                }

                // 02. Verrouiller la commande.

                $lockedOrder = Order::query()

                    ->whereKey($order->getKey())

                    ->lockForUpdate()

                    ->firstOrFail();

                // 03. Protection des doublons.

                if ($lockedOrder->hasRecordedConfirmation()) {

                    $this->ensureLicense(
                        $lockedOrder
                    );

                    $this->registerCommercialDelivery(
                        $lockedOrder
                    );

                    return $lockedOrder->refresh();
                }

                // 04. Verifier le statut.

                if (!in_array(

                    $lockedOrder->status,

                    [

                        Order::STATUS_PENDING,

                        Order::STATUS_FAILED,

                    ],

                    true

                )) {

                    throw ValidationException::withMessages([

                        'order' =>
                            'Cette commande ne peut pas être confirmée directement.',

                    ]);
                }

                // 05. Verifier l'integrite.

                $validation = $this->integrity

                    ->validateManualConfirmation(

                        $lockedOrder,

                        $normalizedReason

                    );

                if (!$validation['valid']) {

                    throw ValidationException::withMessages([

                        'order' =>
                            $validation['errors'],

                    ]);
                }

                // 06. Preserver les preuves financieres.

                if (

                    $lockedOrder->provider_verified

                    || $lockedOrder->provider_verified_at !== null

                    || $lockedOrder->confirmation_source !== null

                    || $lockedOrder->confirmed_at !== null

                ) {

                    throw ValidationException::withMessages([

                        'order' =>
                            'Cette commande nécessite une réconciliation financière.',

                    ]);
                }

                // 07. Verifier la promotion.

                $redemption = $this->resolvePromotion(
                    $lockedOrder
                );

                // 08. Confirmer la commande.

                $lockedOrder->forceFill([

                    'status' =>
                        Order::STATUS_PAID,

                    'confirmation_source' =>
                        Order::CONFIRMATION_MANUAL,

                    'confirmed_by' =>
                        $admin->getKey(),

                    'confirmed_at' => now(),

                    'confirmation_reason' =>
                        $normalizedReason,

                    'provider_verified' => false,

                    'provider_verified_at' => null,

                ]);

                $lockedOrder->saveOrFail();

                // 09. Generer la licence.

                $this->ensureLicense(
                    $lockedOrder
                );

                // 10. Confirmer la promotion.

                if ($redemption !== null) {

                    $this->redeemPromotion(
                        $redemption
                    );
                }

                // 11. Enregistrer la livraison commerciale.

                $this->registerCommercialDelivery(
                    $lockedOrder
                );

                return $lockedOrder->refresh();

            },

            3

        );

        // 12. Traiter uniquement apres validation SQL.

        DB::afterCommit(function () use (
            $confirmedOrder
        ): void {

            $this->processAfterConfirmation(
                (int) $confirmedOrder->getKey()
            );

        });

        return $confirmedOrder->refresh();
    }

    // ============================================
    // GENERATION UNIQUE DE LA LICENCE
    // ============================================

    private function ensureLicense(
        Order $order
    ): License {

        if (!$order->hasRecordedConfirmation()) {

            throw new RuntimeException(
                'PAYMENT_CONFIRMATION_REQUIRED'
            );
        }

        return $this->licenses
            ->createForOrder($order);
    }

    // ============================================
    // ENREGISTREMENT DE LA LIVRAISON COMMERCIALE
    // ============================================

    private function registerCommercialDelivery(
        Order $order
    ): void {

        if (
            config(
                'commercial-delivery.enabled',
                false
            ) !== true
        ) {

            return;
        }

        $service = app(
            CommercialDeliveryService::class
        );

        if (!$service->enabled()) {

            throw new RuntimeException(
                'COMMERCIAL_DELIVERY_INFRASTRUCTURE_UNAVAILABLE'
            );
        }

        $service->register($order);
    }

    // ============================================
    // VERIFICATION DE LA PROMOTION
    // ============================================

    private function resolvePromotion(
        Order $order
    ): ?PromotionRedemption {

        $redemption = PromotionRedemption::query()

            ->where(
                'order_id',
                $order->getKey()
            )

            ->lockForUpdate()

            ->first();

        if (!$this->integrity
            ->requiresPromotionValidation($order)
        ) {

            if ($redemption !== null) {

                throw ValidationException::withMessages([

                    'promotion' =>
                        'Une réservation promotionnelle incohérente a été détectée.',

                ]);
            }

            return null;
        }

        if (

            !$redemption

            || !$this->integrity->validatePromotion(
                $order,
                $redemption
            )

        ) {

            throw ValidationException::withMessages([

                'promotion' =>
                    'La réservation promotionnelle nécessite une vérification.',

            ]);
        }

        return $redemption;
    }

    // ============================================
    // VALIDATION DE LA PROMOTION
    // ============================================

    private function redeemPromotion(
        PromotionRedemption $redemption
    ): void {

        $updated = PromotionRedemption::query()

            ->whereKey($redemption->getKey())

            ->where(
                'status',
                PromotionRedemption::RESERVED
            )

            ->update([

                'status' =>
                    PromotionRedemption::REDEEMED,

                'redeemed_at' => now(),

                'released_at' => null,

            ]);

        if ($updated !== 1) {

            throw new RuntimeException(
                'PAYMENT_PROMOTION_CONFIRMATION_FAILED'
            );
        }
    }

    // ============================================
    // TRAITEMENTS APRES CONFIRMATION
    // ============================================

    private function processAfterConfirmation(
        int $orderId
    ): void {

        try {

            $order = Order::query()
                ->findOrFail($orderId);

            if (!$order->hasRecordedConfirmation()) {

                return;
            }

            // Nouveau circuit commercial centralise.

            if (
                config(
                    'commercial-delivery.enabled',
                    false
                ) === true
            ) {

                app(CommercialDeliveryService::class)

                    ->process($order);

                return;
            }

            // Circuit existant conserve lorsque
            // le nouveau module est desactive.

            $this->processLoyaltyReward(
                $orderId
            );

            $this->processConfirmationEmail(
                $orderId
            );

        } catch (Throwable $exception) {

            Log::warning(

                'GESTPHAR: commercial processing incomplete.',

                [

                    'order_id' => $orderId,

                    'exception' =>
                        get_class($exception),

                ]

            );
        }
    }

    // ============================================
    // ATTRIBUTION AUTOMATIQUE DES POINTS
    // ============================================

    private function processLoyaltyReward(
        int $orderId
    ): void {

        try {

            DB::transaction(function () use (
                $orderId
            ): void {

                $order = Order::query()

                    ->whereKey($orderId)

                    ->lockForUpdate()

                    ->firstOrFail();

                if (

                    !$order->hasRecordedConfirmation()

                    || !$order->hasLicense()

                    || $order->user_id === null

                ) {

                    return;
                }

                if ($order->hasLoyaltyReward()) {

                    if ($order->loyalty_rewarded_at === null) {

                        $order->forceFill([

                            'loyalty_rewarded_at' => now(),

                        ])->saveOrFail();
                    }

                    return;
                }

                if (
                    Setting::get(
                        'loyalty_enabled',
                        'false'
                    ) !== 'true'
                ) {

                    return;
                }

                $transaction = $this->loyalty
                    ->rewardOrder($order);

                if ($transaction === null) {

                    return;
                }

                $order->forceFill([

                    'loyalty_rewarded_at' => now(),

                ])->saveOrFail();

            }, 3);

        } catch (Throwable $exception) {

            Log::error(

                'GESTPHAR : attribution des points à réessayer.',

                [

                    'order_id' => $orderId,

                    'exception' =>
                        get_class($exception),

                ]

            );
        }
    }

    // ============================================
    // ENREGISTREMENT DE LA NOTIFICATION
    // ============================================

    private function processConfirmationEmail(
        int $orderId
    ): void {

        try {

            if (
                Setting::get(
                    'notify_activation',
                    'true'
                ) !== 'true'
            ) {

                return;
            }

            $order = Order::query()

                ->with([
                    'license',
                    'user',
                ])

                ->find($orderId);

            if (

                !$order

                || !$order->hasRecordedConfirmation()

                || !$order->hasLicense()

            ) {

                return;
            }

            if ($order->hasConfirmationEmailBeenSent()) {

                return;
            }

            app(OrderNotificationService::class)

                ->registerConfirmation($order);

        } catch (Throwable $exception) {

            Log::warning(

                'GESTPHAR : notification commerciale à régulariser.',

                [

                    'order_id' => $orderId,

                    'exception' =>
                        get_class($exception),

                ]

            );
        }
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'manual_confirmation_available' => true,

            'automatic_provider_confirmation_available' => false,

            'administrator_required' => true,

            'manual_reason_required' => true,

            'automatic_license_generation' => true,

            'automatic_loyalty_reward' => true,

            'automatic_confirmation_email' => true,

            'notification_registry_integrated' => true,

            'commercial_delivery_registry_integrated' => true,

            'commercial_delivery_transactional_registration' => true,

            'commercial_delivery_enabled' =>
                config(
                    'commercial-delivery.enabled',
                    false
                ),

            'legacy_commercial_processing_preserved' => true,

            'commercial_processing_after_commit' => true,

            'direct_confirmation_email' => false,

            'notification_scheduler_required' => true,

            'provider_verification_required_for_automatic_confirmation' => true,

            'manual_confirmation_triggers_payment' => false,

        ];
    }
}