<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentAttempt;

class SimplyPayeVerificationService
{
    // ============================================
    // DEPENDANCES
    // ============================================

    public function __construct(
        private readonly SimplyPayeService $provider,
        private readonly PaymentIntegrityService $integrity
    ) {
    }

    // ============================================
    // VALIDATION DES DONNEES LOCALES
    // ============================================

    public function validateLocalTransaction(
        Order $order,
        PaymentAttempt $attempt
    ): array {

        $validation = $this->integrity

            ->validateAttemptAgainstOrder(
                $order,
                $attempt
            );

        $errors = $validation['errors'];

        if (!$this->provider->isConfigured()) {

            $errors[] =
                'SIMPLYPAYE_CONFIGURATION_INVALID';
        }

        if (!$this->provider->mobileMoneyEnabled()) {

            $errors[] =
                'SIMPLYPAYE_MOBILE_MONEY_DISABLED';
        }

        if (!$this->provider->isProduction()) {

            $errors[] =
                'SIMPLYPAYE_PRODUCTION_MODE_REQUIRED';
        }

        if (!app()->environment('production')) {

            $errors[] =
                'SIMPLYPAYE_PRODUCTION_ENVIRONMENT_REQUIRED';
        }

        if (

            $attempt->mode !==
                PaymentAttempt::MODE_PRODUCTION

            || $attempt->isSimulated()

        ) {

            $errors[] =
                'SIMPLYPAYE_SIMULATION_FORBIDDEN';
        }

        if (

            $this->integrity
                ->normalizeTransactionNumber(
                    $attempt->provider_order_number
                ) === null

        ) {

            $errors[] =
                'SIMPLYPAYE_TRANSACTION_NUMBER_INVALID';
        }

        if (!$this->integrity
            ->transactionNumbersMatch(

                $order->simplypaye_order_number,

                $attempt->provider_order_number

            )
        ) {

            $errors[] =
                'SIMPLYPAYE_TRANSACTION_MISMATCH';
        }

        if (!in_array(

            $order->status,

            [
                'pending',
                'requires_review',
            ],

            true

        )) {

            $errors[] =
                'SIMPLYPAYE_ORDER_STATUS_INVALID';
        }

        if ($order->hasRecordedConfirmation()) {

            $errors[] =
                'SIMPLYPAYE_ORDER_ALREADY_CONFIRMED';
        }

        return [

            'valid' => empty($errors),

            'errors' => array_values(
                array_unique($errors)
            ),

        ];
    }

    // ============================================
    // COMPARAISON DES PREUVES FINANCIERES
    // ============================================

    public function compareFinancialEvidence(
        Order $order,
        PaymentAttempt $attempt,
        array $evidence
    ): array {

        $errors = [];

        if (!$this->integrity->amountsMatch(

            $order->amount,

            $evidence['amount'] ?? null

        )) {

            $errors[] =
                'SIMPLYPAYE_AMOUNT_MISMATCH';
        }

        if (!$this->integrity->currenciesMatch(

            $order->currency,

            $evidence['currency'] ?? null

        )) {

            $errors[] =
                'SIMPLYPAYE_CURRENCY_MISMATCH';
        }

        if (!$this->integrity->merchantMatches(

            $evidence['merchant_code'] ?? null

        )) {

            $errors[] =
                'SIMPLYPAYE_MERCHANT_MISMATCH';
        }

        if (!$this->integrity->transactionNumbersMatch(

            $attempt->provider_order_number,

            $evidence['transaction_number'] ?? null

        )) {

            $errors[] =
                'SIMPLYPAYE_TRANSACTION_MISMATCH';
        }

        if (!$this->integrity->referencesMatch(

            $order->reference,

            $evidence['reference'] ?? null

        )) {

            $errors[] =
                'SIMPLYPAYE_REFERENCE_MISMATCH';
        }

        if (

            ($evidence['mode'] ?? null)
                !== 'production'

        ) {

            $errors[] =
                'SIMPLYPAYE_MODE_MISMATCH';
        }

        return [

            'valid' => empty($errors),

            'errors' => $errors,

            // Une comparaison correcte ne prouve pas
            // l'authenticite de la source des donnees.

            'payment_confirmed' => false,

            'provider_verified' => false,

        ];
    }

    // ============================================
    // VERIFICATION INDEPENDANTE
    // ============================================

    public function verify(
        Order $order,
        PaymentAttempt $attempt
    ): array {

        $validation = $this->validateLocalTransaction(

            $order,

            $attempt

        );

        if (!$validation['valid']) {

            return [

                'verified' => false,

                'status' => 'requires_review',

                'errors' => $validation['errors'],

                'external_request_performed' => false,

            ];
        }

        // Le format exact de la reponse SimplyPaye
        // doit etre valide avant tout appel utilise
        // pour confirmer un paiement commercial.

        return [

            'verified' => false,

            'status' => 'requires_review',

            'errors' => [

                'SIMPLYPAYE_RESPONSE_CONTRACT_NOT_VALIDATED',

            ],

            'external_request_performed' => false,

        ];
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' => true,

            'local_transaction_validation' => true,

            'amount_verification' => true,

            'currency_verification' => true,

            'merchant_verification' => true,

            'transaction_number_verification' => true,

            'reference_verification' => true,

            'production_mode_required' => true,

            'sandbox_confirmation_forbidden' => true,

            'provider_response_contract_validated' => false,

            'automatic_confirmation_enabled' => false,

            'ambiguous_response_rejected' => true,

            'payment_initiation_performed' => false,

            'database_write_performed' => false,

        ];
    }
}