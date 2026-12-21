<?php

namespace App\Filament\Resources\LoyaltyAccounts\Pages;

use App\Filament\Resources\LoyaltyAccounts\LoyaltyAccountResource;
use Filament\Resources\Pages\ManageRecords;

class ManageLoyaltyAccounts extends ManageRecords
{
    protected static string $resource =
        LoyaltyAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}