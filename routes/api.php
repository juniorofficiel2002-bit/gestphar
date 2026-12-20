<?php

use App\Http\Controllers\Api\LicenseController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Endpoint de vérification de licence pour le logiciel Electron
Route::post('/licence/verifier', [LicenseController::class, 'verify']);

// Endpoint pour recevoir le webhook de SimplyPaye (exclu du CSRF par défaut dans api.php)
Route::post('/webhook/simplypaye', [WebhookController::class, 'handle'])->name('webhook.simplypaye');

// Endpoint de santé
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});