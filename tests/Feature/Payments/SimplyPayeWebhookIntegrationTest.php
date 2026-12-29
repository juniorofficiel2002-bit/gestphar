<?php

namespace Tests\Feature\Payments;

use App\Http\Controllers\WebhookController;
use App\Http\Middleware\ProtectPaymentWebhook;
use App\Http\Middleware\AuthenticatePaymentWebhook;
use App\Http\Middleware\PreventPaymentWebhookReplay;
use App\Services\PaymentWebhookSecurityService;
use App\Services\PaymentWebhookReplayService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SimplyPayeWebhookIntegrationTest extends TestCase
{
    // ============================================
    // CONFIGURATION
    // ============================================

    private const URI =
        '/api/webhook/simplypaye';

    private const SECRET =
        'TEST_WEBHOOK_SECRET_NOT_REAL';

    // En-tete fictif exclusivement reserve aux tests.
    // Ne represente pas le contrat officiel SimplyPaye.

    private const SIGNATURE_HEADER =
        'X-Gestphar-Test-Signature';

    private const GLOBAL_RATE_KEY =
        'gestphar:payment:webhook:global';

    // ============================================
    // ENVIRONNEMENT ISOLE
    // ============================================

    protected function setUp(): void
    {
        parent::setUp();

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

        config([

            'cache.default' => 'array',

            'payment-security.replay.cache_store' =>
                'array',

            'payment-security.webhook.signature_header' =>
                self::SIGNATURE_HEADER,

            'payment-security.verification.automatic_confirmation_enabled' =>
                false,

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

        Http::preventStrayRequests();

        Mail::fake();

        Cache::store('array')->flush();

        RateLimiter::clear(
            self::GLOBAL_RATE_KEY
        );

        RateLimiter::clear(

            'gestphar:payment:webhook:ip:'

            . hash('sha256', '127.0.0.1')

        );
    }

    // ============================================
    // OUTILS
    // ============================================

    private function signature(
        string $body
    ): string {

        return 'sha256=' . hash_hmac(

            'sha256',

            $body,

            self::SECRET

        );
    }

    private function sendWebhook(
        string $body,
        ?string $signature = null
    ) {

        $server = [

            'CONTENT_TYPE' =>
                'application/json',

            'HTTP_ACCEPT' =>
                'application/json',

            'REMOTE_ADDR' =>
                '127.0.0.1',

        ];

        if ($signature !== null) {

            $server[

                'HTTP_' . strtoupper(

                    str_replace(

                        '-',

                        '_',

                        self::SIGNATURE_HEADER

                    )

                )

            ] = $signature;
        }

        return $this->call(

            'POST',

            self::URI,

            [],

            [],

            [],

            $server,

            $body

        );
    }

    // ============================================
    // TEST 01 : NOUVEAU CONTROLEUR
    // ============================================

    public function test_real_route_uses_secure_controller(): void
    {
        $route = Route::getRoutes()

            ->getByName('webhook.simplypaye');

        $this->assertNotNull($route);

        $this->assertSame(

            WebhookController::class,

            $route->getControllerClass()

        );
    }

    // ============================================
    // TEST 02 : PRESENCE DES TROIS PROTECTIONS
    // ============================================

    public function test_real_route_has_all_security_middlewares(): void
    {
        $route = Route::getRoutes()

            ->getByName('webhook.simplypaye');

        $this->assertNotNull($route);

        $middlewares = $route->gatherMiddleware();

        $this->assertContains(

            ProtectPaymentWebhook::class,

            $middlewares

        );

        $this->assertContains(

            AuthenticatePaymentWebhook::class,

            $middlewares

        );

        $this->assertContains(

            PreventPaymentWebhookReplay::class,

            $middlewares

        );
    }

    // ============================================
    // TEST 03 : ORDRE DES PROTECTIONS
    // ============================================

    public function test_security_middlewares_are_ordered(): void
    {
        $route = Route::getRoutes()

            ->getByName('webhook.simplypaye');

        $middlewares = app('router')

            ->gatherRouteMiddleware($route);

        $protection = array_search(

            ProtectPaymentWebhook::class,

            $middlewares,

            true

        );

        $authentication = array_search(

            AuthenticatePaymentWebhook::class,

            $middlewares,

            true

        );

        $replay = array_search(

            PreventPaymentWebhookReplay::class,

            $middlewares,

            true

        );

        $this->assertNotFalse($protection);

        $this->assertNotFalse($authentication);

        $this->assertNotFalse($replay);

        $this->assertTrue(

            $protection < $authentication

        );

        $this->assertTrue(

            $authentication < $replay

        );
    }

    // ============================================
    // TEST 04 : SIGNATURE ABSENTE
    // ============================================

    public function test_unsigned_webhook_is_rejected(): void
    {
        $this->sendWebhook(

            '{"reference":"TEST-001"}'

        )

            ->assertStatus(401)

            ->assertJson([

                'success' => false,

                'code' =>
                    'WEBHOOK_AUTHENTICATION_FAILED',

            ]);
    }

    // ============================================
    // TEST 05 : SIGNATURE FALSIFIEE
    // ============================================

    public function test_forged_webhook_is_rejected(): void
    {
        $this->sendWebhook(

            '{"reference":"TEST-001"}',

            'sha256=' . str_repeat('0', 64)

        )

            ->assertStatus(401)

            ->assertJson([

                'success' => false,

                'code' =>
                    'WEBHOOK_AUTHENTICATION_FAILED',

            ]);
    }

    // ============================================
    // TEST 06 : CONTENU MODIFIE
    // ============================================

    public function test_modified_webhook_is_rejected(): void
    {
        $original = '{"amount":1000}';

        $modified = '{"amount":1}';

        $this->sendWebhook(

            $modified,

            $this->signature($original)

        )->assertStatus(401);
    }

    // ============================================
    // TEST 07 : JSON INVALIDE
    // ============================================

    public function test_invalid_json_is_rejected(): void
    {
        $body = '{"invalid":';

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )->assertStatus(400);
    }

    // ============================================
    // TEST 08 : REQUETE TROP VOLUMINEUSE
    // ============================================

    public function test_oversized_webhook_is_rejected(): void
    {
        $body = str_repeat('A', 16385);

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )->assertStatus(413);
    }

    // ============================================
    // TEST 09 : METHODE HTTP INTERDITE
    // ============================================

    public function test_get_webhook_is_rejected(): void
    {
        $this->getJson(

            self::URI

        )->assertStatus(405);
    }

    // ============================================
    // TEST 10 : CONFIGURATION ABSENTE
    // ============================================

    public function test_missing_signature_configuration_blocks_webhook(): void
    {
        config([

            'payment-security.webhook.signature_header' =>
                null,

        ]);

        $body = '{"reference":"TEST-001"}';

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )

            ->assertStatus(503)

            ->assertJson([

                'success' => false,

                'code' =>
                    'WEBHOOK_CONFIGURATION_UNAVAILABLE',

            ]);
    }

    // ============================================
    // TEST 11 : CONFIRMATION DESACTIVEE
    // ============================================

    public function test_authenticated_webhook_cannot_confirm_payment(): void
    {
        $body = '{"reference":"TEST-001","status":"paid"}';

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )

            ->assertStatus(503)

            ->assertJson([

                'success' => false,

                'code' =>
                    'PAYMENT_VERIFICATION_DISABLED',

            ]);

        Http::assertNothingSent();

        Mail::assertNothingSent();
    }

    // ============================================
    // TEST 12 : SANDBOX INTERDIT COMMERCIALEMENT
    // ============================================

    public function test_sandbox_cannot_confirm_commercial_payment(): void
    {
        config([

            'payment-security.verification.automatic_confirmation_enabled' =>
                true,

        ]);

        $body = '{"reference":"TEST-002","status":"paid"}';

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )

            ->assertStatus(503)

            ->assertJson([

                'success' => false,

                'code' =>
                    'COMMERCIAL_CONFIRMATION_UNAVAILABLE',

            ]);

        Http::assertNothingSent();

        Mail::assertNothingSent();
    }

    // ============================================
    // TEST 13 : VERROU ANTI-REPETITION
    // ============================================

    public function test_concurrent_identical_webhook_is_blocked(): void
    {
        $body = '{"reference":"TEST-003"}';

        $fingerprint = app(

            PaymentWebhookSecurityService::class

        )->fingerprint($body);

        $this->assertNotNull($fingerprint);

        $lock = app(

            PaymentWebhookReplayService::class

        )->acquire($fingerprint);

        $this->assertNotNull($lock);

        try {

            $this->sendWebhook(

                $body,

                $this->signature($body)

            )

                ->assertStatus(503)

                ->assertHeader('Retry-After')

                ->assertJson([

                    'success' => false,

                    'code' =>
                        'WEBHOOK_PROCESSING_BUSY',

                ]);

        } finally {

            $lock->release();

        }
    }

    // ============================================
    // TEST 14 : TRAITEMENT DEJA TERMINE
    // ============================================

    public function test_completed_webhook_is_not_processed_again(): void
    {
        $body = '{"reference":"TEST-004"}';

        $fingerprint = app(

            PaymentWebhookSecurityService::class

        )->fingerprint($body);

        $this->assertNotNull($fingerprint);

        app(

            PaymentWebhookReplayService::class

        )->markCompleted($fingerprint);

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )

            ->assertOk()

            ->assertJson([

                'success' => true,

                'code' =>
                    'WEBHOOK_ALREADY_PROCESSED',

            ]);

        Http::assertNothingSent();

        Mail::assertNothingSent();
    }

    // ============================================
    // TEST 15 : ECHEC NON MARQUE COMME TERMINE
    // ============================================

    public function test_failed_webhook_is_not_marked_completed(): void
    {
        $body = '{"reference":"TEST-005"}';

        $fingerprint = app(

            PaymentWebhookSecurityService::class

        )->fingerprint($body);

        $this->assertNotNull($fingerprint);

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )->assertStatus(503);

        $this->assertFalse(

            app(

                PaymentWebhookReplayService::class

            )->isCompleted($fingerprint)

        );
    }

    // ============================================
    // TEST 16 : LIMITATION GLOBALE
    // ============================================

    public function test_global_limit_protects_real_webhook(): void
    {
        for ($i = 0; $i < 300; $i++) {

            RateLimiter::hit(

                self::GLOBAL_RATE_KEY,

                60

            );
        }

        $body = '{"reference":"TEST-006"}';

        $this->sendWebhook(

            $body,

            $this->signature($body)

        )

            ->assertStatus(429)

            ->assertHeader('Retry-After');
    }

    // ============================================
    // TEST 17 : CONFIDENTIALITE DES REPONSES
    // ============================================

    public function test_webhook_response_has_security_headers(): void
    {
        $body = '{"reference":"TEST-007"}';

        $response = $this->sendWebhook(

            $body,

            $this->signature($body)

        );

        $response

            ->assertStatus(503)

            ->assertHeader(

                'X-Content-Type-Options',

                'nosniff'

            )

            ->assertHeader(

                'Referrer-Policy',

                'no-referrer'

            )

            ->assertHeader(

                'X-Robots-Tag',

                'noindex, nofollow, noarchive'

            );

        $this->assertStringContainsString(

            'no-store',

            (string) $response->headers->get(
                'Cache-Control'
            )

        );
    }

    // ============================================
    // TEST 18 : CONSERVATION DES ROUTES DESKTOP
    // ============================================

    public function test_existing_desktop_routes_are_preserved(): void
    {
        $routes = Route::getRoutes();

        foreach ([

            'api.license.verify',

            'api.health',

            'api.desktop.consent.grant',

            'api.desktop.consent.revoke',

            'api.desktop.errors.store',

        ] as $name) {

            $this->assertNotNull(

                $routes->getByName($name),

                'Missing route: ' . $name

            );
        }
    }
}