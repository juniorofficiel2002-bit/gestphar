<?php

use App\Http\Controllers\Api\LicenseController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// ============================================
// API DE VÉRIFICATION DES LICENCES GESTPHAR
// ============================================

Route::post('/licence/verifier', [
    LicenseController::class,
    'verify',
])
    ->middleware('throttle:30,1')
    ->name('api.license.verify');

// ============================================
// WEBHOOK SIMPLYPAYE
// ============================================

Route::post('/webhook/simplypaye', [
    WebhookController::class,
    'handle',
])
    ->name('webhook.simplypaye');

// ============================================
// SURVEILLANCE DE L'ÉTAT DU SYSTÈME
// ============================================

Route::get('/health', function () {

    return response()
        ->json([
            'status' => 'ok',
        ])
        ->header('Cache-Control', 'no-store');

})
    ->middleware('throttle:60,1')
    ->name('api.health');