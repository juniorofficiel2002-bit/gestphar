<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\PromotionRedemption;

class PaymentIntegrityService
{
    // ============================================
    // SOURCES DE CONFIRMATION
    // ============================================

    public const SOURCE_SIMPLYPAYE = 'simplypaye';

    public const SOURCE_MANUAL = 'manual';

    public static function confirmationSources(): array
    {
        return [
            self::SOURCE_SIMPLYPAYE,
            self::SOURCE_MANUAL,
        ];
    }

    public function validConfirmationSource(
        mixed $source
    ): bool {
        return in_array(
            $source,
            self::confirmationSources(),
            true
        );
    }

    // ============================================
    // NORMALISATION EXACTE DES MONTANTS
    // ============================================

    public function normalizeAmount(
        mixed $amount,
        bool $allowZero = false
    ): ?string {

        if (
            !is_string($amount)
            && !is_int($amount)
        ) {
            return null;
        }

        $amount = trim((string) $amount);

        if (!preg_match(
            '/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D',
            $amount
        )) {
            return null;
        }

        $parts = explode('.', $amount, 2);

        $integer = ltrim($parts[0], '0');

        if ($integer === '') {
            $integer = '0';
        }

        $decimal = str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        $normalized = $integer . '.' . $decimal;

        if (!$allowZero && $normalized === '0.00') {
            return null;
        }

        return $normalized;
    }

    // ============================================
    // CONVERSION EN UNITES MONETAIRES MINEURES
    // ============================================

    public function amountToMinorUnits(
        mixed $amount,
        bool $allowZero = false
    ): ?int {

        $normalized = $this->normalizeAmount(
            $amount,
            $allowZero
        );

        if ($normalized === null) {
            return null;
        }

        [$integer, $decimal] = explode(
            '.',
            $normalized,
            2
        );

        return ((int) $integer * 100)
            + (int) $decimal;
    }

    // ============================================
    // COMPARAISON EXACTE DES MONTANTS
    // ============================================

    public function amountsMatch(
        mixed $expected,
        mixed $received,
        bool $allowZero = false
    ): bool {

        $expectedAmount = $this->normalizeAmount(
            $expected,
            $allowZero
        );

        $receivedAmount = $this->normalizeAmount(
            $received,
            $allowZero
        );

        return $expectedAmount !== null

            && $receivedAmount !== null

            && $expectedAmount === $receivedAmount;
    }

    // ============================================
    // NORMALISATION DES DEVISES
    // ============================================

    public function normalizeCurrency(
        mixed $currency
    ): ?string {

        if (!is_string($currency)) {
            return null;
        }

        $currency = strtoupper(trim($currency));

        return in_array(
            $currency,
            PaymentAttempt::supportedCurrencies(),
            true
        ) ? $currency : null;
    }

    public function currenciesMatch(
        mixed $expected,
        mixed $received
    ): bool {

        $expectedCurrency = $this->normalizeCurrency(
            $expected
        );

        $receivedCurrency = $this->normalizeCurrency(
            $received
        );

        return $expectedCurrency !== null

            && $receivedCurrency !== null

            && $expectedCurrency === $receivedCurrency;
    }

    // ============================================
    // VALIDATION DES REFERENCES
    // ============================================

    public function validReference(
        mixed $reference
    ): bool {

        return is_string($reference)

            && preg_match(
                '/^[A-Za-z0-9_-]{1,100}$/D',
                $reference
            ) === 1;
    }

    public function referencesMatch(
        mixed $expected,
        mixed $received
    ): bool {

        return $this->validReference($expected)

            && $this->validReference($received)

            && hash_equals(
                $expected,
                $received
            );
    }

    // ============================================
    // IDENTIFIANTS DE TRANSACTION SIMPLYPAYE
    // ============================================

    public function normalizeTransactionNumber(
        mixed $number
    ): ?string {

        if (
            !is_string($number)
            && !is_int($number)
        ) {
            return null;
        }

        $number = trim((string) $number);

        if (!preg_match(
            '/^[A-Za-z0-9_-]{1,255}$/D',
            $number
        )) {
            return null;
        }

        return $number;
    }

    public function transactionNumbersMatch(
        mixed $expected,
        mixed $received
    ): bool {

        $expectedNumber =
            $this->normalizeTransactionNumber(
                $expected
            );

        $receivedNumber =
            $this->normalizeTransactionNumber(
                $received
            );

        return $expectedNumber !== null

            && $receivedNumber !== null

            && hash_equals(
                $expectedNumber,
                $receivedNumber
            );
    }

    // ============================================
    // VERIFICATION DU COMPTE MARCHAND
    // ============================================

    public function merchantMatches(
        mixed $receivedMerchant
    ): bool {

        $expectedMerchant = config(
            'services.simplypaye.merchant_code'
        );

        if (
            !is_string($expectedMerchant)

            || trim($expectedMerchant) === ''

            || !is_string($receivedMerchant)

            || trim($receivedMerchant) === ''
        ) {
            return false;
        }

        return hash_equals(
            trim($expectedMerchant),
            trim($receivedMerchant)
        );
    }

    // ============================================
    // VALIDATION GENERALE D'UNE COMMANDE
    // ============================================

    public function validateOrder(
        Order $order
    ): array {

        $errors = [];

        if (
            !$order->exists
            || $order->getKey() === null
        ) {
            $errors[] = 'PAYMENT_ORDER_NOT_PERSISTED';
        }

        if (!$this->validReference(
            $order->reference
        )) {
            $errors[] = 'PAYMENT_INVALID_REFERENCE';
        }

        if ($this->normalizeAmount(
            $order->amount
        ) === null) {
            $errors[] = 'PAYMENT_INVALID_AMOUNT';
        }

        if ($this->normalizeCurrency(
            $order->currency
        ) === null) {
            $errors[] = 'PAYMENT_INVALID_CURRENCY';
        }

        if (!in_array(
            $order->status,
            Order::statuses(),
            true
        )) {
            $errors[] = 'PAYMENT_INVALID_ORDER_STATUS';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    // ============================================
    // VALIDATION DU MOTIF DE CONFIRMATION MANUELLE
    // ============================================

    public function normalizeManualReason(
        mixed $reason
    ): ?string {

        if (!is_string($reason)) {
            return null;
        }

        $reason = trim($reason);

        if (!mb_check_encoding($reason, 'UTF-8')) {
            return null;
        }

        if (
            mb_strlen($reason) < 10
            || mb_strlen($reason) > 500
        ) {
            return null;
        }

        if (preg_match(
            '/[\x00-\x1F\x7F]/u',
            $reason
        )) {
            return null;
        }

        return $reason;
    }

    // ============================================
    // VALIDATION PRELIMINAIRE
    // CONFIRMATION MANUELLE ADMINISTRATIVE
    // ============================================

    public function validateManualConfirmation(
        Order $order,
        mixed $reason
    ): array {

        $validation = $this->validateOrder($order);

        $errors = $validation['errors'];

        if ($order->isBlocked()) {

            $errors[] = 'PAYMENT_ORDER_BLOCKED';
        }

        $normalizedReason =
            $this->normalizeManualReason($reason);

        if ($normalizedReason === null) {

            $errors[] =
                'PAYMENT_MANUAL_REASON_INVALID';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'source' => self::SOURCE_MANUAL,
            'reason' => $normalizedReason,

            // Une confirmation administrative
            // ne prouve pas un encaissement SimplyPaye.

            'provider_verified' => false,
        ];
    }

    // ============================================
    // INTEGRITE ENTRE COMMANDE ET TENTATIVE
    // ============================================

    public function validateAttemptAgainstOrder(
        Order $order,
        PaymentAttempt $attempt
    ): array {

        $validation = $this->validateOrder($order);

        $errors = $validation['errors'];

        if (
            !$attempt->exists
            || $attempt->getKey() === null
        ) {
            $errors[] =
                'PAYMENT_ATTEMPT_NOT_PERSISTED';
        }

        if (
            (string) $attempt->order_id
            !== (string) $order->getKey()
        ) {
            $errors[] = 'PAYMENT_ORDER_MISMATCH';
        }

        if (!$this->amountsMatch(
            $order->amount,
            $attempt->amount
        )) {
            $errors[] = 'PAYMENT_AMOUNT_MISMATCH';
        }

        if (!$this->currenciesMatch(
            $order->currency,
            $attempt->currency
        )) {
            $errors[] = 'PAYMENT_CURRENCY_MISMATCH';
        }

        if (
            $attempt->provider
            !== PaymentAttempt::PROVIDER_SIMPLYPAYE
        ) {
            $errors[] = 'PAYMENT_PROVIDER_MISMATCH';
        }

        if (
            $attempt->payment_method
            !== PaymentAttempt::METHOD_MOBILE_MONEY
        ) {
            $errors[] = 'PAYMENT_METHOD_MISMATCH';
        }

        if (!in_array(
            $attempt->mode,
            PaymentAttempt::supportedModes(),
            true
        )) {
            $errors[] = 'PAYMENT_INVALID_MODE';
        }

        if (
            $attempt->mode ===
                PaymentAttempt::MODE_PRODUCTION

            && $attempt->is_simulation === true
        ) {
            $errors[] = 'PAYMENT_SIMULATION_MISMATCH';
        }

        if (
            app()->environment('production')

            && $attempt->isSimulated()
        ) {
            $errors[] =
                'PAYMENT_SIMULATION_FORBIDDEN';
        }

        if (!in_array(
            $attempt->status,
            PaymentAttempt::statuses(),
            true
        )) {
            $errors[] =
                'PAYMENT_INVALID_ATTEMPT_STATUS';
        }

        return [
            'valid' => empty($errors),
            'errors' => array_values(
                array_unique($errors)
            ),
        ];
    }

    // ============================================
    // DETECTION DES PROMOTIONS
    // ============================================

    public function requiresPromotionValidation(
        Order $order
    ): bool {

        return $order->promotion_code_id !== null

            || filled($order->promotion_code)

            || !$this->amountsMatch(
                $order->discount_amount ?? '0',
                '0',
                true
            );
    }

    // ============================================
    // VALIDATION DES RESERVATIONS PROMOTIONNELLES
    // ============================================

    public function validatePromotion(
        Order $order,
        PromotionRedemption $redemption
    ): bool {

        if (!$redemption->isReserved()) {
            return false;
        }

        if (
            $order->getKey() === null

            || $order->promotion_code_id === null

            || (string) $redemption->order_id
                !== (string) $order->getKey()

            || (string) $redemption->promotion_code_id
                !== (string) $order->promotion_code_id
        ) {
            return false;
        }

        if (!$this->currenciesMatch(
            $order->currency,
            $redemption->currency
        )) {
            return false;
        }

        if (
            strtolower(trim(
                (string) $redemption->customer_email
            ))

            !== strtolower(trim(
                (string) $order->email
            ))
        ) {
            return false;
        }

        if (
            (string) $redemption->customer_phone
            !== (string) $order->phone
        ) {
            return false;
        }

        if (
            (string) $redemption->user_id
            !== (string) $order->user_id
        ) {
            return false;
        }

        if (!$this->amountsMatch(
            $order->original_amount,
            $redemption->original_amount
        )) {
            return false;
        }

        if (!$this->amountsMatch(
            $order->discount_amount,
            $redemption->discount_amount
        )) {
            return false;
        }

        if (!$this->amountsMatch(
            $order->amount,
            $redemption->final_amount
        )) {
            return false;
        }

        $original = $this->amountToMinorUnits(
            $order->original_amount
        );

        $discount = $this->amountToMinorUnits(
            $order->discount_amount
        );

        $final = $this->amountToMinorUnits(
            $order->amount
        );

        if (
            $original === null

            || $discount === null

            || $final === null
        ) {
            return false;
        }

        return $discount > 0

            && $final > 0

            && $original > $discount

            && ($original - $discount) === $final;
    }
}