<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs\Widgets;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\AuditLog;
use App\Services\AuditRetentionService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class AuditLogStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '15s';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return Gate::allows('viewAny', AuditLog::class);
    }

    protected function getColumns(): int|array
    {
        return [

            'default' => 2,

            'md' => 3,

            'xl' => 4,

        ];
    }

    protected function getStats(): array
    {
        if (!static::canView()) {
            return [];
        }

        $tr = fn (string $fr, string $en): string =>
            AuditLogResource::tr($fr, $en);

        $service = app(AuditRetentionService::class);

        $limit = $service->limit();

        $counts = AuditLog::query()
            ->selectRaw('action, COUNT(*) as total')
            ->groupBy('action')
            ->pluck('total', 'action')
            ->map(fn ($value): int => (int) $value)
            ->all();

        $total = array_sum($counts);

        $remaining = max(0, $limit - $total);

        $enabled = (bool) config(
            'audit.retention_enabled',
            false
        );

        $logins = $counts['auth.login'] ?? 0;

        $logouts = $counts['auth.logout'] ?? 0;

        $created = $counts['record.created'] ?? 0;

        $updated = $counts['record.updated'] ?? 0;

        $trashed = $counts['record.trashed'] ?? 0;

        $deleted = $counts['record.deleted'] ?? 0;

        $settings = $counts['settings.updated'] ?? 0;

        $errors = 0;

        $installations = 0;

        foreach ($counts as $action => $count) {

            if (
                str_starts_with($action, 'application_error.')
                || str_starts_with($action, 'application_errors.')
            ) {
                $errors += $count;
            }

            if (str_starts_with($action, 'installation.')) {
                $installations += $count;
            }
        }

        $others = max(
            0,
            $total
                - $logins
                - $logouts
                - $created
                - $updated
                - $trashed
                - $deleted
                - $settings
                - $errors
                - $installations
        );

        return [

            Stat::make(
                $tr('Journaux', 'Audit records'),
                "{$total}/{$limit}"
            )
                ->description(
                    $enabled
                        ? $tr(
                            'Conservation active',
                            'Retention enabled'
                        )
                        : $tr(
                            'Conservation désactivée',
                            'Retention disabled'
                        )
                )
                ->descriptionIcon(
                    'heroicon-m-shield-check'
                )
                ->color(
                    $total > $limit
                        ? 'danger'
                        : ($enabled ? 'success' : 'warning')
                ),

            Stat::make(
                $tr('Capacité restante', 'Remaining capacity'),
                $remaining
            )
                ->description(
                    $tr(
                        'Places disponibles',
                        'Available records'
                    )
                )
                ->descriptionIcon(
                    'heroicon-m-circle-stack'
                )
                ->color(
                    $remaining > 0 ? 'success' : 'warning'
                ),

            Stat::make(
                $tr('Connexions', 'Sign-ins'),
                $logins
            )
                ->descriptionIcon(
                    'heroicon-m-arrow-right-on-rectangle'
                )
                ->color('success'),

            Stat::make(
                $tr('Déconnexions', 'Sign-outs'),
                $logouts
            )
                ->descriptionIcon(
                    'heroicon-m-arrow-left-on-rectangle'
                )
                ->color('gray'),

            Stat::make(
                $tr('Créations', 'Creations'),
                $created
            )
                ->descriptionIcon('heroicon-m-plus-circle')
                ->color('success'),

            Stat::make(
                $tr('Modifications', 'Updates'),
                $updated
            )
                ->descriptionIcon('heroicon-m-pencil-square')
                ->color('info'),

            Stat::make(
                $tr('Corbeille', 'Trash'),
                $trashed
            )
                ->descriptionIcon('heroicon-m-trash')
                ->color('warning'),

            Stat::make(
                $tr('Suppressions', 'Deletions'),
                $deleted
            )
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),

            Stat::make(
                $tr('Paramètres', 'Settings'),
                $settings
            )
                ->descriptionIcon('heroicon-m-cog-6-tooth')
                ->color('info'),

            Stat::make(
                $tr('Incidents techniques', 'Application errors'),
                $errors
            )
                ->descriptionIcon(
                    'heroicon-m-exclamation-triangle'
                )
                ->color('warning'),

            Stat::make(
                $tr('Installations clientes', 'Client installations'),
                $installations
            )
                ->descriptionIcon(
                    'heroicon-m-computer-desktop'
                )
                ->color('info'),

            Stat::make(
                $tr('Autres actions', 'Other actions'),
                $others
            )
                ->descriptionIcon(
                    'heroicon-m-ellipsis-horizontal-circle'
                )
                ->color('gray'),

        ];
    }
}