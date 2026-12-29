<?php
namespace App\Filament\Resources\Orders\Pages;
use App\Filament\Resources\Orders\OrderResource;
use App\Services\ExternalOrderService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;
    protected function handleRecordCreation(array $data): Model
    {
        return app(ExternalOrderService::class)->create($data);
    }
    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('view', ['record' => $this->record]);
    }
}
