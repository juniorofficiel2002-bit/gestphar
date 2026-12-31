<?php

use App\Models\Setting;
use App\Services\SettingsService;
use App\Services\OrderNotificationSecurityService;
use App\Services\PaymentAttemptRecoveryService;
use App\Services\CommercialDeliveryRecoveryService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;

// ============================================
// COMMANDE NATIVE LARAVEL
// ============================================

Artisan::command('inspire', function () {

    $this->comment(Inspiring::quote());

})->purpose('Display an inspiring quote');

// ============================================
// 01 - GESTPHAR - CAMPAGNES DE COMMUNICATION
// ============================================

Schedule::command('gestphar:send-campaigns')

    ->everyFiveMinutes()

    ->withoutOverlapping(60)

    ->onOneServer()

    ->when(fn (): bool => config('gestphar-security.scheduler_enabled', false) === true)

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

// ============================================
// 02 - GESTPHAR - ALERTES TECHNIQUES
// ============================================

Schedule::command('gestphar:errors-alerts')

    ->everyMinute()

    ->withoutOverlapping(10)

    ->onOneServer()

    ->when(fn (): bool => config('gestphar-security.scheduler_enabled', false) === true)

    ->when(function (): bool {

        try {

            if (!app()->environment('production')) {
                return false;
            }

            if (
                !Schema::hasTable('settings')
                || !Schema::hasTable('application_errors')
                || !Schema::hasTable('notifications')
            ) {
                return false;
            }

            $settings = app(SettingsService::class);

            if (!$settings->boolean(
                'error_alerts_enabled',
                false
            )) {
                return false;
            }

            $interval = max(
                1,
                min(
                    60,
                    $settings->integer(
                        'error_alert_scan_interval_minutes',
                        1
                    )
                )
            );

            $minute = intdiv(
                now()->timestamp,
                60
            );

            return $minute % $interval === 0;

        } catch (\Throwable $exception) {

            error_log(
                '[GESTPHAR] Alert scheduler unavailable: '
                . get_class($exception)
            );

            return false;
        }

    })

    ->onFailure(function () {

        error_log(
            '[GESTPHAR] Technical alert scheduler failed.'
        );

    });

// ============================================
// 03 - GESTPHAR - CONSERVATION DES JOURNAUX
// ============================================

Schedule::command('gestphar:errors-purge --execute')

    ->everyMinute()

    ->withoutOverlapping(120)

    ->onOneServer()

    ->when(fn (): bool => config('gestphar-security.scheduler_enabled', false) === true)

    ->when(function (): bool {

        try {

            if (!app()->environment('production')) {
                return false;
            }

            if (
                !Schema::hasTable('settings')
                || !Schema::hasTable('application_errors')
                || !Schema::hasTable('audit_logs')
            ) {
                return false;
            }

            $settings = app(SettingsService::class);

            if (!$settings->boolean(
                'error_retention_enabled',
                false
            )) {
                return false;
            }

            $interval = max(
                60,
                min(
                    10080,
                    $settings->integer(
                        'error_retention_scan_interval_minutes',
                        60
                    )
                )
            );

            $minute = intdiv(
                now()->timestamp,
                60
            );

            return $minute % $interval === 0;

        } catch (\Throwable $exception) {

            error_log(
                '[GESTPHAR] Retention scheduler unavailable: '
                . get_class($exception)
            );

            return false;
        }

    })

    ->onFailure(function () {

        error_log(
            '[GESTPHAR] Error retention scheduler failed.'
        );

    });

// ============================================
// 04 - GESTPHAR - MAINTENANCE DES NOTIFICATIONS
// ============================================

Schedule::command(
    'gestphar:notifications-maintenance --execute --limit=50'
)

    ->everyMinute()

    ->withoutOverlapping(20)

    ->onOneServer()

    ->when(fn (): bool => config('gestphar-security.scheduler_enabled', false) === true)

    ->when(function (): bool {

        try {

            return app()->environment('production')

                && Schema::hasTable('order_notifications')

                && Schema::hasTable('orders')

                && Schema::hasTable('jobs')

                && Schema::hasTable('cache_locks')

                && !app(
                    OrderNotificationSecurityService::class
                )->sendingAllowed();

        } catch (\Throwable $exception) {

            Log::warning(
                'GESTPHAR: notification maintenance unavailable.',
                [
                    'exception' => get_class($exception),
                ]
            );

            return false;
        }

    })

    ->onFailure(function () {

        Log::warning(
            'GESTPHAR: notification maintenance failed.'
        );

    });

// ============================================
// 05 - GESTPHAR - PROGRAMMATION DES NOTIFICATIONS
// ============================================

Schedule::command(
    'gestphar:notifications-maintenance --execute --dispatch --limit=50'
)

    ->everyMinute()

    ->withoutOverlapping(20)

    ->onOneServer()

    ->when(fn (): bool => config('gestphar-security.scheduler_enabled', false) === true)

    ->when(function (): bool {

        try {

            return app()->environment('production')

                && Schema::hasTable('order_notifications')

                && Schema::hasTable('orders')

                && Schema::hasTable('jobs')

                && Schema::hasTable('cache_locks')

                && app(
                    OrderNotificationSecurityService::class
                )->sendingAllowed();

        } catch (\Throwable $exception) {

            Log::warning(
                'GESTPHAR: notification dispatch unavailable.',
                [
                    'exception' => get_class($exception),
                ]
            );

            return false;
        }

    })

    ->onFailure(function () {

        Log::warning(
            'GESTPHAR: notification dispatch failed.'
        );

    });

// ============================================
// 06 - GESTPHAR - MAINTENANCE FINANCIERE
// ============================================

Schedule::command(
    'gestphar:payments-maintenance --execute --limit=50'
)

    ->everyFiveMinutes()

    ->withoutOverlapping(15)

    ->onOneServer()

    ->when(fn (): bool => config('gestphar-security.scheduler_enabled', false) === true)

    ->when(function (): bool {

        try {

            if (!app()->environment('production')) {
                return false;
            }

            if (
                config('payment-recovery.scheduler_enabled')
                    !== true
            ) {
                return false;
            }

            return app(
                PaymentAttemptRecoveryService::class
            )->automaticRecoveryAllowed();

        } catch (\Throwable $exception) {

            error_log(
                '[GESTPHAR] Payment recovery scheduler unavailable: '
                . get_class($exception)
            );

            return false;
        }

    })

    ->onFailure(function () {

        error_log(
            '[GESTPHAR] Payment recovery scheduler failed.'
        );

    });

// ============================================
// 07 - GESTPHAR - MAINTENANCE COMMERCIALE
// ============================================

Schedule::command(
    'gestphar:commercial-maintenance --execute --limit=50'
)

    ->everyFiveMinutes()

    ->withoutOverlapping(15)

    ->onOneServer()

    ->when(fn (): bool => config('gestphar-security.scheduler_enabled', false) === true)

    ->when(function (): bool {

        try {

            // Execution uniquement en production.

            if (!app()->environment('production')) {

                return false;
            }

            // Activation explicite du planificateur.

            if (
                config(
                    'commercial-delivery.scheduler_enabled',
                    false
                ) !== true
            ) {

                return false;
            }

            // Activation du module commercial.

            if (
                config(
                    'commercial-delivery.enabled',
                    false
                ) !== true
            ) {

                return false;
            }

            // Activation de la recuperation.

            if (
                config(
                    'commercial-delivery.recovery_enabled',
                    false
                ) !== true
            ) {

                return false;
            }

            // Verification du service et de son infrastructure.

            $recovery = app(
                CommercialDeliveryRecoveryService::class
            );

            return $recovery->infrastructureAvailable()

                && $recovery->enabled();

        } catch (\Throwable $exception) {

            error_log(
                '[GESTPHAR] Commercial scheduler unavailable: '
                . get_class($exception)
            );

            return false;
        }

    })

    ->onFailure(function () {

        error_log(
            '[GESTPHAR] Commercial maintenance failed.'
        );

    });
\Illuminate\Support\Facades\Schedule::command('gestphar:retention-final-preview')->dailyAt('03:00')->timezone('Africa/Kinshasa')->withoutOverlapping()->when(fn () => app()->environment('production'));

\Illuminate\Support\Facades\Schedule::command('gestphar:license-retirement-auto')
    ->dailyAt('03:00')->timezone('Africa/Kinshasa')->withoutOverlapping(120)
    ->when(fn () => app()->environment('production') && config('gestphar_automation.license_rotation') === true);


\Illuminate\Support\Facades\Schedule::command('gestphar:release-auto')->dailyAt('03:00')->timezone('Africa/Kinshasa')->withoutOverlapping()->when(fn () => app()->environment('production') && config('gestphar_release_automation.enabled') === true);


// ============================================
// GESTPHAR - INDEPENDENT PAYMENT RECONCILIATION
// ============================================

Artisan::command(
    'gestphar:payments-reconcile {--limit=10}',
    function () {

        $result = app(
            \App\Services\PaymentReconciliationService::class
        )->reconcile(
            (int) $this->option('limit')
        );

        $this->line(
            json_encode(
                $result,
                JSON_THROW_ON_ERROR
            )
        );

        return 0;

    }
)->purpose(
    'Reconcile unresolved SimplyPaye payments'
);

Schedule::command(
    'gestphar:payments-reconcile --limit=10'
)

    ->everyFiveMinutes()

    ->withoutOverlapping(30)

    ->onOneServer()

    ->when(function (): bool {

        try {

            return app(
                \App\Services\PaymentReconciliationService::class
            )->enabled();

        } catch (\Throwable $exception) {

            return false;
        }
    });
