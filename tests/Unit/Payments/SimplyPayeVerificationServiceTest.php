<?php

namespace Tests\Unit\Payments;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\PaymentIntegrityService;
use App\Services\SimplyPayeVerificationService;
use Tests\TestCase;

class SimplyPayeVerificationServiceTest extends TestCase
{
    // ============================================
    // CONFIGURATION ISOLEE
    // ============================================

    protected function setUp(): void
    {
        parent::setUp();

        config([

            'services.simplypaye.mode' =>
                'sandbox',

            'services.simplypaye.api_key' =>
                'TEST_API_KEY_NOT_REAL',

            'services.simplypaye.merchant_code' =>
                'TEST_MERCHANT',

            'services.simplypaye.webhook_secret' =>
                'TEST_SECRET_NOT_REAL',

            'order-notifications.dispatch_enabled' =>
                false,

        ]);

        \Illuminate\Support\Facades\Http::preventStrayRequests();
    }

    // ============================================
    // MONTANTS
    // ============================================

    public function test_identical_amounts_are_accepted(): void
    {
        $service = app(
            PaymentIntegrityService::class
        );

        $this->assertTrue(
            $service->amountsMatch(
                '1000',
                '1000.00'
            )
        );

        $this->assertTrue(
            $service->amountsMatch(
                '1',
                '1.00'
            )
        );
    }

    public function test_different_amounts_are_rejected(): void
    {
        $service = app(
            PaymentIntegrityService::class
        );

        $this->assertFalse(
            $service->amountsMatch(
                '1000',
                '999.99'
            )
        );
    }

    public function test_invalid_amounts_are_rejected(): void
    {
        $service = app(
            PaymentIntegrityService::class
        );

        foreach ([
            '0',
            '-1000',
            'ABC',
            '1e3',
        ] as $amount) {

            $this->assertNull(
                $service->normalizeAmount(
                    $amount
                )
            );
        }
    }

    // ============================================
    // DEVISES
    // ============================================

    public function test_supported_currencies_match(): void
    {
        $service = app(
            PaymentIntegrityService::class
        );

        $this->assertTrue(
            $service->currenciesMatch(
                'CDF',
                'CDF'
            )
        );

        $this->assertTrue(
            $service->currenciesMatch(
                'USD',
                'USD'
            )
        );
    }

    public function test_currency_substitution_is_rejected(): void
    {
        $service = app(
            PaymentIntegrityService::class
        );

        $this->assertFalse(
            $service->currenciesMatch(
                'CDF',
                'USD'
            )
        );
    }

    public function test_unsupported_currency_is_rejected(): void
    {
        $service = app(
            PaymentIntegrityService::class
        );

        $this->assertFalse(
            $service->currenciesMatch(
                'EUR',
                'EUR'
            )
        );
    }

    // ============================================
    // COMPTE MARCHAND
    // ============================================

    public function test_configured_merchant_is_accepted(): void
    {
        $this->assertTrue(

            app(PaymentIntegrityService::class)

                ->merchantMatches(
                    'TEST_MERCHANT'
                )

        );
    }

    public function test_different_merchant_is_rejected(): void
    {
        $this->assertFalse(

            app(PaymentIntegrityService::class)

                ->merchantMatches(
                    'OTHER_MERCHANT'
                )

        );
    }

    public function test_missing_merchant_is_rejected(): void
    {
        $this->assertFalse(

            app(PaymentIntegrityService::class)

                ->merchantMatches(null)

        );
    }

    // ============================================
    // NUMEROS DE TRANSACTION
    // ============================================

    public function test_identical_transaction_numbers_match(): void
    {
        $this->assertTrue(

            app(PaymentIntegrityService::class)

                ->transactionNumbersMatch(
                    'TX-001',
                    'TX-001'
                )

        );
    }

    public function test_different_transaction_numbers_are_rejected(): void
    {
        $this->assertFalse(

            app(PaymentIntegrityService::class)

                ->transactionNumbersMatch(
                    'TX-001',
                    'TX-002'
                )

        );
    }

    public function test_invalid_transaction_number_is_rejected(): void
    {
        $this->assertNull(

            app(PaymentIntegrityService::class)

                ->normalizeTransactionNumber(
                    '../TEST'
                )

        );
    }

    // ============================================
    // SEPARATION SANDBOX ET PRODUCTION
    // ============================================

    public function test_sandbox_attempt_is_simulated(): void
    {
        $attempt = (new PaymentAttempt())

            ->forceFill([

                'mode' => 'sandbox',

                'is_simulation' => true,

            ]);

        $this->assertTrue(
            $attempt->isSimulated()
        );
    }

    // ============================================
    // CONFIRMATION MANUELLE
    // ============================================

    public function test_manual_confirmation_is_not_provider_verified(): void
    {
        $order = (new Order())

            ->forceFill([

                'status' => 'paid',

                'confirmation_source' => 'manual',

                'confirmed_at' => now(),

                'provider_verified' => false,

            ]);

        $this->assertFalse(
            $order->hasVerifiedProviderPayment()
        );
    }

    // ============================================
    // CONFIRMATION AUTOMATIQUE DESACTIVEE
    // ============================================

    public function test_automatic_confirmation_remains_disabled(): void
    {
        $status = app(
            SimplyPayeVerificationService::class
        )->configurationStatus();

        $this->assertFalse(
            $status['automatic_confirmation_enabled']
        );

        $this->assertFalse(
            $status['provider_response_contract_validated']
        );
    }

    // ============================================
    // PROTECTION CONTRE LES CONFIRMATIONS AMBIGUES
    // ============================================

    public function test_ambiguous_responses_are_rejected_by_policy(): void
    {
        $status = app(
            SimplyPayeVerificationService::class
        )->configurationStatus();

        $this->assertTrue(
            $status['ambiguous_response_rejected']
        );
    }
}