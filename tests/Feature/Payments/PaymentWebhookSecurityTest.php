<?php

namespace Tests\Feature\Payments;

use App\Http\Middleware\ProtectPaymentWebhook;
use App\Services\PaymentWebhookSecurityService;
use App\Services\PaymentWebhookReplayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class PaymentWebhookSecurityTest extends TestCase
{
    // ============================================
    // CONFIGURATION DES TESTS
    // ============================================

    private const SECRET =
        'TEST_WEBHOOK_SECRET_NOT_REAL';

    private const URI =
        '/_testing/payment-webhook';

    private const GLOBAL_RATE_KEY =
        'gestphar:payment:webhook:global';

    private const IP_RATE_PREFIX =
        'gestphar:payment:webhook:ip:';

    // ============================================
    // CONFIGURATION ISOLEE
    // ============================================

    protected function setUp(): void
    {
        parent::setUp();

        config([

            'cache.default' =>
                'array',

            'payment-security.replay.cache_store' =>
                'array',

            'payment-security.webhook.maximum_body_bytes' =>
                16384,

            'payment-security.rate_limits.webhook_per_ip_per_minute' =>
                60,

            'payment-security.rate_limits.webhook_global_per_minute' =>
                300,

            'services.simplypaye.mode' =>
                'sandbox',

            'services.simplypaye.api_key' =>
                'TEST_API_KEY_NOT_REAL',

            'services.simplypaye.merchant_code' =>
                'TEST_MERCHANT',

            'services.simplypaye.webhook_secret' =>
                self::SECRET,

            'order-notifications.dispatch_enabled' =>
                false,

        ]);

        // Interdire les requetes HTTP externes.

        Http::preventStrayRequests();

        // Intercepter les envois d'e-mails.

        Mail::fake();

        // Nettoyer uniquement le cache de test.

        Cache::store('array')->flush();

        RateLimiter::clear(
            self::GLOBAL_RATE_KEY
        );

        RateLimiter::clear(

            self::IP_RATE_PREFIX

            . hash('sha256', '127.0.0.1')

        );

        // Route exclusivement reservee aux tests.
        // Aucun paiement ni traitement commercial.

        Route::post(

            self::URI,

            function () {

                return response()->json([

                    'success' => true,

                ]);
            }

        )->middleware(

            ProtectPaymentWebhook::class

        );
    }

    // ============================================
    // OUTILS DE TEST
    // ============================================

    private function security(): PaymentWebhookSecurityService
    {
        return app(
            PaymentWebhookSecurityService::class
        );
    }

    private function replay(): PaymentWebhookReplayService
    {
        return app(
            PaymentWebhookReplayService::class
        );
    }

    private function signature(
        string $body
    ): string {

        return 'sha256=' . hash_hmac(

            'sha256',

            $body,

            self::SECRET

        );
    }

    private function makeRequest(

        string $body,

        string $method = 'POST',

        string $contentType = 'application/json'

    ): Request {

        return Request::create(

            'https://gestphar.test/api/webhook/simplypaye',

            $method,

            [],

            [],

            [],

            [

                'CONTENT_TYPE' =>
                    $contentType,

                'REMOTE_ADDR' =>
                    '127.0.0.1',

            ],

            $body

        );
    }

    // ============================================
    // TEST 01 : SIGNATURE VALIDE
    // ============================================

    public function test_valid_signature_is_accepted(): void
    {
        $body = '{"reference":"TEST-001"}';

        $result = $this->security()->validate(

            $this->makeRequest($body),

            $this->signature($body)

        );

        $this->assertTrue(
            $result['valid']
        );

        $this->assertSame(

            200,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 02 : SIGNATURE ABSENTE
    // ============================================

    public function test_missing_signature_is_rejected(): void
    {
        $result = $this->security()->validate(

            $this->makeRequest(
                '{"test":true}'
            ),

            null

        );

        $this->assertFalse(
            $result['valid']
        );

        $this->assertSame(

            401,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 03 : SIGNATURE FALSIFIEE
    // ============================================

    public function test_forged_signature_is_rejected(): void
    {
        $result = $this->security()->validate(

            $this->makeRequest(
                '{"test":true}'
            ),

            'sha256=' . str_repeat('0', 64)

        );

        $this->assertFalse(
            $result['valid']
        );

        $this->assertSame(

            401,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 04 : CONTENU MODIFIE
    // ============================================

    public function test_modified_body_is_rejected(): void
    {
        $original = '{"amount":1000}';

        $modified = '{"amount":1}';

        $result = $this->security()->validate(

            $this->makeRequest($modified),

            $this->signature($original)

        );

        $this->assertFalse(
            $result['valid']
        );

        $this->assertSame(

            401,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 05 : METHODE HTTP INTERDITE
    // ============================================

    public function test_get_request_is_rejected(): void
    {
        $body = '{"test":true}';

        $result = $this->security()->validate(

            $this->makeRequest(

                $body,

                'GET'

            ),

            $this->signature($body)

        );

        $this->assertSame(

            405,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 06 : TYPE DE CONTENU INVALIDE
    // ============================================

    public function test_invalid_content_type_is_rejected(): void
    {
        $body = '{"test":true}';

        $result = $this->security()->validate(

            $this->makeRequest(

                $body,

                'POST',

                'text/plain'

            ),

            $this->signature($body)

        );

        $this->assertSame(

            415,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 07 : JSON INVALIDE
    // ============================================

    public function test_invalid_json_is_rejected(): void
    {
        $body = '{"invalid":';

        $result = $this->security()->validate(

            $this->makeRequest($body),

            $this->signature($body)

        );

        $this->assertSame(

            400,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 08 : TABLEAU JSON INTERDIT
    // ============================================

    public function test_json_array_is_rejected(): void
    {
        $body = '[1,2,3]';

        $result = $this->security()->validate(

            $this->makeRequest($body),

            $this->signature($body)

        );

        $this->assertSame(

            400,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 09 : CONTENU VIDE
    // ============================================

    public function test_empty_body_is_rejected(): void
    {
        $result = $this->security()->validate(

            $this->makeRequest(''),

            $this->signature('')

        );

        $this->assertSame(

            413,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 10 : CONTENU TROP VOLUMINEUX
    // ============================================

    public function test_oversized_body_is_rejected(): void
    {
        $body = str_repeat(

            'A',

            16385

        );

        $result = $this->security()->validate(

            $this->makeRequest($body),

            $this->signature($body)

        );

        $this->assertSame(

            413,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 11 : PROFONDEUR JSON EXCESSIVE
    // ============================================

    public function test_excessive_json_depth_is_rejected(): void
    {
        $body =

            str_repeat('{"nested":', 20)

            . 'true'

            . str_repeat('}', 20);

        $result = $this->security()->validate(

            $this->makeRequest($body),

            $this->signature($body)

        );

        $this->assertSame(

            400,

            $result['http_status']

        );
    }

    // ============================================
    // TEST 12 : REQUETE DEJA TRAITEE
    // ============================================

    public function test_completed_request_is_not_processed_twice(): void
    {
        $fingerprint = hash(

            'sha256',

            'TEST-REPLAY-001'

        );

        $executions = 0;

        $callback = function () use (
            &$executions
        ): array {

            $executions++;

            return [

                'completed' => true,

            ];
        };

        $first = $this->replay()->process(

            $fingerprint,

            $callback

        );

        $second = $this->replay()->process(

            $fingerprint,

            $callback

        );

        $this->assertTrue(
            $first['processed']
        );

        $this->assertTrue(
            $second['duplicate']
        );

        $this->assertSame(

            1,

            $executions

        );
    }

    // ============================================
    // TEST 13 : TRAITEMENT DEJA VERROUILLE
    // ============================================

    public function test_locked_request_is_reported_as_busy(): void
    {
        $fingerprint = hash(

            'sha256',

            'TEST-LOCK-001'

        );

        $lock = $this->replay()->acquire(
            $fingerprint
        );

        $this->assertNotNull($lock);

        try {

            $result = $this->replay()->process(

                $fingerprint,

                function (): array {

                    $this->fail(
                        'Locked request was executed.'
                    );

                    return [

                        'completed' => false,

                    ];
                }

            );

            $this->assertTrue(
                $result['busy']
            );

            $this->assertFalse(
                $result['processed']
            );

        } finally {

            $lock->release();

        }
    }

    // ============================================
    // TEST 14 : TRAITEMENT INCOMPLET
    // ============================================

    public function test_incomplete_request_can_be_retried(): void
    {
        $fingerprint = hash(

            'sha256',

            'TEST-INCOMPLETE-001'

        );

        $first = $this->replay()->process(

            $fingerprint,

            fn () => [

                'completed' => false,

            ]

        );

        $this->assertTrue(
            $first['processed']
        );

        $this->assertFalse(

            $this->replay()->isCompleted(
                $fingerprint
            )

        );

        $second = $this->replay()->process(

            $fingerprint,

            fn () => [

                'completed' => true,

            ]

        );

        $this->assertTrue(
            $second['processed']
        );

        $this->assertTrue(

            $this->replay()->isCompleted(
                $fingerprint
            )

        );
    }

    // ============================================
    // TEST 15 : LIBERATION APRES EXCEPTION
    // ============================================

    public function test_exception_releases_processing_lock(): void
    {
        $fingerprint = hash(

            'sha256',

            'TEST-EXCEPTION-001'

        );

        try {

            $this->replay()->process(

                $fingerprint,

                function (): array {

                    throw new RuntimeException(
                        'TEST_FAILURE'
                    );
                }

            );

            $this->fail(
                'Expected exception was not thrown.'
            );

        } catch (RuntimeException $exception) {

            $this->assertSame(

                'TEST_FAILURE',

                $exception->getMessage()

            );
        }

        $this->assertFalse(

            $this->replay()->isCompleted(
                $fingerprint
            )

        );

        $lock = $this->replay()->acquire(
            $fingerprint
        );

        $this->assertNotNull($lock);

        $lock?->release();
    }

    // ============================================
    // TEST 16 : EMPREINTE INVALIDE
    // ============================================

    public function test_invalid_fingerprint_is_rejected(): void
    {
        $this->expectException(
            RuntimeException::class
        );

        $this->replay()->acquire(
            '../INVALID'
        );
    }

    // ============================================
    // TEST 17 : LIMITATION PAR ADRESSE IP
    // ============================================

    public function test_ip_rate_limit_is_enforced(): void
    {
        $perIpLimit = 60;

        config([

            'payment-security.rate_limits.webhook_per_ip_per_minute' =>
                $perIpLimit,

        ]);

        for ($i = 0; $i < $perIpLimit; $i++) {

            $this->postJson(

                self::URI,

                ['test' => true]

            )->assertOk();
        }

        // La 61e requete doit etre refusee.

        $this->postJson(

            self::URI,

            ['test' => true]

        )

            ->assertStatus(429)

            ->assertHeader('Retry-After');
    }

    // ============================================
    // TEST 18 : LIMITATION GLOBALE CORRIGEE
    // ============================================

    public function test_global_rate_limit_is_enforced(): void
    {
        $globalKey = self::GLOBAL_RATE_KEY;

        $globalLimit = 300;

        config([

            'payment-security.rate_limits.webhook_global_per_minute' =>
                $globalLimit,

        ]);

        RateLimiter::clear(
            $globalKey
        );

        // IMPORTANT :
        // RateLimiter::hit() ajoute une seule
        // tentative a chaque appel.
        //
        // Nous devons donc remplir effectivement
        // le compteur avec 300 tentatives.

        for ($i = 0; $i < $globalLimit; $i++) {

            RateLimiter::hit(

                $globalKey,

                60

            );
        }

        // Verifier le compteur avant la requete.

        $this->assertSame(

            $globalLimit,

            RateLimiter::attempts(
                $globalKey
            )

        );

        // Confirmer que la limite est atteinte.

        $this->assertTrue(

            RateLimiter::tooManyAttempts(

                $globalKey,

                $globalLimit

            )

        );

        // La requete suivante doit etre bloquee.

        $this->postJson(

            self::URI,

            ['test' => true]

        )

            ->assertStatus(429)

            ->assertHeader('Retry-After')

            ->assertJson([

                'success' => false,

                'code' => 'TOO_MANY_REQUESTS',

            ]);
    }

    // ============================================
    // TEST 19 : EN-TETES DE SECURITE
    // ============================================

    public function test_security_headers_are_present(): void
    {
        $this->postJson(

            self::URI,

            ['test' => true]

        )

            ->assertOk()

            ->assertHeader(

                'X-Content-Type-Options',

                'nosniff'

            )

            ->assertHeader(

                'X-Robots-Tag',

                'noindex, nofollow, noarchive'

            );
    }

    // ============================================
    // TEST 20 : AUCUNE OPERATION EXTERNE
    // ============================================

    public function test_no_external_payment_or_email_is_sent(): void
    {
        $body = '{"reference":"TEST-001"}';

        $this->security()->validate(

            $this->makeRequest($body),

            $this->signature($body)

        );

        Http::assertNothingSent();

        Mail::assertNothingSent();
    }
}