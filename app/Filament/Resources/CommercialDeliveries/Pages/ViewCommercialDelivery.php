<?php

namespace App\Filament\Resources\CommercialDeliveries\Pages;

use App\Filament\Resources\CommercialDeliveries\CommercialDeliveryResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\CommercialDelivery;
use App\Services\CommercialDeliveryService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Log;
use Throwable;

class ViewCommercialDelivery extends ViewRecord
{
    protected static string $resource =
        CommercialDeliveryResource::class;

    protected function getHeaderActions(): array
    {
        return [

            // ====================================
            // CONSULTER LA COMMANDE
            // ====================================

            Action::make('viewOrder')

                ->label('Consulter la commande')

                ->icon('heroicon-o-shopping-bag')

                ->color('gray')

                ->visible(

                    fn (CommercialDelivery $record): bool =>

                        $record->order !== null

                        && OrderResource::canView(
                            $record->order
                        )

                )

                ->url(

                    fn (CommercialDelivery $record): string =>

                        OrderResource::getUrl(

                            'view',

                            [
                                'record' =>
                                    $record->order_id,
                            ]

                        )

                ),

            // ====================================
            // REPRENDRE UNE LIVRAISON ADMISSIBLE
            // ====================================

            Action::make('resumeDelivery')

                ->label('Reprendre la livraison')

                ->icon('heroicon-o-arrow-path')

                ->color('warning')

                ->requiresConfirmation()

                ->modalHeading(
                    'Reprendre la livraison commerciale'
                )

                ->modalDescription(
                    'Cette opération traite uniquement les éléments commerciaux admissibles. Aucun nouveau prélèvement ne sera effectué.'
                )

                ->visible(

                    fn (CommercialDelivery $record): bool =>

                        CommercialDeliveryResource::canAccess()

                        && $record->canRetry()

                        && app(
                            CommercialDeliveryService::class
                        )->enabled()

                )

                ->action(function (
                    CommercialDelivery $record
                ): void {

                    abort_unless(

                        CommercialDeliveryResource::canAccess(),

                        403

                    );

                    try {

                        $record->refresh();

                        if (!$record->canRetry()) {

                            Notification::make()

                                ->title(
                                    'Cette livraison ne peut pas être reprise.'
                                )

                                ->warning()

                                ->send();

                            return;
                        }

                        $order = $record->order()
                            ->firstOrFail();

                        $service = app(
                            CommercialDeliveryService::class
                        );

                        $delivery = $service
                            ->processManually($order);

                        $record->refresh();

                        if ($delivery->isCompleted()) {

                            Notification::make()

                                ->title(
                                    'Livraison commerciale terminée.'
                                )

                                ->success()

                                ->send();

                        } elseif ($delivery->needsReview()) {

                            Notification::make()

                                ->title(
                                    'Une vérification administrative est nécessaire.'
                                )

                                ->warning()

                                ->send();

                        } else {

                            Notification::make()

                                ->title(
                                    'Livraison non finalisée.'
                                )

                                ->warning()

                                ->send();
                        }

                    } catch (Throwable $exception) {

                        Log::warning(

                            'GESTPHAR: administrative delivery recovery failed.',

                            [

                                'delivery_id' =>
                                    $record->getKey(),

                                'exception' =>
                                    get_class($exception),

                            ]

                        );

                        Notification::make()

                            ->title(
                                'La reprise de la livraison a échoué.'
                            )

                            ->danger()

                            ->send();
                    }

                }),

        ];
    }
}