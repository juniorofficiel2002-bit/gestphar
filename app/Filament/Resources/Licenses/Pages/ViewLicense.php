<?php

namespace App\Filament\Resources\Licenses\Pages;

use App\Filament\Resources\Licenses\LicenseResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewLicense extends ViewRecord
{
    protected static string $resource = LicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),

            Action::make('reinitialiserMachine')
                ->label('Réinitialiser la machine')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function ($record) {
                    $record->update([
                        'machine_id' => null,
                        'activated_at' => null,
                    ]);
                    Notification::make()->title('Machine réinitialisée')->success()->send();
                }),

            Action::make('revoquer')
                ->label('Révoquer la licence')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function ($record) {
                    $record->order->update(['status' => 'blocked']);
                    Notification::make()->title('Licence révoquée')->success()->send();
                }),
        ];
    }
}