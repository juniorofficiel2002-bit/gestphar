<?php

namespace App\Filament\Resources\ApplicationErrors\Widgets;

use App\Models\ApplicationError;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ErrorStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getPollingInterval(): ?string
    {
        $seconds = app(\App\Services\SettingsService::class)
            ->integer('error_dashboard_refresh_seconds', 0);

        if ($seconds <= 0) {
            return null;
        }

        return max(5, min(3600, $seconds)) . 's';
    }

    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public static function canView(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
    }

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        abort_unless(static::canView(), 403);

        // ============================================
        // STATISTIQUES GENERALES
        // ============================================

        $total = ApplicationError::query()->count();

        $unresolved = ApplicationError::query()
            ->unresolved()
            ->count();

        $critical = ApplicationError::query()
            ->critical()
            ->unresolved()
            ->count();

        $resolved = ApplicationError::query()
            ->resolved()
            ->count();

        // ============================================
        // STATISTIQUES PAR ORIGINE
        // ============================================

        $sources = ApplicationError::query()
            ->selectRaw('source, COUNT(*) as total')
            ->groupBy('source')
            ->pluck('total', 'source');

        $client = (int) $sources->get(
            ApplicationError::SOURCE_CLIENT,
            0
        );

        $admin = (int) $sources->get(
            ApplicationError::SOURCE_ADMIN,
            0
        );

        $desktop = (int) $sources->get(
            ApplicationError::SOURCE_DESKTOP,
            0
        );

        $api = (int) $sources->get(
            ApplicationError::SOURCE_API,
            0
        );

        $system = (int) $sources->get(
            ApplicationError::SOURCE_SYSTEM,
            0
        );

        // ============================================
        // NOMBRE TOTAL D'OCCURRENCES
        // ============================================

        $occurrences = (int) ApplicationError::query()
            ->sum('occurrences');

        // ============================================
        // CARTES STATISTIQUES
        // ============================================

        return [

            Stat::make(
                $this->tr(
                    'Total des incidents',
                    'Total incidents'
                ),
                $total
            )
                ->description(
                    $occurrences . ' '
                    . $this->tr(
                        'occurrences enregistrées',
                        'recorded occurrences'
                    )
                )
                ->descriptionIcon(
                    'heroicon-o-document-chart-bar'
                )
                ->icon('heroicon-o-clipboard-document-list')
                ->color('info'),

            Stat::make(
                $this->tr(
                    'Non résolus',
                    'Unresolved'
                ),
                $unresolved
            )
                ->description(
                    $this->tr(
                        'Incidents nécessitant une intervention',
                        'Incidents requiring attention'
                    )
                )
                ->descriptionIcon(
                    'heroicon-o-clock'
                )
                ->icon('heroicon-o-exclamation-circle')
                ->color(
                    $unresolved > 0
                        ? 'warning'
                        : 'success'
                ),

            Stat::make(
                $this->tr(
                    'Incidents critiques',
                    'Critical incidents'
                ),
                $critical
            )
                ->description(
                    $this->tr(
                        'Intervention prioritaire',
                        'Priority intervention'
                    )
                )
                ->descriptionIcon(
                    'heroicon-o-exclamation-triangle'
                )
                ->icon('heroicon-o-shield-exclamation')
                ->color(
                    $critical > 0
                        ? 'danger'
                        : 'success'
                ),

            Stat::make(
                $this->tr(
                    'Incidents résolus',
                    'Resolved incidents'
                ),
                $resolved
            )
                ->description(
                    $this->tr(
                        'Incidents traités',
                        'Completed incidents'
                    )
                )
                ->descriptionIcon(
                    'heroicon-o-check-circle'
                )
                ->icon('heroicon-o-check-badge')
                ->color('success'),

            Stat::make(
                $this->tr(
                    'Site client',
                    'Client website'
                ),
                $client
            )
                ->description(
                    $this->tr(
                        'Erreurs de l’espace utilisateur',
                        'Customer area errors'
                    )
                )
                ->icon('heroicon-o-users')
                ->color('info'),

            Stat::make(
                $this->tr(
                    'Administration',
                    'Administration'
                ),
                $admin
            )
                ->description(
                    $this->tr(
                        'Erreurs du panneau administratif',
                        'Administration panel errors'
                    )
                )
                ->icon('heroicon-o-shield-check')
                ->color('warning'),

            Stat::make(
                $this->tr(
                    'Logiciels installés',
                    'Desktop applications'
                ),
                $desktop
            )
                ->description(
                    $this->tr(
                        'Incidents signalés par les installations',
                        'Incidents reported by installations'
                    )
                )
                ->icon('heroicon-o-computer-desktop')
                ->color('primary'),

            Stat::make(
                $this->tr(
                    'API et système',
                    'API and system'
                ),
                $api + $system
            )
                ->description(
                    $this->tr(
                        'Services et infrastructure',
                        'Services and infrastructure'
                    )
                )
                ->icon('heroicon-o-server-stack')
                ->color('gray'),

        ];
    }
}