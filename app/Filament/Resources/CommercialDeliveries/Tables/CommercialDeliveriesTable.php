<?php

namespace App\Filament\Resources\CommercialDeliveries\Tables;

use App\Models\CommercialDelivery;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CommercialDeliveriesTable
{
    public static function statusLabel(
        ?string $status
    ): string {

        $english = app()->getLocale() === 'en';

        return match ($status) {

            'pending' =>
                $english ? 'Pending' : 'En attente',

            'processing' =>
                $english ? 'Processing' : 'En traitement',

            'partial' =>
                $english ? 'Partial' : 'Partielle',

            'completed' =>
                $english ? 'Completed' : 'Terminée',

            'retrying' =>
                $english ? 'Retrying' : 'Nouvelle tentative',

            'failed' =>
                $english ? 'Failed' : 'Échouée',

            'requires_review' =>
                $english ? 'Review required' : 'À vérifier',

            'skipped' =>
                $english ? 'Skipped' : 'Non applicable',

            default =>
                $english ? 'Unknown' : 'Inconnu',

        };
    }

    public static function statusColor(
        ?string $status
    ): string {

        return match ($status) {

            'completed' => 'success',

            'pending',
            'processing',
            'partial',
            'retrying' => 'warning',

            'failed',
            'requires_review' => 'danger',

            default => 'gray',

        };
    }

    public static function configure(
        Table $table
    ): Table {

        return $table

            ->defaultSort(
                'created_at',
                'desc'
            )

            ->columns([

                TextColumn::make('id')

                    ->label('ID')

                    ->sortable(),

                TextColumn::make('order.reference')

                    ->label('Commande')

                    ->searchable()

                    ->sortable(),

                TextColumn::make('status')

                    ->label('Livraison')

                    ->badge()

                    ->formatStateUsing(
                        fn ($state) =>
                            self::statusLabel($state)
                    )

                    ->color(
                        fn ($state) =>
                            self::statusColor($state)
                    )

                    ->sortable(),

                TextColumn::make('license_status')

                    ->label('Licence')

                    ->badge()

                    ->formatStateUsing(
                        fn ($state) =>
                            self::statusLabel($state)
                    )

                    ->color(
                        fn ($state) =>
                            self::statusColor($state)
                    ),

                TextColumn::make('loyalty_status')

                    ->label('Fidélité')

                    ->badge()

                    ->formatStateUsing(
                        fn ($state) =>
                            self::statusLabel($state)
                    )

                    ->color(
                        fn ($state) =>
                            self::statusColor($state)
                    ),

                TextColumn::make('notification_status')

                    ->label('Notification')

                    ->badge()

                    ->formatStateUsing(
                        fn ($state) =>
                            self::statusLabel($state)
                    )

                    ->color(
                        fn ($state) =>
                            self::statusColor($state)
                    ),

                TextColumn::make('attempts')

                    ->label('Tentatives')

                    ->numeric()

                    ->sortable(),

                IconColumn::make('requires_review')

                    ->label('Vérification')

                    ->boolean(),

                TextColumn::make('completed_at')

                    ->label('Terminée le')

                    ->dateTime('d/m/Y H:i')

                    ->placeholder('—')

                    ->sortable(),

                TextColumn::make('created_at')

                    ->label('Créée le')

                    ->dateTime('d/m/Y H:i')

                    ->sortable()

                    ->toggleable(),

            ])

            ->filters([

                SelectFilter::make('status')

                    ->label('État de livraison')

                    ->options(

                        collect(
                            CommercialDelivery::statuses()
                        )

                            ->mapWithKeys(
                                fn ($status) => [

                                    $status =>
                                        self::statusLabel(
                                            $status
                                        ),

                                ]
                            )

                            ->all()

                    ),

                TernaryFilter::make('requires_review')

                    ->label('Vérification nécessaire'),

            ])

            ->recordActions([

                ViewAction::make(),

            ])

            ->toolbarActions([])

            ->emptyStateHeading(
                'Aucune livraison commerciale'
            )

            ->emptyStateDescription(
                'Les livraisons enregistrées apparaîtront ici.'
            );
    }
}