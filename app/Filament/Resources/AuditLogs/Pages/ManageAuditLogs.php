<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs\Pages;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\AuditLogs\Widgets\AuditLogStats;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;

class ManageAuditLogs extends ManageRecords
{
    protected static string $resource =
        AuditLogResource::class;

    public function getTitle(): string|Htmlable
    {
        return AuditLogResource::tr(
            'Journal administratif',
            'Audit log'
        );
    }

    public function getSubheading(): string|Htmlable|null
    {
        return AuditLogResource::tr(

            'Historique des activités de GESTPHAR. '
            . 'Actualisation automatique toutes les 15 secondes.',

            'GESTPHAR activity history. '
            . 'Automatically refreshed every 15 seconds.'

        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [

            AuditLogStats::class,

        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function getExtraBodyAttributes(): array
    {
        return array_merge(

            parent::getExtraBodyAttributes(),

            [
                'data-gestphar-audit' => 'true',
            ]

        );
    }
}