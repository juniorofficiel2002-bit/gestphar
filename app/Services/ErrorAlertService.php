<?php

namespace App\Services;

use App\Models\ApplicationError;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ErrorAlertService
{
    public function __construct(
        private readonly SettingsService $settings
    ) {
    }

    // ============================================
    // CONFIGURATION
    // ============================================

    public function isEnabled(): bool
    {
        return $this->settings->boolean(
            'error_alerts_enabled',
            false
        );
    }

    public function threshold(): int
    {
        return max(
            1,
            min(
                1000000,
                $this->settings->integer(
                    'error_alert_threshold',
                    10
                )
            )
        );
    }

    public function cooldownMinutes(): int
    {
        return max(
            1,
            min(
                10080,
                $this->settings->integer(
                    'error_alert_cooldown_minutes',
                    60
                )
            )
        );
    }

    // ============================================
    // VERIFICATION DES INCIDENTS
    // ============================================

    public function shouldAlert(
        ApplicationError $error
    ): bool {

        if (!$this->isEnabled()) {
            return false;
        }

        if (
            $error->isResolved()
            || $error->isIgnored()
        ) {
            return false;
        }

        return $error->isCritical()
            || $error->occurrences >= $this->threshold();
    }

    // ============================================
    // ENVOI DES ALERTES
    // ============================================

    public function notify(
        ApplicationError $error
    ): bool {

        $cacheKey = null;
        $claimed = false;

        try {

            if (
                !Schema::hasTable('notifications')
                || !Schema::hasTable('application_errors')
            ) {
                return false;
            }

            if (!$this->shouldAlert($error)) {
                return false;
            }

            $administrators = User::query()
                ->where('is_admin', true)
                ->get();

            if ($administrators->isEmpty()) {
                return false;
            }

            // Eviter les notifications repetitives.

            $cacheKey = 'gestphar:error-alert:'
                . $error->reference;

            $claimed = Cache::add(
                $cacheKey,
                true,
                now()->addMinutes(
                    $this->cooldownMinutes()
                )
            );

            if (!$claimed) {
                return false;
            }

            DB::transaction(function () use (
                $administrators,
                $error
            ): void {

                foreach ($administrators as $administrator) {

                    $this->sendToAdministrator(
                        $administrator,
                        $error
                    );

                }

            });

            return true;

        } catch (Throwable $exception) {

            if ($claimed && $cacheKey !== null) {

                try {
                    Cache::forget($cacheKey);
                } catch (Throwable) {
                    // Ne pas bloquer le service.
                }

            }

            error_log(
                '[GESTPHAR] Technical alert failed: '
                . get_class($exception)
            );

            return false;
        }
    }

    // ============================================
    // NOTIFICATION INDIVIDUELLE
    // ============================================

    private function sendToAdministrator(
        User $administrator,
        ApplicationError $error
    ): void {

        $fr = $administrator->locale !== 'en';

        $critical = $error->isCritical();

        $title = $critical

            ? (
                $fr
                    ? 'Incident technique critique'
                    : 'Critical technical incident'
            )

            : (
                $fr
                    ? 'Incident technique recurrent'
                    : 'Recurring technical incident'
            );

        $body = ($fr ? 'Reference : ' : 'Reference: ')
            . $error->reference
            . PHP_EOL
            . ($fr ? 'Origine : ' : 'Source: ')
            . $error->source
            . PHP_EOL
            . ($fr ? 'Occurrences : ' : 'Occurrences: ')
            . $error->occurrences;

        Notification::make()

            ->title($title)

            ->body($body)

            ->icon(
                $critical
                    ? 'heroicon-o-exclamation-triangle'
                    : 'heroicon-o-bell-alert'
            )

            ->color(
                $critical
                    ? 'danger'
                    : 'warning'
            )

            ->actions([

                Action::make('view_error')

                    ->label(
                        $fr
                            ? 'Consulter les incidents'
                            : 'View incidents'
                    )

                    ->url(
                        route(
                            'filament.admin.resources.application-errors.index'
                        )
                    )

                    ->markAsRead(),

            ])

            ->sendToDatabase($administrator);
    }

    // ============================================
    // ANALYSE AUTOMATIQUE DES INCIDENTS
    // ============================================

    public function scan(): int
    {
        if (!$this->isEnabled()) {
            return 0;
        }

        if (
            !Schema::hasTable('application_errors')
            || !Schema::hasTable('notifications')
        ) {
            return 0;
        }

        $sent = 0;

        $threshold = $this->threshold();

        ApplicationError::query()

            ->unresolved()

            ->where(function ($query) use ($threshold) {

                $query

                    ->whereIn('level', [

                        ApplicationError::LEVEL_CRITICAL,

                        ApplicationError::LEVEL_ALERT,

                        ApplicationError::LEVEL_EMERGENCY,

                    ])

                    ->orWhere(
                        'occurrences',
                        '>=',
                        $threshold
                    );

            })

            ->chunkById(100, function ($errors) use (
                &$sent
            ): void {

                foreach ($errors as $error) {

                    if ($this->notify($error)) {
                        $sent++;
                    }

                }

            });

        return $sent;
    }
}