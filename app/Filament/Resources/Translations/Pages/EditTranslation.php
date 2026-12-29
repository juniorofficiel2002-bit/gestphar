<?php

namespace App\Filament\Resources\Translations\Pages;

use App\Filament\Resources\Translations\TranslationResource;
use App\Models\Translation;
use App\Services\TranslationManagementService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTranslation extends EditRecord
{
    protected static string $resource =
        TranslationResource::class;

    public function getTitle(): string
    {
        return tr('Correction de la traduction');
    }

    public function getSubheading(): ?string
    {
        return tr(
            'Les corrections manuelles sont conservées et protégées contre les traductions automatiques.'
        );
    }

    // ============================================
    // ENREGISTREMENT SECURISE
    // ============================================

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {

        abort_unless(
            $record instanceof Translation
            && TranslationResource::canEdit($record),
            403
        );

        return app(
            TranslationManagementService::class
        )->updateManual(

            $record,

            (string) ($data['translated_text'] ?? '')

        );
    }

    // ============================================
    // NOTIFICATION
    // ============================================

    protected function getSavedNotificationTitle(): ?string
    {
        return tr('Traduction corrigée avec succès');
    }

    // ============================================
    // REDIRECTION
    // ============================================

    protected function getRedirectUrl(): string
    {
        return TranslationResource::getUrl(
            'view',
            [
                'record' => $this->getRecord(),
            ]
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}