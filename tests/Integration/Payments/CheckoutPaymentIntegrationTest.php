<?php

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\PaymentAttemptService;
use App\Services\PaymentSubmissionService;
use Illuminate\Http\Client\Request;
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

        'order-notifications.dispatch_enabled' =>
            false,

    ]);

    app('url')->forceRootUrl(
        'https://gestphar.test'
    );

    app('url')->forceScheme('https');

    expect(DB::transactionLevel())->toBe(0);

    $this->artisan('migrate:fresh', [
        '--force' => true,
    ])->assertExitCode(0);
});

function makeSubmissionOrder(
    array $attributes = []
): Order {

    return Order::query()->create(

        array_replace([

            'reference' =>
                'TEST-' . Str::uuid(),

            'user_id' => null,

            'email' =>
                'submission@example.test',

            'phone' =>
                '243810000000',

            'amount' =>
                '1000.00',

            'currency' =>
                'CDF',

            'status' =>
                'pending',

            'simplypaye_order_number' =>
                null,

            'discount_amount' =>
                '0.00',

        ], $attributes)

    );
}

// ============================================
// TEST 01 : SOUMISSION CDF
// ============================================

it('submits a CDF payment using the stored key', function () {

    $order = makeSubmissionOrder();

    Http::fake([

        'https://api-simply-pay.net/api/simply-sandbox'
            => Http::response([

                'status' => 1,

                'orderNumber' => 'TEST-CDF-001',

            ], 200),

    ]);

    $attempt = app(
        PaymentSubmissionService::class
    )->submit($order);

    expect($attempt->status)
        ->toBe(PaymentAttempt::STATUS_SUBMITTED);

    expect($attempt->provider_order_number)
        ->toBe('TEST-CDF-001');

    expect($attempt->initiated_at)
        ->not->toBeNull();

    expect($attempt->submitted_at)
        ->not->toBeNull();

    expect($order->fresh()->simplypaye_order_number)
        ->toBe('TEST-CDF-001');

    Http::assertSent(
        fn (Request $request) =>

            $request->hasHeader(
                'Idempotency-Key',
                $attempt->idempotency_key
            )

            && $request['currency'] === 'CDF'

            && $request['amount'] === '1000'
    );

    Http::assertSentCount(1);

    expect($order->fresh()->status)
        ->toBe('pending');

    expect($order->license()->exists())
        ->toBeFalse();

    Mail::assertNothingSent();
});

// ============================================
// TEST 02 : SOUMISSION USD
// ============================================

it('preserves USD payment amounts', function () {

    $order = makeSubmissionOrder([

        'currency' => 'USD',

        'amount' => '180.00',

    ]);

    Http::fake([

        'https://api-simply-pay.net/api/simply-sandbox'
            => Http::response([

                'orderNumber' => 'TEST-USD-001',

            ], 200),

    ]);

    $attempt = app(
        PaymentSubmissionService::class
    )->submit($order);

    expect($attempt->currency)
        ->toBe('USD');

    expect($attempt->status)
        ->toBe('submitted');

    Http::assertSent(
        fn (Request $request) =>

            $request['currency'] === 'USD'

            && $request['amount'] === '180'
    );

    Http::assertSentCount(1);
});

// ============================================
// TEST 03 : ENREGISTREMENT AVANT HTTP
// ============================================

it('records processing before contacting the provider', function () {

    $order = makeSubmissionOrder();

    Http::fake(function (Request $request) use ($order) {

        $attempt = PaymentAttempt::query()

            ->where('order_id', $order->id)

            ->firstOrFail();

        expect($attempt->status)
            ->toBe('processing');

        expect($attempt->initiated_at)
            ->not->toBeNull();

        expect(DB::transactionLevel())
            ->toBe(0);

        expect(
            $request->hasHeader(
                'Idempotency-Key',
                $attempt->idempotency_key
            )
        )->toBeTrue();

        return Http::response([

            'orderNumber' => 'TEST-PROCESSING-001',

        ], 200);
    });

    $attempt = app(
        PaymentSubmissionService::class
    )->submit($order);

    expect($attempt->status)
        ->toBe('submitted');
});

// ============================================
// TEST 04 : TRANSACTION DEJA TRANSMISE
// ============================================

it('does not submit an existing provider transaction twice', function () {

    $order = makeSubmissionOrder();

    Http::fake([

        '*' => Http::response([

            'orderNumber' => 'TEST-DOUBLE-001',

        ], 200),

    ]);

    $service = app(
        PaymentSubmissionService::class
    );

    $service->submit($order);

    expect(fn () => $service->submit($order))

        ->toThrow(RuntimeException::class);

    Http::assertSentCount(1);

    expect(PaymentAttempt::count())
        ->toBe(1);
});

// ============================================
// TEST 05 : REPONSE HTTP INCERTAINE
// ============================================

it('requires review after an uncertain HTTP response', function () {

    $order = makeSubmissionOrder();

    Http::fake([

        '*' => Http::response([], 503),

    ]);

    $attempt = app(
        PaymentSubmissionService::class
    )->submit($order);

    expect($attempt->status)
        ->toBe('requires_review');

    expect($attempt->requires_review)
        ->toBeTrue();

    expect($attempt->last_http_status)
        ->toBe(503);

    expect($order->fresh()->status)
        ->toBe('pending');

    Http::assertSentCount(1);

    Mail::assertNothingSent();
});

// ============================================
// TEST 06 : INTERRUPTION RESEAU
// ============================================

it('does not retry an uncertain connection failure', function () {

    $order = makeSubmissionOrder();

    Http::fake([

        '*' => Http::failedConnection(),

    ]);

    $service = app(
        PaymentSubmissionService::class
    );

    $attempt = $service->submit($order);

    expect($attempt->status)
        ->toBe('requires_review');

    expect($attempt->requires_review)
        ->toBeTrue();

    expect(fn () => $service->submit($order))

        ->toThrow(RuntimeException::class);

    expect(PaymentAttempt::count())
        ->toBe(1);

    expect($order->license()->exists())
        ->toBeFalse();
});

// ============================================
// TEST 07 : SOUMISSION DEJA EN COURS
// ============================================

it('does not transmit a processing attempt again', function () {

    $order = makeSubmissionOrder();

    $attempt = app(
        PaymentAttemptService::class
    )->createInitialAttempt($order);

    $attempt->forceFill([

        'status' => 'processing',

        'initiated_at' => now(),

    ])->saveOrFail();

    Http::fake();

    $result = app(
        PaymentSubmissionService::class
    )->submit($order);

    expect($result->id)
        ->toBe($attempt->id);

    expect($result->status)
        ->toBe('processing');

    Http::assertNothingSent();
});

// ============================================
// TEST 08 : NUMERO SIMPLYPAYE ABSENT
// ============================================

it('requires review when the provider number is missing', function () {

    $order = makeSubmissionOrder();

    Http::fake([

        '*' => Http::response([

            'status' => 1,

        ], 200),

    ]);

    $attempt = app(
        PaymentSubmissionService::class
    )->submit($order);

    expect($attempt->status)
        ->toBe('requires_review');

    expect($attempt->failure_code)
        ->toBe('ORDER_NUMBER_MISSING');

    Http::assertSentCount(1);
});

// ============================================
// TEST 09 : MOBILE MONEY DESACTIVE
// ============================================

it('blocks submissions when mobile money is disabled', function () {

    $order = makeSubmissionOrder();

    config([

        'services.simplypaye.mobile_money_enabled'
            => false,

    ]);

    Http::fake();

    expect(fn () => app(
        PaymentSubmissionService::class
    )->submit($order))

        ->toThrow(
            RuntimeException::class,
            'PAYMENT_SUBMISSION_UNAVAILABLE'
        );

    expect(PaymentAttempt::count())
        ->toBe(0);

    Http::assertNothingSent();
});

// ============================================
// TEST 10 : TRANSACTION SQL OUVERTE
// ============================================

it('blocks HTTP submission inside a database transaction', function () {

    $order = makeSubmissionOrder();

    Http::fake();

    DB::beginTransaction();

    try {

        expect(fn () => app(
            PaymentSubmissionService::class
        )->submit($order))

            ->toThrow(
                RuntimeException::class,
                'PAYMENT_SUBMISSION_INSIDE_TRANSACTION'
            );

        Http::assertNothingSent();

    } finally {

        DB::rollBack();
    }
});