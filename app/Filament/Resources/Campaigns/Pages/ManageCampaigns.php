<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Resources\Campaigns\CampaignResource;
use App\Models\Campaign;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCampaigns extends ManageRecords
{
    protected static string $resource =
        CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [

            CreateAction::make()

                ->label(
                    app()->getLocale() === 'en'
                        ? 'Create campaign'
                        : 'Créer une campagne'
                )

                ->icon('heroicon-o-plus')

                ->using(function (array $data): Campaign {

                    abort_unless(
                        CampaignResource::canCreate(),
                        403
                    );

                    $validated =
                        CampaignResource::validateCampaign(
                            $data
                        );

                    return Campaign::create([
                        ...$validated,
                        'created_by' => auth()->id(),
                        'status' => 'draft',
                    ]);

                }),

        ];
    }
}