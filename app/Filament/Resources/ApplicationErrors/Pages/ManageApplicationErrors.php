<?php

namespace App\Filament\Resources\ApplicationErrors\Pages;

use App\Filament\Resources\ApplicationErrors\ApplicationErrorResource;
use App\Filament\Resources\ApplicationErrors\Widgets\ErrorStatsOverview;
use Filament\Resources\Pages\ManageRecords;

class ManageApplicationErrors extends ManageRecords
{
    protected static string $resource =
        ApplicationErrorResource::class;

    public function getTitle(): string
    {
        return app()->getLocale() === 'en'
            ? 'Technical error center'
            : 'Centre de logs techniques';
    }

    public function getSubheading(): ?string
    {
        return app()->getLocale() === 'en'
            ? 'Monitor, diagnose and resolve application incidents.'
            : 'Surveillez, diagnostiquez et résolvez les incidents techniques de GESTPHAR.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ErrorStatsOverview::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}