<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

// ============================================
// COMMANDE NATIVE LARAVEL
// ============================================

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ============================================
// GESTPHAR - CAMPAGNES DE COMMUNICATION
// ============================================

Schedule::command('gestphar:send-campaigns')
    ->everyFiveMinutes()
    ->withoutOverlapping(60)
    ->onOneServer()
    ->when(function (): bool {

        return app()->environment('production')

            && Schema::hasTable('campaigns')

            && Schema::hasTable('campaign_recipients')

            && Schema::hasColumn(
                'users',
                'marketing_consent_at'
            )

            && Route::has('marketing.unsubscribe')

            && Setting::get(
                'marketing_enabled',
                'false'
            ) === 'true';

    })
    ->onFailure(function () {

        Log::warning(
            'GESTPHAR: campaign scheduler failed.'
        );

    });