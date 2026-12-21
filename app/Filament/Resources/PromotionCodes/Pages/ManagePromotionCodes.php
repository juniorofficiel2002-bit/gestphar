<?php

namespace App\Filament\Resources\PromotionCodes\Pages;

use App\Filament\Resources\PromotionCodes\PromotionCodeResource;
use App\Models\PromotionCode;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePromotionCodes extends ManageRecords
{
    protected static string $resource =
        PromotionCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [

            CreateAction::make()

                ->label(
                    app()->getLocale() === 'en'
                        ? 'Create promotion'
                        : 'Créer une promotion'
                )

                ->icon('heroicon-o-plus')

                ->using(function (array $data): PromotionCode {

                    abort_unless(
                        auth()->check()
                        && auth()->user()->is_admin,
                        403
                    );

                    $validated =
                        PromotionCodeResource::validatePromotion(
                            $data
                        );

                    return PromotionCode::create($validated);

                }),

        ];
    }
}