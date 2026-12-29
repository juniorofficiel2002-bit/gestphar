<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected static string $resource =
        CustomerResource::class;

    public function getTitle(): string
    {
        return app()->getLocale() === 'en'
            ? 'Customer directory'
            : 'Annuaire des clients';
    }

    public function getSubheading(): ?string
    {
        return app()->getLocale() === 'en'

            ? 'Centralized management of customers, purchases, licenses and technical activity.'

            : 'Gestion centralisée des clients, achats, licences et activités techniques.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}