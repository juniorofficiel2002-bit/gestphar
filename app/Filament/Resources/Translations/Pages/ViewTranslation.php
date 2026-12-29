<?php

namespace App\Filament\Resources\Translations\Pages;

use App\Filament\Resources\Translations\TranslationResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTranslation extends ViewRecord
{
    protected static string $resource =
        TranslationResource::class;

    public function getTitle(): string
    {
        return tr('Détails de la traduction');
    }

    protected function getHeaderActions(): array
    {
        return [

            EditAction::make()
                ->label(tr('Corriger la traduction')),

            Action::make('back')
                ->label(tr('Retour aux traductions'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(
                    fn (): string =>
                        TranslationResource::getUrl('index')
                ),

        ];
    }
}