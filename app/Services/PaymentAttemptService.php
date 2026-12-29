<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class PaymentAttemptService
{
    public function __construct(
        private readonly SimplyPayeService $simplyPaye
    ) {
    }

    // ============================================
    // NORMALISATION DU NUMERO MOBILE MONEY
    // ============================================

    public function normalizePhone(string $phone): string
    {
        $phone = trim($phone);

        $phone = preg_replace(
            '/[\s().-]+/u',
            '',
            $phone
        ) ?? '';

        if (str_starts_with($phone, '+243')) {

            $phone = substr($phone, 1);

        } elseif (str_starts_with($phone, '00243')) {

            $phone = substr($phone, 2);

        } elseif (preg_match('/^0[0-9]{9}$/D', $phone)) {

            $phone = '243' . substr($phone, 1);

        } elseif (preg_match('/^[0-9]{9}$/D', $phone)) {

            $phone = '243' . $phone;

        }

        if (!$this->validPhone($phone)) {

            throw new InvalidArgumentException(
                'PAYMENT_INVALID_PHONE'
            );
        }

        return $phone;
    }

    public function validPhone(string $phone): bool
    {
        return preg_match(
            '/^243[0-9]{9}$/D',
            $phone
        ) === 1;
    }

    // ============================================
    // VALIDATION DES DEVISES
    // ============================================

    public function validCurrency(string $currency): bool
    {
        return in_array(

            $currency,

            PaymentAttempt::supportedCurrencies(),

            true

        );
    }

    // ============================================
    // VALIDATION DES MONTANTS
    // ============================================

    public function validAmount(mixed $amount): bool
    {
        if (!is_string($amount) && !is_int($amount)) {

            return false;
        }

        $amount = (string) $amount;

        // Les montants entiers sont conservés
        // conformément au service SimplyPaye actuel.

        if (!preg_match(
            '/^[1-9][0-9]{0,7}(?:\.00)?$/D',
            $amount
        )) {

            return false;
        }

        return true;
    }

    // ============================================
    // GENERATION DES REFERENCES
    // ============================================

    public function generateReference(): string
    {
        return (string) Str::uuid();
    }

    // ============================================
    // GENERATION DES CLES D'IDEMPOTENCE
    // ============================================

    public function generateIdempotencyKey(

        string $reference,

        string $mode

    ): string {

        if (!Str::isUuid($reference)) {

            throw new InvalidArgumentException(
                'PAYMENT_INVALID_REFERENCE'
            );
        }

        if (!in_array(

            $mode,

            PaymentAttempt::supportedModes(),

            true

        )) {

            throw new InvalidArgumentException(
                'PAYMENT_INVALID_MODE'
            );
        }

        return 'gestphar-' . hash(

            'sha256',

            implode('|', [

                PaymentAttempt::PROVIDER_SIMPLYPAYE,

                $mode,

                $reference,

            ])

        );
    }

    // ============================================
    // VERIFICATION DE LA CONFIGURATION
    // ============================================

    private function ensurePaymentAvailable(): void
    {
        if (!$this->simplyPaye->isConfigured()) {

            throw new RuntimeException(
                'PAYMENT_PROVIDER_NOT_CONFIGURED'
            );
        }

        if (!$this->simplyPaye->mobileMoneyEnabled()) {

            throw new RuntimeException(
                'PAYMENT_MOBILE_MONEY_DISABLED'
            );
        }

        if (!$this->simplyPaye->validWebhookUrl()) {

            throw new RuntimeException(
                'PAYMENT_INVALID_WEBHOOK_URL'
            );
        }

        if (
            app()->environment('production')

            && !$this->simplyPaye->isProduction()
        ) {

            throw new RuntimeException(
                'PAYMENT_SANDBOX_FORBIDDEN_IN_PRODUCTION'
            );
        }

        if (
            !app()->environment('production')

            && $this->simplyPaye->isProduction()
        ) {

            throw new RuntimeException(
                'PAYMENT_PRODUCTION_MODE_FORBIDDEN'
            );
        }
    }

    // ============================================
    // VALIDATION DE LA COMMANDE
    // ============================================

    private function validateOrder(Order $order): void
    {
        if (!$order->exists) {

            throw new InvalidArgumentException(
                'PAYMENT_ORDER_NOT_FOUND'
            );
        }

        if ($order->isPaid()) {

            throw new RuntimeException(
                'PAYMENT_ORDER_ALREADY_PAID'
            );
        }

        if ($order->isBlocked()) {

            throw new RuntimeException(
                'PAYMENT_ORDER_BLOCKED'
            );
        }

        if ($order->requiresReview()) {

            throw new RuntimeException(
                'PAYMENT_ORDER_REQUIRES_REVIEW'
            );
        }

        if (!$this->validCurrency(
            (string) $order->currency
        )) {

            throw new InvalidArgumentException(
                'PAYMENT_INVALID_CURRENCY'
            );
        }

        if (!$this->validAmount($order->amount)) {

            throw new InvalidArgumentException(
                'PAYMENT_INVALID_AMOUNT'
            );
        }

        if ($order->hasLicense()) {

            throw new RuntimeException(
                'PAYMENT_ORDER_ALREADY_HAS_LICENSE'
            );
        }

        if ($order->hasConfirmedPayment()) {

            throw new RuntimeException(
                'PAYMENT_ALREADY_CONFIRMED'
            );
        }

        if ($order->hasPaymentAttemptRequiringReview()) {

            throw new RuntimeException(
                'PAYMENT_ATTEMPT_REQUIRES_REVIEW'
            );
        }
    }

    // ============================================
    // RECHERCHE D'UNE TENTATIVE ACTIVE
    // ============================================

    public function findActiveAttempt(
        Order $order
    ): ?PaymentAttempt {

        return $order->activePaymentAttempts()

            ->orderByDesc('attempt_number')

            ->first();
    }

    // ============================================
    // DERNIERE TENTATIVE
    // ============================================

    public function findLatestAttempt(
        Order $order
    ): ?PaymentAttempt {

        return $order->allPaymentAttempts()

            ->orderByDesc('attempt_number')

            ->first();
    }

    // ============================================
    // NUMEROTATION DES TENTATIVES
    // ============================================

    private function nextAttemptNumber(
        Order $order
    ): int {

        $lastNumber = $order->allPaymentAttempts()

            ->max('attempt_number');

        return ((int) $lastNumber) + 1;
    }

    // ============================================
    // CREATION SECURISEE DE LA PREMIERE TENTATIVE
    // ============================================

    public function createInitialAttempt(
        Order $order
    ): PaymentAttempt {

        $this->ensurePaymentAvailable();

        if (!$order->exists) {

            throw new InvalidArgumentException(
                'PAYMENT_ORDER_NOT_FOUND'
            );
        }

        return DB::transaction(function () use (
            $order
        ): PaymentAttempt {

            // Toujours recharger la commande
            // et verrouiller son enregistrement.

            $lockedOrder = Order::query()

                ->whereKey($order->getKey())

                ->lockForUpdate()

                ->firstOrFail();

            $this->validateOrder($lockedOrder);

            if (!$lockedOrder->isPending()) {

                throw new RuntimeException(
                    'PAYMENT_ORDER_NOT_PENDING'
                );
            }

            // Les anciennes transactions doivent
            // être réconciliées avant toute création.

            if ($lockedOrder->hasLegacyPaymentReference()) {

                throw new RuntimeException(
                    'PAYMENT_LEGACY_TRANSACTION_REQUIRES_REVIEW'
                );
            }

            // Une nouvelle soumission ne doit pas
            // créer une deuxième tentative.

            $existingAttempt = $this->findLatestAttempt(
                $lockedOrder
            );

            if ($existingAttempt !== null) {

                if (
                    $existingAttempt->isActive()

                    && !$existingAttempt->trashed()

                    && !$existingAttempt->needsReview()

                    && $existingAttempt->mode ===
                        $this->simplyPaye->mode()
                ) {

                    return $existingAttempt;
                }

                throw new RuntimeException(
                    'PAYMENT_ATTEMPT_ALREADY_EXISTS'
                );
            }

            return $this->persistAttempt(

                $lockedOrder,

                $this->normalizePhone(
                    (string) $lockedOrder->phone
                )

            );

        }, 3);
    }

    // ============================================
    // ENREGISTREMENT INTERNE
    // ============================================

    private function persistAttempt(

        Order $order,

        string $phone

    ): PaymentAttempt {

        $reference = $this->generateReference();

        $mode = $this->simplyPaye->mode();

        $attempt = new PaymentAttempt();

        $attempt->forceFill([

            'reference' => $reference,

            'order_id' => $order->getKey(),

            'attempt_number' =>
                $this->nextAttemptNumber($order),

            'provider' =>
                PaymentAttempt::PROVIDER_SIMPLYPAYE,

            'mode' => $mode,

            'payment_method' =>
                PaymentAttempt::METHOD_MOBILE_MONEY,

            'provider_order_number' => null,

            'idempotency_key' =>
                $this->generateIdempotencyKey(
                    $reference,
                    $mode
                ),

            'phone' => $phone,

            'amount' => $order->amount,

            'currency' => $order->currency,

            'status' =>
                PaymentAttempt::STATUS_CREATED,

            'provider_status' => null,

            'failure_code' => null,

            'failure_reason' => null,

            'is_simulation' =>
                $mode === PaymentAttempt::MODE_SANDBOX
                    ? true
                    : null,

            'requires_review' => false,

            'verification_count' => 0,

            'last_http_status' => null,

        ]);

        $attempt->saveOrFail();

        return $attempt;
    }

    // ============================================
    // ADMISSIBILITE PRELIMINAIRE A UNE RELANCE
    // ============================================

    public function isRetryCandidate(
        Order $order
    ): bool {

        return $order->isRetryCandidate();
    }

    // ============================================
    // DIAGNOSTIC SANS APPEL EXTERNE
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'environment' =>
                app()->environment(),

            'provider' =>
                PaymentAttempt::PROVIDER_SIMPLYPAYE,

            'mode' =>
                $this->simplyPaye->mode(),

            'payment_method' =>
                PaymentAttempt::METHOD_MOBILE_MONEY,

            'supported_currencies' =>
                PaymentAttempt::supportedCurrencies(),

            'provider_configured' =>
                $this->simplyPaye->isConfigured(),

            'mobile_money_enabled' =>
                $this->simplyPaye->mobileMoneyEnabled(),

            'card_enabled' => false,

            'idempotency_enabled' => true,

            'transaction_locking_enabled' => true,

            'retry_requires_provider_verification' => true,

            'external_request_performed' => false,

        ];
    }
}