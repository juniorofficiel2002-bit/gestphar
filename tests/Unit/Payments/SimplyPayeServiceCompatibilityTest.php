<?php

namespace Tests\Unit\Payments;

use App\Models\Order;
use App\Services\SimplyPayeService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

class SimplyPayeServiceCompatibilityTest extends TestCase
{
    // ============================================
    // CONFIGURATION DES TESTS
    // ============================================

    private const API_URL =
        'https://api-simply-pay.net';

    private const SANDBOX_ENDPOINT =
        'https://api-simply-pay.net/api/simply-sandbox';

    private const TEST_KEY =
        'TEST_API_KEY_NOT_REAL';

    private const TEST_MERCHANT =
        'TEST_MERCHANT';

    private const TEST_SECRET =
        'TEST_WEBHOOK_SECRET_NOT_REAL';

    private const IDEMPOTENCY_KEY =
        'gestphar-test-persistent-key-001';

    protected function setUp(): void
    {
        parent::setUp();

        // ========================================
        // ISOLATION OBLIGATOIRE
        // ========================================

        $this->assertTrue(
            app()->environment('testing')
        );

        $this->assertSame(
            'sqlite',
            config('database.default')
        );

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $this->assertTrue(
            blank(config('database.connections.sqlite.url'))
        );

        // ========================================
        // CONFIGURATION FICTIVE
        // ========================================

        config([

            'app.url' =>
                'https://gestphar.example',

            'services.simplypaye.base_url' =>
                self::API_URL,

            'services.simplypaye.mode' =>
                'sandbox',

            'services.simplypaye.api_key' =>
                self::TEST_KEY,

            'services.simplypaye.merchant_code' =>
                self::TEST_MERCHANT,

            'services.simplypaye.webhook_secret' =>
                self::TEST_SECRET,

            'services.simplypaye.mobile_money_enabled' =>
                true,

            'services.simplypaye.card_enabled' =>
                false,

            'order-notifications.dispatch_enabled' =>
                false,

        ]);

        URL::forceRootUrl(
            'https://gestphar.example'
        );

        URL::forceScheme('https');

        Http::preventStrayRequests();

        Mail::fake();
    }

    // ============================================
    // CREATION D'UNE COMMANDE FICTIVE
    // ============================================

    private function makeOrder(
        array $attributes = []
    ): Order {

        return (new Order)->forceFill(

            array_merge(

                [

                    'reference' =>
                        'GESTPHAR-TEST-001',

                    'status' =>
                        'pending',

                    'amount' =>
                        1000,

                    'currency' =>
                        'CDF',

                    'phone' =>
                        '243810000000',

                    'simplypaye_order_number' =>
                        null,

                ],

                $attributes

            )

        );
    }

    private function service(): SimplyPayeService
    {
        return app(SimplyPayeService::class);
    }

    // ============================================
    // REPONSE FICTIVE SIMPLYPAYE
    // ============================================

    private function fakeAcceptedPayment(): void
    {
        Http::fake([

            self::SANDBOX_ENDPOINT => Http::response([

                'status' => 1,

                'orderNumber' => 'TEST-TX-001',

            ], 200),

        ]);
    }

    // ============================================
    // TEST 01 : COMPATIBILITE DE L'INTERFACE
    // ============================================

    public function test_existing_payment_interface_is_preserved(): void
    {
        $method = new ReflectionMethod(

            SimplyPayeService::class,

            'initiateMobileMoney'

        );

        $parameters = $method->getParameters();

        $this->assertCount(
            2,
            $parameters
        );

        $this->assertSame(

            Order::class,

            $parameters[0]->getType()->getName()

        );

        $this->assertFalse(
            $parameters[0]->isOptional()
        );

        $this->assertTrue(
            $parameters[1]->isOptional()
        );

        $this->assertTrue(
            $parameters[1]->allowsNull()
        );

        $this->assertNull(
            $parameters[1]->getDefaultValue()
        );

        $this->assertSame(

            1,

            $method->getNumberOfRequiredParameters()

        );
    }

    // ============================================
    // TEST 02 : CONSERVATION DES METHODES
    // ============================================

    public function test_existing_provider_methods_are_preserved(): void
    {
        $methods = [

            'initiateMobileMoney',

            'checkStatus',

            'mobileMoneyPayload',

            'mobileMoneyEndpoint',

            'statusEndpoint',

            'verifyWebhookSignature',

            'idempotencyKey',

        ];

        foreach ($methods as $method) {

            $this->assertTrue(

                method_exists(
                    SimplyPayeService::class,
                    $method
                ),

                'Missing method: ' . $method

            );
        }
    }

    // ============================================
    // TEST 03 : ENDPOINT SANDBOX
    // ============================================

    public function test_sandbox_endpoint_is_preserved(): void
    {
        $this->assertSame(

            '/api/simply-sandbox',

            $this->service()->mobileMoneyEndpoint()

        );
    }

    // ============================================
    // TEST 04 : ENDPOINT PRODUCTION
    // ============================================

    public function test_production_endpoint_is_preserved(): void
    {
        config([

            'services.simplypaye.mode' =>
                'production',

        ]);

        $this->assertSame(

            '/api/simply-production',

            $this->service()->mobileMoneyEndpoint()

        );
    }

    // ============================================
    // TEST 05 : ENDPOINT DE CONSULTATION
    // ============================================

    public function test_status_endpoint_is_preserved(): void
    {
        $this->assertSame(

            '/api/checkstatus-ordernumber/TEST-TX-001',

            $this->service()->statusEndpoint(
                'TEST-TX-001'
            )

        );
    }

    // ============================================
    // TEST 06 : STRUCTURE ORIGINALE DU PAIEMENT
    // ============================================

    public function test_original_mobile_money_payload_is_preserved(): void
    {
        $payload = $this->service()
            ->mobileMoneyPayload(
                $this->makeOrder()
            );

        $this->assertSame([

            'merchantCode' =>
                self::TEST_MERCHANT,

            'phone' =>
                '243810000000',

            'amount' =>
                '1000',

            'currency' =>
                'CDF',

            'reference' =>
                'GESTPHAR-TEST-001',

            'callback_url' =>
                'https://gestphar.example/api/webhook/simplypaye',

        ], $payload);
    }

    // ============================================
    // TEST 07 : PAIEMENT USD
    // ============================================

    public function test_usd_payload_is_preserved(): void
    {
        $payload = $this->service()
            ->mobileMoneyPayload(

                $this->makeOrder([

                    'currency' => 'USD',

                    'amount' => 180,

                ])

            );

        $this->assertSame(
            'USD',
            $payload['currency']
        );

        $this->assertSame(
            '180',
            $payload['amount']
        );
    }

    // ============================================
    // TEST 08 : TRANSMISSION DE LA CLE PERSISTANTE
    // ============================================

    public function test_persistent_idempotency_key_is_sent(): void
    {
        $this->fakeAcceptedPayment();

        $result = $this->service()
            ->initiateMobileMoney(

                $this->makeOrder(),

                self::IDEMPOTENCY_KEY

            );

        $this->assertTrue(
            $result['success']
        );

        $this->assertSame(
            'submitted',
            $result['status']
        );

        $this->assertSame(
            'TEST-TX-001',
            $result['order_number']
        );

        Http::assertSent(

            function (Request $request): bool {

                return $request->url()
                    === self::SANDBOX_ENDPOINT

                    && $request->method() === 'POST'

                    && $request->hasHeader(

                        'Idempotency-Key',

                        self::IDEMPOTENCY_KEY

                    )

                    && $request->hasHeader(

                        'X-API-Key',

                        self::TEST_KEY

                    )

                    && $request['merchantCode']
                        === self::TEST_MERCHANT

                    && $request['amount'] === '1000'

                    && $request['currency'] === 'CDF';
            }

        );

        Http::assertSentCount(1);

        Mail::assertNothingSent();
    }

    // ============================================
    // TEST 09 : COMPATIBILITE DE LA CLE HISTORIQUE
    // ============================================

    public function test_legacy_idempotency_key_is_preserved(): void
    {
        $this->fakeAcceptedPayment();

        $order = $this->makeOrder();

        $expectedKey = $this->service()
            ->idempotencyKey($order);

        $result = $this->service()
            ->initiateMobileMoney($order);

        $this->assertTrue(
            $result['success']
        );

        Http::assertSent(

            fn (Request $request): bool =>

                $request->hasHeader(

                    'Idempotency-Key',

                    $expectedKey

                )

        );

        Http::assertSentCount(1);
    }

    // ============================================
    // TEST 10 : STABILITE DE LA CLE HISTORIQUE
    // ============================================

    public function test_legacy_idempotency_key_is_deterministic(): void
    {
        $order = $this->makeOrder();

        $first = $this->service()
            ->idempotencyKey($order);

        $second = $this->service()
            ->idempotencyKey($order);

        $this->assertSame(
            $first,
            $second
        );

        $this->assertStringStartsWith(
            'gestphar-',
            $first
        );
    }

    // ============================================
    // TEST 11 : VALIDATION DES CLES
    // ============================================

    public function test_idempotency_key_validation(): void
    {
        $service = $this->service();

        $this->assertTrue(

            $service->validIdempotencyKey(
                self::IDEMPOTENCY_KEY
            )

        );

        $this->assertTrue(

            $service->validIdempotencyKey(
                str_repeat('A', 128)
            )

        );

        $this->assertFalse(

            $service->validIdempotencyKey('')

        );

        $this->assertFalse(

            $service->validIdempotencyKey(null)

        );

        $this->assertFalse(

            $service->validIdempotencyKey(
                str_repeat('A', 129)
            )

        );

        $this->assertFalse(

            $service->validIdempotencyKey(
                "INVALID\r\nHEADER"
            )

        );

        $this->assertFalse(

            $service->validIdempotencyKey(
                '../INVALID'
            )

        );
    }

    // ============================================
    // TEST 12 : CLE INVALIDE AVANT APPEL HTTP
    // ============================================

    public function test_invalid_idempotency_key_blocks_http_request(): void
    {
        Http::fake();

        try {

            $this->service()
                ->initiateMobileMoney(

                    $this->makeOrder(),

                    'INVALID KEY'

                );

            $this->fail(
                'Invalid key was accepted.'
            );

        } catch (InvalidArgumentException $exception) {

            $this->assertSame(

                'SIMPLYPAYE_INVALID_IDEMPOTENCY_KEY',

                $exception->getMessage()

            );
        }

        Http::assertNothingSent();
    }

    // ============================================
    // TEST 13 : TRANSACTION DEJA EXISTANTE
    // ============================================

    public function test_existing_transaction_is_not_submitted_again(): void
    {
        Http::fake();

        $order = $this->makeOrder([

            'simplypaye_order_number' =>
                'EXISTING-TX-001',

        ]);

        $result = $this->service()
            ->initiateMobileMoney(

                $order,

                self::IDEMPOTENCY_KEY

            );

        $this->assertFalse(
            $result['success']
        );

        $this->assertSame(

            'verification_required',

            $result['status']

        );

        $this->assertSame(

            'TRANSACTION_ALREADY_EXISTS',

            $result['reason']

        );

        Http::assertNothingSent();
    }

    // ============================================
    // TEST 14 : MOBILE MONEY DESACTIVE
    // ============================================

    public function test_disabled_mobile_money_blocks_submission(): void
    {
        Http::fake();

        config([

            'services.simplypaye.mobile_money_enabled' =>
                false,

        ]);

        try {

            $this->service()
                ->initiateMobileMoney(
                    $this->makeOrder()
                );

            $this->fail(
                'Disabled payment was accepted.'
            );

        } catch (RuntimeException $exception) {

            $this->assertSame(

                'SIMPLYPAYE_MOBILE_MONEY_DISABLED',

                $exception->getMessage()

            );
        }

        Http::assertNothingSent();
    }

    // ============================================
    // TEST 15 : PRODUCTION INTERDITE EN TEST
    // ============================================

    public function test_production_payment_is_blocked_outside_production(): void
    {
        Http::fake();

        config([

            'services.simplypaye.mode' =>
                'production',

        ]);

        try {

            $this->service()
                ->initiateMobileMoney(
                    $this->makeOrder()
                );

            $this->fail(
                'Production payment was accepted.'
            );

        } catch (RuntimeException $exception) {

            $this->assertSame(

                'SIMPLYPAYE_PRODUCTION_ENVIRONMENT_REQUIRED',

                $exception->getMessage()

            );
        }

        Http::assertNothingSent();
    }

    // ============================================
    // TEST 16 : REPONSE HTTP INCERTAINE
    // ============================================

    public function test_http_failure_requires_verification_without_retry(): void
    {
        Http::fake([

            self::SANDBOX_ENDPOINT =>
                Http::response([], 503),

        ]);

        $result = $this->service()
            ->initiateMobileMoney(

                $this->makeOrder(),

                self::IDEMPOTENCY_KEY

            );

        $this->assertFalse(
            $result['success']
        );

        $this->assertSame(

            'verification_required',

            $result['status']

        );

        $this->assertSame(

            'HTTP_RESPONSE_UNCERTAIN',

            $result['reason']

        );

        $this->assertSame(
            503,
            $result['http_status']
        );

        Http::assertSentCount(1);
    }

    // ============================================
    // TEST 17 : NUMERO DE TRANSACTION ABSENT
    // ============================================

    public function test_missing_transaction_number_requires_verification(): void
    {
        Http::fake([

            self::SANDBOX_ENDPOINT =>
                Http::response([

                    'status' => 1,

                ], 200),

        ]);

        $result = $this->service()
            ->initiateMobileMoney(

                $this->makeOrder(),

                self::IDEMPOTENCY_KEY

            );

        $this->assertFalse(
            $result['success']
        );

        $this->assertSame(

            'verification_required',

            $result['status']

        );

        $this->assertSame(

            'ORDER_NUMBER_MISSING',

            $result['reason']

        );

        Http::assertSentCount(1);
    }

    // ============================================
    // TEST 18 : CONSULTATION INDEPENDANTE
    // ============================================

    public function test_status_lookup_preserves_original_response(): void
    {
        $endpoint = self::API_URL
            . '/api/checkstatus-ordernumber/TEST-TX-001';

        $providerResponse = [

            'orderNumber' => 'TEST-TX-001',

            'status' => 2,

        ];

        Http::fake([

            $endpoint =>
                Http::response(
                    $providerResponse,
                    200
                ),

        ]);

        $result = $this->service()
            ->checkStatus('TEST-TX-001');

        $this->assertTrue(
            $result['success']
        );

        $this->assertSame(

            'received',

            $result['status']

        );

        $this->assertSame(

            $providerResponse,

            $result['data']

        );

        Http::assertSent(

            fn (Request $request): bool =>

                $request->url() === $endpoint

                && $request->method() === 'GET'

                && $request->hasHeader(

                    'X-API-Key',

                    self::TEST_KEY

                )

        );

        Http::assertSentCount(1);
    }

    // ============================================
    // TEST 19 : SIGNATURE WEBHOOK ORIGINALE
    // ============================================

    public function test_original_webhook_signature_is_preserved(): void
    {
        $body = '{"event":"payment.test"}';

        $signature = 'sha256=' . hash_hmac(

            'sha256',

            $body,

            self::TEST_SECRET

        );

        $this->assertTrue(

            $this->service()
                ->verifyWebhookSignature(

                    $body,

                    $signature

                )

        );

        $this->assertFalse(

            $this->service()
                ->verifyWebhookSignature(

                    '{"event":"payment.success"}',

                    $signature

                )

        );

        $this->assertFalse(

            $this->service()
                ->verifyWebhookSignature(

                    $body,

                    null

                )

        );

        Http::assertNothingSent();
    }

    // ============================================
    // TEST 20 : INTERRUPTION RESEAU
    // ============================================

    public function test_connection_failure_requires_verification(): void
    {
        Http::fake([

            self::SANDBOX_ENDPOINT =>
                Http::failedConnection(),

        ]);

        $result = $this->service()
            ->initiateMobileMoney(

                $this->makeOrder(),

                self::IDEMPOTENCY_KEY

            );

        $this->assertFalse(
            $result['success']
        );

        $this->assertSame(

            'verification_required',

            $result['status']

        );

        $this->assertSame(

            'CONNECTION_OR_PROCESSING_ERROR',

            $result['reason']

        );

        $this->assertNull(
            $result['order_number']
        );

        Mail::assertNothingSent();
    }
}