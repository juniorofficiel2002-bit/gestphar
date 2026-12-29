<?php

namespace App\Services;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class LoyaltyService
{
    // ============================================
    // CONFIGURATION DU PROGRAMME DE FIDELITE
    // ============================================

    public const DEFAULT_PURCHASE_POINTS = 100;

    public const MIN_PURCHASE_POINTS = 1;

    public const MAX_PURCHASE_POINTS = 10000;

    public const TYPE_PURCHASE = 'purchase';

    // ============================================
    // ETAT DU PROGRAMME DE FIDELITE
    // ============================================

    public function isEnabled(): bool
    {
        return Setting::get(
            'loyalty_enabled',
            'false'
        ) === 'true';
    }

    // ============================================
    // NOMBRE DE POINTS PAR ACHAT
    // ============================================

    public function purchasePoints(): ?int
    {
        $points = filter_var(

            Setting::get(

                'loyalty_purchase_points',

                (string) self::DEFAULT_PURCHASE_POINTS

            ),

            FILTER_VALIDATE_INT

        );

        if (

            $points === false

            || $points < self::MIN_PURCHASE_POINTS

            || $points > self::MAX_PURCHASE_POINTS

        ) {

            return null;
        }

        return $points;
    }

    // ============================================
    // VERIFICATION DU NOMBRE DE POINTS
    // ============================================

    public function validPurchasePoints(
        mixed $points
    ): bool {

        if (

            !is_int($points)

            && !is_string($points)

        ) {

            return false;
        }

        $validated = filter_var(

            $points,

            FILTER_VALIDATE_INT

        );

        return $validated !== false

            && $validated >= self::MIN_PURCHASE_POINTS

            && $validated <= self::MAX_PURCHASE_POINTS;
    }

    // ============================================
    // VERIFICATION DE LA CONFIRMATION
    // ============================================

    public function hasEligibleConfirmation(
        Order $order
    ): bool {

        if (!$order->isPaid()) {

            return false;
        }

        if (!$order->hasSupportedCurrency()) {

            return false;
        }

        if (!$order->hasRecordedConfirmation()) {

            return false;
        }

        // ========================================
        // CONFIRMATION MANUELLE ADMINISTRATIVE
        // ========================================

        if ($order->isManuallyConfirmed()) {

            return $order->confirmed_by !== null

                && $order->confirmed_at !== null

                && filled(
                    $order->confirmation_reason
                );
        }

        // ========================================
        // CONFIRMATION AUTOMATIQUE SIMPLYPAYE
        // ========================================

        return $order->isAutomaticallyConfirmed()

            && $order->hasVerifiedProviderPayment();
    }

    // ============================================
    // VERIFICATION DU CLIENT
    // ============================================

    public function isEligibleCustomer(
        ?User $user
    ): bool {

        return $user !== null

            && $user->exists

            && !$user->is_admin;
    }

    // ============================================
    // REFERENCE UNIQUE DE RECOMPENSE
    // ============================================

    public function purchaseReference(
        int $orderId
    ): string {

        if ($orderId <= 0) {

            throw new InvalidArgumentException(
                'LOYALTY_INVALID_ORDER_ID'
            );
        }

        return 'LOY-PURCHASE-' . $orderId;
    }

    // ============================================
    // RECHERCHE D'UNE RECOMPENSE EXISTANTE
    // ============================================

    public function findPurchaseReward(
        Order $order
    ): ?LoyaltyTransaction {

        if (

            !$order->exists

            || $order->getKey() === null

        ) {

            return null;
        }

        return LoyaltyTransaction::query()

            ->where(

                'order_id',

                $order->getKey()

            )

            ->where(

                'type',

                self::TYPE_PURCHASE

            )

            ->first();
    }

    // ============================================
    // VERIFICATION D'UNE RECOMPENSE EXISTANTE
    // ============================================

    public function hasPurchaseReward(
        Order $order
    ): bool {

        return $this->findPurchaseReward(
            $order
        ) !== null;
    }

    // ============================================
    // ATTRIBUTION AUTOMATIQUE DES POINTS
    // ============================================

    public function rewardOrder(
        Order $order
    ): ?LoyaltyTransaction {

        if (

            !$order->exists

            || $order->getKey() === null

        ) {

            throw new InvalidArgumentException(
                'LOYALTY_ORDER_NOT_FOUND'
            );
        }

        return DB::transaction(

            function () use (
                $order
            ): ?LoyaltyTransaction {

                // ====================================
                // 1. VERROUILLER LA COMMANDE
                // ====================================

                $lockedOrder = Order::query()

                    ->whereKey(
                        $order->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                // ====================================
                // 2. VERIFIER LA CONFIRMATION
                // ====================================

                if (!$this->hasEligibleConfirmation(
                    $lockedOrder
                )) {

                    return null;
                }

                // ====================================
                // 3. VERIFIER LE PROPRIETAIRE
                // ====================================

                if ($lockedOrder->user_id === null) {

                    // Les commandes invitées seront
                    // traitées après rattachement sécurisé.

                    return null;
                }

                // ====================================
                // 4. VERIFIER LA LICENCE
                // ====================================

                if (
                    !$lockedOrder->license()->exists()
                ) {

                    return null;
                }

                // ====================================
                // 5. VERROUILLER LE CLIENT
                // ====================================

                $user = User::query()

                    ->whereKey(
                        $lockedOrder->user_id
                    )

                    ->lockForUpdate()

                    ->first();

                if (!$this->isEligibleCustomer(
                    $user
                )) {

                    return null;
                }

                // ====================================
                // 6. PROTECTION CONTRE LES DOUBLONS
                // ====================================

                $existing = LoyaltyTransaction::query()

                    ->where(

                        'order_id',

                        $lockedOrder->getKey()

                    )

                    ->where(

                        'type',

                        self::TYPE_PURCHASE

                    )

                    ->lockForUpdate()

                    ->first();

                if ($existing !== null) {

                    $existingAccount =
                        LoyaltyAccount::query()

                            ->whereKey(
                                $existing->loyalty_account_id
                            )

                            ->firstOrFail();

                    // Ne jamais attribuer une deuxième
                    // récompense à un autre propriétaire.

                    if (

                        (string) $existingAccount->user_id

                        !== (string) $user->getKey()

                    ) {

                        throw new RuntimeException(
                            'LOYALTY_REWARD_OWNER_MISMATCH'
                        );
                    }

                    $this->recordRewardDate(

                        $lockedOrder,

                        $existing

                    );

                    return $existing;
                }

                // ====================================
                // 7. VERIFIER LES PARAMETRES
                // ====================================

                if (!$this->isEnabled()) {

                    return null;
                }

                $points = $this->purchasePoints();

                if ($points === null) {

                    return null;
                }

                // ====================================
                // 8. CREER LE COMPTE DE FIDELITE
                // ====================================

                $account = LoyaltyAccount::query()

                    ->firstOrCreate(

                        [

                            'user_id' =>
                                $user->getKey(),

                        ],

                        [

                            'points' => 0,

                            'lifetime_points' => 0,

                            'is_active' => true,

                        ]

                    );

                // ====================================
                // 9. VERROUILLER LE COMPTE
                // ====================================

                $account = LoyaltyAccount::query()

                    ->whereKey(
                        $account->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                if (!$account->is_active) {

                    return null;
                }

                // ====================================
                // 10. VERIFIER LES SOLDES
                // ====================================

                if (

                    $account->points < 0

                    || $account->lifetime_points < 0

                    || $account->points >
                        $account->lifetime_points

                ) {

                    throw new RuntimeException(
                        'LOYALTY_INVALID_ACCOUNT_BALANCE'
                    );
                }

                if (

                    $account->points >
                        PHP_INT_MAX - $points

                    || $account->lifetime_points >
                        PHP_INT_MAX - $points

                ) {

                    throw new RuntimeException(
                        'LOYALTY_BALANCE_OVERFLOW'
                    );
                }

                // ====================================
                // 11. CALCULER LES NOUVEAUX SOLDES
                // ====================================

                $newBalance =

                    $account->points

                    + $points;

                $newLifetimePoints =

                    $account->lifetime_points

                    + $points;

                // ====================================
                // 12. METTRE A JOUR LE COMPTE
                // ====================================

                $account->forceFill([

                    'points' =>
                        $newBalance,

                    'lifetime_points' =>
                        $newLifetimePoints,

                ]);

                $account->saveOrFail();

                // ====================================
                // 13. CREER LA TRANSACTION
                // ====================================

                $transaction = new LoyaltyTransaction();

                $transaction->forceFill([

                    'loyalty_account_id' =>
                        $account->getKey(),

                    'order_id' =>
                        $lockedOrder->getKey(),

                    'created_by' =>
                        null,

                    'reference' =>
                        $this->purchaseReference(
                            (int) $lockedOrder->getKey()
                        ),

                    'type' =>
                        self::TYPE_PURCHASE,

                    'points' =>
                        $points,

                    'balance_after' =>
                        $newBalance,

                    'description' =>
                        'Achat GESTPHAR confirmé',

                ]);

                $transaction->saveOrFail();

                // ====================================
                // 14. ENREGISTRER LA DATE
                // ====================================

                $this->recordRewardDate(

                    $lockedOrder,

                    $transaction

                );

                return $transaction;

            },

            3

        );
    }

    // ============================================
    // ENREGISTREMENT DE LA DATE DE RECOMPENSE
    // ============================================

    private function recordRewardDate(

        Order $order,

        LoyaltyTransaction $transaction

    ): void {

        if ($order->loyalty_rewarded_at !== null) {

            return;
        }

        $order->forceFill([

            'loyalty_rewarded_at' =>

                $transaction->created_at

                ?? now(),

        ]);

        $order->saveOrFail();
    }

    // ============================================
    // DIAGNOSTIC DU PROGRAMME
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'enabled' =>
                $this->isEnabled(),

            'purchase_points' =>
                $this->purchasePoints(),

            'default_purchase_points' =>
                self::DEFAULT_PURCHASE_POINTS,

            'minimum_purchase_points' =>
                self::MIN_PURCHASE_POINTS,

            'maximum_purchase_points' =>
                self::MAX_PURCHASE_POINTS,

            'supported_currencies' =>
                Order::supportedCurrencies(),

            'manual_confirmation_eligible' =>
                true,

            'simplypaye_confirmation_eligible' =>
                true,

            'recorded_confirmation_required' =>
                true,

            'license_required' =>
                true,

            'registered_customer_required' =>
                true,

            'administrator_accounts_excluded' =>
                true,

            'automatic_account_creation' =>
                true,

            'duplicate_reward_protection' =>
                true,

            'transaction_locking_configured' =>
                true,

            'guest_order_reward_requires_account_link' =>
                true,

        ];
    }
}