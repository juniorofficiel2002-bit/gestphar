<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Mail\LicenseBlocked;
use App\Mail\LicenseUnblocked;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Mail;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),

            Action::make('marquerPayee')
                ->label('Marquer comme payée')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn ($record) => !$record->isPaid())
                ->action(function ($record) {
                    $record->update(['status' => 'paid']);
                    // L'observateur génère la licence automatiquement
                    Notification::make()->title('Commande marquée comme payée, licence générée')->success()->send();
                }),

            Action::make('bloquerLicence')
                ->label('Bloquer la licence')
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn ($record) => $record->license !== null && $record->license->is_active)
                ->action(function ($record) {
                    $record->license->update(['is_active' => false]);
                    Notification::make()->title('Licence bloquée')->success()->send();

                    if (Setting::get('notify_block', 'true') === 'true') {
                        try {
                            Mail::to($record->email)->send(new LicenseBlocked($record->license, 'Bloquée par l\'administrateur'));
                        } catch (\Exception $e) {
                            \Log::error('Erreur email block : ' . $e->getMessage());
                        }
                    }
                }),

            Action::make('debloquerLicence')
                ->label('Débloquer la licence')
                ->icon('heroicon-o-lock-open')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn ($record) => $record->license !== null && !$record->license->is_active)
                ->action(function ($record) {
                    $record->license->update(['is_active' => true]);
                    Notification::make()->title('Licence débloquée')->success()->send();

                    if (Setting::get('notify_unblock', 'true') === 'true') {
                        try {
                            Mail::to($record->email)->send(new LicenseUnblocked($record->license));
                        } catch (\Exception $e) {
                            \Log::error('Erreur email unblock : ' . $e->getMessage());
                        }
                    }
                }),

            Action::make('reinitialiserLicence')
                ->label('Réinitialiser la licence')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn ($record) => $record->license !== null)
                ->action(function ($record) {
                    $record->license->update([
                        'machine_id' => null,
                        'activated_at' => null,
                    ]);
                    Notification::make()->title('Licence réinitialisée')->success()->send();
                }),
        ];
    }
}