<?php

use App\Models\Order;
use App\Models\License;
use App\Models\LoyaltyTransaction;
use App\Models\OrderNotification;
use App\Services\PaymentConfirmationService;
use App\Services\LicenseGeneratorService;
use App\Services\OrderNotificationSecurityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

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

        'services.simplypaye.api_key' =>
            'TEST_API_KEY_NOT_REAL',

        'services.simplypaye.merchant_code' =>
            'TEST_MERCHANT',

        'services.simplypaye.webhook_secret' =>
            'TEST_WEBHOOK_SECRET_NOT_REAL',

        'payment-security.verification.automatic_confirmation_enabled' =>
            false,

        'order-notifications.dispatch_enabled' =>
            false,

        'payment-recovery.enabled' =>
            false,

    ]);

    $this->artisan('migrate:fresh', [
        '--force' => true,
    ])->assertExitCode(0);
});

// ============================================
// TEST 01 : SERVICES COMMERCIAUX
// ============================================

it('loads all commercial services', function () {

    expect(
        app(PaymentConfirmationService::class)
    )->toBeInstanceOf(
        PaymentConfirmationService::class
    );

    expect(
        app(LicenseGeneratorService::class)
    )->toBeInstanceOf(
        LicenseGeneratorService::class
    );

    expect(
        app(\App\Services\LoyaltyService::class)
    )->toBeInstanceOf(
        \App\Services\LoyaltyService::class
    );

    expect(
        app(\App\Services\OrderNotificationService::class)
    )->toBeInstanceOf(
        \App\Services\OrderNotificationService::class
    );
});

// ============================================
// TEST 02 : CONFIRMATION NON AUTORISEE
// ============================================

it('blocks unauthenticated payment confirmation', function () {

    auth()->logout();

    expect(fn () => app(
        PaymentConfirmationService::class
    )->confirmManually(

        new Order,

        'Confirmation commerciale de test'

    ))->toThrow(
        \Illuminate\Auth\Access\AuthorizationException::class
    );

    expect(License::count())->toBe(0);

    expect(LoyaltyTransaction::count())->toBe(0);

    expect(OrderNotification::count())->toBe(0);

    Http::assertNothingSent();

    Mail::assertNothingSent();
});

// ============================================
// TEST 03 : CREATION DIRECTE PAYEE INTERDITE
// ============================================

it('blocks direct creation of a paid order', function () {

    $order = (new Order)->forceFill([

        'status' => 'paid',

    ]);

    expect(fn () => app(
        \App\Observers\OrderObserver::class
    )->creating($order))

        ->toThrow(
            \Illuminate\Validation\ValidationException::class
        );

    expect(Order::count())->toBe(0);

    expect(License::count())->toBe(0);
});

// ============================================
// TEST 04 : FORMAT DES LICENCES
// ============================================

it('preserves the desktop license format', function () {

    $service = app(
        LicenseGeneratorService::class
    );

    expect(
        $service->validFormat(
            'GEST-ABC1234567'
        )
    )->toBeTrue();

    expect(
        $service->validFormat(
            'TEST-ABC1234567'
        )
    )->toBeFalse();

    expect(
        $service->validFormat(
            'GEST-123'
        )
    )->toBeFalse();

    expect(
        $service->validFormat(
            'GEST-ABC12345@7'
        )
    )->toBeFalse();
});

// ============================================
// TEST 05 : GENERATION DES CLES
// ============================================

it('generates valid and distinct license keys', function () {

    $service = app(
        LicenseGeneratorService::class
    );

    $keys = collect(range(1, 100))

        ->map(fn () => $service->generate());

    expect($keys->unique()->count())
        ->toBe(100);

    foreach ($keys as $key) {

        expect(
            $service->validFormat($key)
        )->toBeTrue();
    }

    expect(License::count())->toBe(0);
});

// ============================================
// TEST 06 : UNICITE DES LICENCES
// ============================================

it('enforces unique license database indexes', function () {

    $indexes = \Illuminate\Support\Facades\Schema
        ::getIndexes('licenses');

    $uniqueColumns = collect($indexes)

        ->filter(
            fn ($index) =>
                $index['unique'] === true
        )

        ->pluck('columns');

    expect(
        $uniqueColumns->contains(['license_key'])
    )->toBeTrue();

    expect(
        $uniqueColumns->contains(['order_id'])
    )->toBeTrue();
});

// ============================================
// TEST 07 : ENVOI COMMERCIAL DESACTIVE
// ============================================

it('blocks commercial sending in testing', function () {

    expect(
        app(
            OrderNotificationSecurityService::class
        )->sendingAllowed()
    )->toBeFalse();

    Mail::assertNothingSent();

    Http::assertNothingSent();
});

// ============================================
// TEST 08 : CONFIRMATION AUTOMATIQUE DESACTIVEE
// ============================================

it('keeps automatic financial confirmation disabled', function () {

    expect(
        config(
            'payment-security.verification.automatic_confirmation_enabled'
        )
    )->toBeFalse();

    expect(
        config(
            'services.simplypaye.mode'
        )
    )->toBe('sandbox');

    expect(Order::count())->toBe(0);

    expect(License::count())->toBe(0);

    expect(LoyaltyTransaction::count())->toBe(0);

    expect(OrderNotification::count())->toBe(0);
});