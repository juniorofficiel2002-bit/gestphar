<?php

use App\Models\User;
use App\Models\Setting;
use App\Services\LicensePricing;
use App\Services\LicenseRetirementService;
use App\Services\ReleaseRotationService;
use App\Services\TrashRetentionService;
use App\Services\TrashAuthorizationService;
use App\Filament\Resources\Orders\OrderResource;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    expect(app()->environment('testing'))->toBeTrue();
    expect(config('database.default'))->toBe('sqlite');
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
    expect(blank(config('database.connections.sqlite.url')))->toBeTrue();
});

test('GB07 license retention limit is ten', function () {
    expect(LicenseRetirementService::RETENTION_LIMIT)
        ->toBe(10);
});

test('GB07 release retention limit is five', function () {
    expect(ReleaseRotationService::RETENTION_LIMIT)
        ->toBe(5);
});

test('GB07 license preview works on empty database', function () {
    $result = app(LicenseRetirementService::class)->preview();

    expect($result['eligible'])->toBeEmpty();
    expect($result['protected'])->toBeEmpty();
});

test('GB07 release preview works on empty database', function () {
    $result = app(ReleaseRotationService::class)->preview();

    expect($result['eligible'])->toBeEmpty();
    expect($result['retained'])->toBeEmpty();
    expect($result['execution_enabled'])->toBeFalse();
});

test('GB07 trash retention is ninety days', function () {
    config([
        'trash.retention.days' => 90,
    ]);

    expect(app(TrashRetentionService::class)->retentionDays())
        ->toBe(90);
});

test('GB07 automatic cleanup remains disabled', function () {
    config([
        'trash.enabled' => true,
        'trash.retention.automatic_cleanup' => false,
    ]);

    expect(app(TrashRetentionService::class)
        ->automaticCleanupEnabled())->toBeFalse();
});

test('GB07 guests cannot access trash', function () {
    config(['trash.enabled' => true]);

    expect(app(TrashAuthorizationService::class)
        ->canAccess(null))->toBeFalse();
});

test('GB07 customers cannot access trash', function () {
    config(['trash.enabled' => true]);

    $user = User::factory()->create(['is_admin' => false]);

    expect(app(TrashAuthorizationService::class)
        ->canAccess($user))->toBeFalse();
});

test('GB07 administrators can access enabled trash', function () {
    config(['trash.enabled' => true]);

    $user = User::factory()->create(['is_admin' => true]);

    expect(app(TrashAuthorizationService::class)
        ->canAccess($user))->toBeTrue();
});

test('GB07 disabled trash rejects administrators', function () {
    config(['trash.enabled' => false]);

    $user = User::factory()->create(['is_admin' => true]);

    expect(app(TrashAuthorizationService::class)
        ->canAccess($user))->toBeFalse();
});

test('GB07 customers cannot access administrative orders', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user);

    expect(OrderResource::canAccess())->toBeFalse();
    expect(OrderResource::canCreate())->toBeFalse();
});

test('GB07 administrators can access administrative orders', function () {
    $user = User::factory()->create(['is_admin' => true]);

    $this->actingAs($user);

    expect(OrderResource::canAccess())->toBeTrue();
});

test('GB07 annual pricing preserves configured currencies', function () {
    Setting::set('license_year_days', 365);
    Setting::set('price_usd', 180);
    Setting::set('price_cdf', 500000);
    Setting::set('pricing_exchange_rate', 0);
    Setting::set('pricing_cdf_rounding', 1);

    $plan = LicensePricing::get('year');

    expect($plan['USD'])->toBe(180);
    expect($plan['CDF'])->toBe(500000);
    expect($plan['days'])->toBe(365);
});