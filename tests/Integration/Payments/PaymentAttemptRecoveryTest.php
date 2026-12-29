<?php

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\PaymentAttemptService;
use App\Services\PaymentAttemptRecoveryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(\Tests\TestCase::class);

beforeEach(function () {

    expect(app()->environment('testing'))
        ->toBeTrue();

    expect(config('database.default'))
        ->toBe('sqlite');

    expect(
        config('database.connections.sqlite.database')
    )->toBe(':memory:');

    expect(
        blank(config('database.connections.sqlite.url'))
    )->toBeTrue();

    expect(
        DB::connection()->getDatabaseName()
    )->toBe(':memory:');

    expect(DB::transactionLevel())
        ->toBe(0);

    Http::preventStrayRequests();

    Http::fake();

    Mail::fake();

    config([

        'services.simplypaye.mode' =>
            'sandbox',

        'services.simplypaye.mobile_money_enabled' =>
            true,

        'services.simplypaye.base_url' =>
            'https://api-simply-pay.net',

        'services.simplypaye.api_key' =>
            'TEST_API_KEY_NOT_REAL',

        'services.simplypaye.merchant_code' =>
            'TEST_MERCHANT_NOT_REAL',

        'services.simplypaye.webhook_secret' =>
            'TEST_WEBHOOK_SECRET_NOT_REAL',

        'payment-recovery.enabled' =>
            false,

        'payment-recovery.processing_timeout_seconds' =>
            300,

        'order-notifications.dispatch_enabled' =>
            false,

    ]);

    $this->artisan('migrate:fresh', [

        '--force' => true,

    ])->assertExitCode(0);
});

// ============================================
// DONNEES FICTIVES
// ============================================

function makeRecoveryAttempt(
    array $attributes = []
): PaymentAttempt {

    $order = Order::query()->create([

        'reference' =>
            'RECOVERY-' . Str::uuid(),

        'user_id' => null,

        'email' =>
            'recovery@example.test',

        'phone' =>
            '243810000000',

        'amount' =>
            '1000.00',

        'currency' =>
            'CDF',

        'status' =>
            'pending',

        'discount_amount' =>
            '0.00',

    ]);

    $attempt = app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    $attempt->forceFill(

        array_replace([

            'status' =>
                PaymentAttempt::STATUS_PROCESSING,

            'initiated_at' =>
                now()->subMinutes(10),

            'requires_review' =>
                false,

        ], $attributes)

    )->saveOrFail();

    return $attempt->fresh();
}

// ============================================
// TEST 01 : INFRASTRUCTURE
// ============================================

it('detects the recovery infrastructure', function () {

    expect(

        app(
            PaymentAttemptRecoveryService::class
        )->infrastructureAvailable()

    )->toBeTrue();
});

// ============================================
// TEST 02 : DETECTION DES TENTATIVES BLOQUEES
// ============================================

it('detects stalled payment attempts', function () {

    makeRecoveryAttempt();

    $statistics = app(
        PaymentAttemptRecoveryService::class
    )->statistics();

    expect($statistics['stalled_processing'])
        ->toBe(1);
});

// ============================================
// TEST 03 : TRAITEMENT RECENT
// ============================================

it('preserves recent processing attempts', function () {

    $attempt = makeRecoveryAttempt([

        'initiated_at' =>
            now()->subMinute(),

    ]);

    $result = app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting();

    expect($result['modified'])
        ->toBe(0);

    expect($attempt->fresh()->status)
        ->toBe('processing');
});

// ============================================
// TEST 04 : SIMULATION
// ============================================

it('does not modify attempts during simulation', function () {

    $attempt = makeRecoveryAttempt();

    $result = app(
        PaymentAttemptRecoveryService::class
    )->preview();

    expect($result['simulation'])
        ->toBeTrue();

    expect($result['selected'])
        ->toBe(1);

    expect($result['modified'])
        ->toBe(0);

    expect($attempt->fresh()->status)
        ->toBe('processing');
});

// ============================================
// TEST 05 : RECUPERATION
// ============================================

it('moves stalled attempts to financial review', function () {

    $attempt = makeRecoveryAttempt();

    $result = app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting();

    $attempt->refresh();

    expect($result['modified'])
        ->toBe(1);

    expect($attempt->status)
        ->toBe('requires_review');

    expect($attempt->requires_review)
        ->toBeTrue();

    expect($attempt->failure_code)
        ->toBe('PAYMENT_PROCESSING_TIMEOUT');

    Http::assertNothingSent();

    Mail::assertNothingSent();
});

// ============================================
// TEST 06 : IDEMPOTENCE
// ============================================

it('preserves the original idempotency key', function () {

    $attempt = makeRecoveryAttempt();

    $key = $attempt->idempotency_key;

    app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting();

    expect($attempt->fresh()->idempotency_key)
        ->toBe($key);
});

// ============================================
// TEST 07 : NUMERO PRESTATAIRE
// ============================================

it('preserves the provider transaction number', function () {

    $attempt = makeRecoveryAttempt([

        'provider_order_number' =>
            'RECOVERY-TX-001',

    ]);

    app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting();

    $attempt->refresh();

    expect($attempt->provider_order_number)
        ->toBe('RECOVERY-TX-001');

    expect($attempt->next_check_at)
        ->not->toBeNull();
});

// ============================================
// TEST 08 : NUMERO PRESTATAIRE ABSENT
// ============================================

it('requires manual review when provider number is missing', function () {

    $attempt = makeRecoveryAttempt([

        'provider_order_number' => null,

    ]);

    app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting();

    $attempt->refresh();

    expect($attempt->requires_review)
        ->toBeTrue();

    expect($attempt->next_check_at)
        ->toBeNull();
});

// ============================================
// TEST 09 : DOUBLE RECUPERATION
// ============================================

it('does not recover the same attempt twice', function () {

    makeRecoveryAttempt();

    $service = app(
        PaymentAttemptRecoveryService::class
    );

    $first = $service->recoverForTesting();

    $second = $service->recoverForTesting();

    expect($first['modified'])
        ->toBe(1);

    expect($second['modified'])
        ->toBe(0);
});

// ============================================
// TEST 10 : LIMITE DES LOTS
// ============================================

it('enforces the recovery batch limit', function () {

    makeRecoveryAttempt();

    makeRecoveryAttempt();

    makeRecoveryAttempt();

    $result = app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting(2);

    expect($result['modified'])
        ->toBe(2);

    expect(

        PaymentAttempt::query()

            ->where('status', 'processing')

            ->count()

    )->toBe(1);
});

// ============================================
// TEST 11 : TENTATIVE DEJA SOUMISE
// ============================================

it('preserves submitted payment attempts', function () {

    $attempt = makeRecoveryAttempt([

        'status' =>
            PaymentAttempt::STATUS_SUBMITTED,

        'provider_order_number' =>
            'SUBMITTED-TX-001',

        'submitted_at' =>
            now()->subMinutes(10),

    ]);

    $result = app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting();

    expect($result['modified'])
        ->toBe(0);

    expect($attempt->fresh()->status)
        ->toBe('submitted');
});

// ============================================
// TEST 12 : PROTECTION DE LA COMMANDE
// ============================================

it('does not confirm the order or generate a license', function () {

    $attempt = makeRecoveryAttempt();

    $order = $attempt->order;

    app(
        PaymentAttemptRecoveryService::class
    )->recoverForTesting();

    expect($order->fresh()->status)
        ->toBe('pending');

    expect($order->license()->exists())
        ->toBeFalse();

    Http::assertNothingSent();

    Mail::assertNothingSent();
});

// ============================================
// TEST 13 : EXECUTION AUTOMATIQUE INTERDITE
// ============================================

it('blocks automatic recovery outside production', function () {

    config([

        'payment-recovery.enabled' => true,

    ]);

    $service = app(
        PaymentAttemptRecoveryService::class
    );

    expect(
        $service->automaticRecoveryAllowed()
    )->toBeFalse();

    expect(fn () => $service->recover())

        ->toThrow(

            RuntimeException::class,

            'PAYMENT_RECOVERY_DISABLED'

        );
});

// ============================================
// TEST 14 : COMMANDE EN SIMULATION
// ============================================

it('runs the maintenance command in simulation', function () {

    $attempt = makeRecoveryAttempt();

    $this->artisan(
        'gestphar:payments-maintenance'
    )->assertExitCode(0);

    expect($attempt->fresh()->status)
        ->toBe('processing');
});

// ============================================
// TEST 15 : COMMANDE NON AUTORISEE
// ============================================

it('blocks unauthorized maintenance execution', function () {

    $attempt = makeRecoveryAttempt();

    $this->artisan(

        'gestphar:payments-maintenance',

        ['--execute' => true]

    )->assertExitCode(1);

    expect($attempt->fresh()->status)
        ->toBe('processing');
});

// ============================================
// TEST 16 : LIMITE INVALIDE
// ============================================

it('rejects invalid maintenance limits', function () {

    $this->artisan(

        'gestphar:payments-maintenance',

        ['--limit' => 999999]

    )->assertExitCode(1);

    $this->artisan(

        'gestphar:payments-maintenance',

        ['--limit' => -1]

    )->assertExitCode(1);
});