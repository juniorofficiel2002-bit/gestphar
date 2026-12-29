<?php

namespace App\Filament\Resources\CommercialDeliveries\Pages;

use App\Filament\Resources\CommercialDeliveries\CommercialDeliveryResource;
use Filament\Resources\Pages\ListRecords;

class ListCommercialDeliveries extends ListRecords
{
    protected static string $resource =
        CommercialDeliveryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}