<?php
use App\Models\User;
use App\Models\Order;
use App\Models\License;
use App\Models\Setting;
use App\Services\ExternalOrderService;
use App\Services\PaymentConfirmationService;
use App\Filament\Resources\Orders\OrderResource;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Access\AuthorizationException;
beforeEach(function () {
    expect(app()->environment('testing'))->toBeTrue();
    expect(config('database.default'))->toBe('sqlite');
    expect(\Illuminate\Support\Facades\DB::connection()->getDatabaseName())->toBe(':memory:');
    Http::preventStrayRequests(); Mail::fake(); Notification::fake();
    Setting::set('price_usd',180); Setting::set('price_cdf',500000);
    Setting::set('license_year_days',365); Setting::set('pricing_exchange_rate',0); Setting::set('pricing_cdf_rounding',1);
});
test('external order requires administrator', function () {
    $this->actingAs(User::factory()->create(['is_admin'=>false]));
    expect(OrderResource::canCreate())->toBeFalse();
    expect(fn()=>app(ExternalOrderService::class)->create([]))->toThrow(AuthorizationException::class);
});
test('external order uses server price and manual confirmation only', function () {
    $admin=User::factory()->create(['is_admin'=>true]);
    $client=User::factory()->create(['is_admin'=>false]);
    $this->actingAs($admin);
    expect(OrderResource::canCreate())->toBeTrue();
    $order=app(ExternalOrderService::class)->create(['user_id'=>$client->id,'license_plan'=>'year','currency'=>'USD','phone'=>'0000000000','amount'=>1,'status'=>'paid']);
    expect($order->status)->toBe('pending');
    expect((float)$order->amount)->toBe(180.0);
    expect(License::query()->where('order_id',$order->id)->count())->toBe(0);
    $service=app(PaymentConfirmationService::class);
    $order=$service->confirmManually($order,'External test payment verified');
    expect($order->status)->toBe('paid');
    expect($order->confirmation_source)->toBe('manual');
    $service->confirmManually($order,'External test payment verified');
    expect(License::query()->where('order_id',$order->id)->count())->toBe(1);
    Http::assertNothingSent();
});
