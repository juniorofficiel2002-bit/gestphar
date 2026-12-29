<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Support\TrashAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditReview extends EditRecord
{
    protected static string $resource =
        ReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [

            ViewAction::make(),

            TrashAction::make()

                ->successRedirectUrl(
                    fn (): string =>
                        ReviewResource::getUrl('index')
                ),

        ];
    }
}