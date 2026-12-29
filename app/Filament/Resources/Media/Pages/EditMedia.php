<?php

declare(strict_types=1);

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Filament\Support\TrashAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMedia extends EditRecord
{
    protected static string $resource =
        MediaResource::class;

    // ============================================
    // ACTIONS ADMINISTRATIVES
    // ============================================

    protected function getHeaderActions(): array
    {
        return [

            ViewAction::make(),

            TrashAction::make()

                ->successRedirectUrl(

                    fn (): string =>

                        MediaResource::getUrl('index')

                ),

        ];
    }
}