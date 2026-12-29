<?php

use App\Http\Controllers\Api\LicenseController;
use App\Http\Controllers\Api\ClientErrorController;
use App\Http\Controllers\Api\ClientConsentController;
use App\Http\Controllers\WebhookController;

use App\Http\Middleware\AuthenticateClientInstallation;
use App\Http\Middleware\ThrottleClientInstallation;
use App\Http\Middleware\LimitClientReportSize;

use App\Http\Middleware\ProtectPaymentWebhook;
use App\Http\Middleware\AuthenticatePaymentWebhook;
use App\Http\Middleware\PreventPaymentWebhookReplay;

use Illuminate\Support\Facades\Route;

// ============================================
// GESTPHAR - VERIFICATION DES LICENCES
// ============================================

Route::post('/licence/verifier', [

    LicenseController::class,

    'verify',

])

    ->middleware(['throttle:30,1', \App\Http\Middleware\LimitCredentialRequestSize::class])

    ->name('api.license.verify');

// ============================================
// GESTPHAR - PORTAIL DE SECURITE FINANCIERE
// WEBHOOK SIMPLYPAYE
// ============================================

Route::post('/webhook/simplypaye', [

    WebhookController::class,

    'handle',

])

    ->middleware([

        ProtectPaymentWebhook::class,

        AuthenticatePaymentWebhook::class,

        PreventPaymentWebhookReplay::class,

    ])

    ->name('webhook.simplypaye');

// ============================================
// GESTPHAR - ETAT DU SYSTEME
// ============================================

Route::get('/health', function () {

    return response()

        ->json([

            'status' => 'ok',

        ])

        ->header(
            'Cache-Control',
            'no-store'
        );

})

    ->middleware('throttle:60,1')

    ->name('api.health');

// ============================================
// GESTPHAR - SUPERVISION DES INSTALLATIONS
// ============================================

Route::prefix('v1/desktop')

    ->name('api.desktop.')

    ->group(function () {

        // ====================================
        // CONSENTEMENT DU CLIENT
        // ====================================

        Route::post('/consent/grant', [

            ClientConsentController::class,

            'grant',

        ])

            ->middleware(['throttle:10,1', \App\Http\Middleware\LimitCredentialRequestSize::class])

            ->name('consent.grant');

        Route::post('/consent/revoke', [

            ClientConsentController::class,

            'revoke',

        ])

            ->middleware(['throttle:10,1', \App\Http\Middleware\LimitCredentialRequestSize::class])

            ->name('consent.revoke');

        // ====================================
        // RAPPORTS TECHNIQUES AUTHENTIFIES
        // ====================================

        Route::middleware([

            'throttle:120,1',

            LimitClientReportSize::class,

            AuthenticateClientInstallation::class,

            ThrottleClientInstallation::class,

        ])->group(function () {

            Route::post('/errors', [

                ClientErrorController::class,

                'store',

            ])

                ->name('errors.store');

        });

    });