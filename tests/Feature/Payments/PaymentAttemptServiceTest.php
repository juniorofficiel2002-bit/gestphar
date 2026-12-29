<?php

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\PaymentAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {

    // Aucun appel HTTP externe n'est autorisé.

    Http::preventStrayRequests();

    Mail::fake();

    config([

        'app.url' =>
            'https://gestphar.test',

        'services.simplypaye.base_url' =>
            'https://api-simply-pay.net',

        'services.simplypaye.mode' =>
            'sandbox',

        'services.simplypaye.api_key' =>
            'TEST_API_KEY_NOT_REAL',

        'services.simplypaye.merchant_code' =>
            'TEST_MERCHANT_NOT_REAL',

        'services.simplypaye.webhook_secret' =>
            'TEST_WEBHOOK_SECRET_NOT_REAL',

        'services.simplypaye.mobile_money_enabled' =>
            true,

        'services.simplypaye.card_enabled' =>
            false,

    ]);

    app('url')->forceRootUrl(
        'https://gestphar.test'
    );

    app('url')->forceScheme('https');
});

// ============================================
// CREATION DE COMMANDES FICTIVES
// ============================================

function createPaymentTestOrder(
    array $attributes = []
): Order {

    return Order::query()->create(

        array_replace([

            'reference' =>
                'TEST-' . Str::uuid(),

            'user_id' => null,

            'email' =>
                'payment@example.test',

            'phone' =>
                '243000000000',

            'amount' => '1000.00',

            'currency' => 'CDF',

            'status' => 'pending',

            'simplypaye_order_number' =>
                null,

            'discount_amount' =>
                '0.00',

        ], $attributes)

    );
}

// ============================================
// CREATION D'UNE TENTATIVE CDF
// ============================================

it('creates an initial CDF payment attempt', function () {

    $order = createPaymentTestOrder();

    $attempt = app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    expect($attempt)
        ->toBeInstanceOf(PaymentAttempt::class);

    expect($attempt->order_id)
        ->toBe($order->id);

    expect($attempt->currency)
        ->toBe('CDF');

    expect($attempt->amount)
        ->toBe('1000.00');

    expect($attempt->status)
        ->toBe('created');

    expect($attempt->attempt_number)
        ->toBe(1);

    expect($attempt->provider)
        ->toBe('simplypaye');

    expect($attempt->payment_method)
        ->toBe('mobile_money');

    expect($attempt->mode)
        ->toBe('sandbox');

    expect($attempt->is_simulation)
        ->toBeTrue();

    expect(PaymentAttempt::count())
        ->toBe(1);

    Http::assertNothingSent();

});

// ============================================
// CREATION D'UNE TENTATIVE USD
// ============================================

it('creates an initial USD payment attempt', function () {

    $order = createPaymentTestOrder([

        'amount' => '1.00',

        'currency' => 'USD',

    ]);

    $attempt = app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    expect($attempt->currency)
        ->toBe('USD');

    expect($attempt->amount)
        ->toBe('1.00');

    expect($attempt->attempt_number)
        ->toBe(1);

    Http::assertNothingSent();

});

// ============================================
// PROTECTION CONTRE LES DOUBLES SOUMISSIONS
// ============================================

it('reuses an existing active payment attempt', function () {

    $order = createPaymentTestOrder();

    $service = app(
        PaymentAttemptService::class
    );

    $first = $service->createInitialAttempt(
        $order
    );

    $second = $service->createInitialAttempt(
        $order
    );

    expect($first->id)
        ->toBe($second->id);

    expect($first->idempotency_key)
        ->toBe($second->idempotency_key);

    expect(PaymentAttempt::count())
        ->toBe(1);

    Http::assertNothingSent();

});

// ============================================
// PLUSIEURS COMMANDES AVEC LE MEME TELEPHONE
// ============================================

it('allows multiple orders using the same phone', function () {

    $firstOrder = createPaymentTestOrder();

    $secondOrder = createPaymentTestOrder([

        'amount' => '1.00',

        'currency' => 'USD',

    ]);

    $service = app(
        PaymentAttemptService::class
    );

    $first = $service->createInitialAttempt(
        $firstOrder
    );

    $second = $service->createInitialAttempt(
        $secondOrder
    );

    expect($first->phone)
        ->toBe($second->phone);

    expect($first->id)
        ->not->toBe($second->id);

    expect($first->reference)
        ->not->toBe($second->reference);

    expect($first->idempotency_key)
        ->not->toBe($second->idempotency_key);

    expect(PaymentAttempt::count())
        ->toBe(2);

    Http::assertNothingSent();

});

// ============================================
// COMMANDE BLOQUEE
// ============================================

it('rejects blocked orders', function () {

    $order = createPaymentTestOrder([

        'status' => 'blocked',

    ]);

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            RuntimeException::class,
            'PAYMENT_ORDER_BLOCKED'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// COMMANDE NON ADMISSIBLE
// ============================================

it('rejects failed orders for initial submission', function () {

    $order = createPaymentTestOrder([

        'status' => 'failed',

    ]);

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            RuntimeException::class,
            'PAYMENT_ORDER_NOT_PENDING'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// DEVISE NON AUTORISEE
// ============================================

it('rejects unsupported currencies', function () {

    $order = createPaymentTestOrder([

        'currency' => 'EUR',

    ]);

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            InvalidArgumentException::class,
            'PAYMENT_INVALID_CURRENCY'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// MONTANT INVALIDE
// ============================================

it('rejects zero payment amounts', function () {

    $order = createPaymentTestOrder([

        'amount' => '0.00',

    ]);

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            InvalidArgumentException::class,
            'PAYMENT_INVALID_AMOUNT'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// NUMERO INVALIDE
// ============================================

it('rejects invalid mobile money numbers', function () {

    $order = createPaymentTestOrder([

        'phone' => '123',

    ]);

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            InvalidArgumentException::class,
            'PAYMENT_INVALID_PHONE'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// ANCIENNE TRANSACTION SIMPLYPAYE
// ============================================

it('protects legacy provider transactions', function () {

    $order = createPaymentTestOrder([

        'simplypaye_order_number' =>
            'LEGACY-TEST-001',

    ]);

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            RuntimeException::class,
            'PAYMENT_LEGACY_TRANSACTION_REQUIRES_REVIEW'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// TRANSACTION NECESSITANT UNE VERIFICATION
// ============================================

it('rejects orders requiring financial review', function () {

    $order = createPaymentTestOrder([

        'status' => 'requires_review',

    ]);

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            RuntimeException::class,
            'PAYMENT_ORDER_REQUIRES_REVIEW'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// PAIEMENT MOBILE MONEY DESACTIVE
// ============================================

it('rejects payment creation when mobile money is disabled', function () {

    config([

        'services.simplypaye.mobile_money_enabled' =>
            false,

    ]);

    $order = createPaymentTestOrder();

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            RuntimeException::class,
            'PAYMENT_MOBILE_MONEY_DISABLED'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

});

// ============================================
// INTERDICTION DU MODE PRODUCTION EN TEST
// ============================================

it('rejects production payment mode outside production', function () {

    config([

        'services.simplypaye.mode' =>
            'production',

    ]);

    $order = createPaymentTestOrder();

    expect(fn () => app(
        PaymentAttemptService::class
    )->createInitialAttempt($order))

        ->toThrow(
            RuntimeException::class,
            'PAYMENT_PRODUCTION_MODE_FORBIDDEN'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

    Http::assertNothingSent();

});

// ============================================
// CONFIDENTIALITE DES DONNEES
// ============================================

it('hides confidential payment attempt attributes', function () {

    $order = createPaymentTestOrder();

    $attempt = app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    $data = $attempt->toArray();

    expect($data)
        ->not->toHaveKey('phone');

    expect($data)
        ->not->toHaveKey('idempotency_key');

    expect($data)
        ->not->toHaveKey('provider_order_number');

    expect($data)
        ->not->toHaveKey('failure_reason');

    expect($data)
        ->not->toHaveKey('provider_status');

});

// ============================================
// PROTECTION CONTRE L'ASSIGNATION DE MASSE
// ============================================

it('guards all payment attempt attributes', function () {

    $attempt = new PaymentAttempt();

    expect($attempt->getGuarded())
        ->toBe(['*']);

    expect($attempt->isFillable('amount'))
        ->toBeFalse();

    expect($attempt->isFillable('status'))
        ->toBeFalse();

    expect($attempt->isFillable('currency'))
        ->toBeFalse();

});

// ============================================
// RELATIONS AVEC LA COMMANDE
// ============================================

it('connects payment attempts to their order', function () {

    $order = createPaymentTestOrder();

    $attempt = app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    expect($attempt->order->id)
        ->toBe($order->id);

    expect($order->paymentAttempts()->count())
        ->toBe(1);

    expect($order->hasActivePaymentAttempt())
        ->toBeTrue();

    expect($order->hasConfirmedPayment())
        ->toBeFalse();

    expect($order->latestPaymentAttempt->id)
        ->toBe($attempt->id);

});

// ============================================
// AUCUNE LICENCE AVANT CONFIRMATION
// ============================================

it('does not generate a license before payment confirmation', function () {

    $order = createPaymentTestOrder();

    app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    expect($order->fresh()->isPaid())
        ->toBeFalse();

    expect($order->license()->exists())
        ->toBeFalse();

    Http::assertNothingSent();

    Mail::assertNothingSent();

});

// ============================================
// CONSERVATION DES TENTATIVES SUPPRIMEES
// ============================================

it('preserves deleted attempts in internal payment history', function () {

    $order = createPaymentTestOrder();

    $attempt = app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    $attempt->delete();

    expect($order->paymentAttempts()->count())
        ->toBe(0);

    expect($order->allPaymentAttempts()->count())
        ->toBe(1);

    expect($order->hasActivePaymentAttempt())
        ->toBeTrue();

    expect($attempt->trashed())
        ->toBeTrue();

});