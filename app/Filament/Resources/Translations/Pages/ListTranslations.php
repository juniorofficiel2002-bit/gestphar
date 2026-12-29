<?php

namespace App\Filament\Resources\Translations\Pages;

use App\Filament\Resources\Translations\TranslationResource;
use Filament\Resources\Pages\ListRecords;

class ListTranslations extends ListRecords
{
    protected static string $resource =
        TranslationResource::class;

    public function getTitle(): string
    {
        return tr('Gestion des traductions');
    }

    public function getSubheading(): ?string
    {
        return tr(
            'Consultez et corrigez les traductions automatiques de GESTPHAR.'
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}