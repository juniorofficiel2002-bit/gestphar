<?php

namespace App\Filament\Resources\CommercialDeliveries\Schemas;

use App\Filament\Resources\CommercialDeliveries\Tables\CommercialDeliveriesTable;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CommercialDeliveryInfolist
{
    public static function configure(
        Schema $schema
    ): Schema {

        return $schema->components([

            // ====================================
            // INFORMATIONS GENERALES
            // ====================================

            Section::make(
                'Informations générales'
            )

                ->schema([

                    TextEntry::make('id')

                        ->label('Identifiant'),

                    TextEntry::make('order.reference')

                        ->label('Commande'),

                    TextEntry::make('status')

                        ->label('État de livraison')

                        ->badge()

                        ->formatStateUsing(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusLabel($state)
                        )

                        ->color(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusColor($state)
                        ),

                    IconEntry::make('requires_review')

                        ->label('Vérification nécessaire')

                        ->boolean(),

                ])

                ->columns(2)

                ->columnSpanFull(),

            // ====================================
            // LICENCE
            // ====================================

            Section::make('Licence')

                ->schema([

                    TextEntry::make('license_status')

                        ->label('État')

                        ->badge()

                        ->formatStateUsing(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusLabel($state)
                        )

                        ->color(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusColor($state)
                        ),

                    TextEntry::make('license_completed_at')

                        ->label('Date de traitement')

                        ->dateTime('d/m/Y H:i:s')

                        ->placeholder('Non disponible'),

                ])

                ->columns(2)

                ->columnSpanFull(),

            // ====================================
            // FIDELITE
            // ====================================

            Section::make('Programme de fidélité')

                ->schema([

                    TextEntry::make('loyalty_status')

                        ->label('État')

                        ->badge()

                        ->formatStateUsing(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusLabel($state)
                        )

                        ->color(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusColor($state)
                        ),

                    TextEntry::make('loyalty_completed_at')

                        ->label('Date de traitement')

                        ->dateTime('d/m/Y H:i:s')

                        ->placeholder('Non disponible'),

                ])

                ->columns(2)

                ->columnSpanFull(),

            // ====================================
            // NOTIFICATION
            // ====================================

            Section::make('Notification commerciale')

                ->description(
                    'Une notification enregistrée ne signifie pas nécessairement que le client a reçu son e-mail.'
                )

                ->schema([

                    TextEntry::make('notification_status')

                        ->label('État')

                        ->badge()

                        ->formatStateUsing(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusLabel($state)
                        )

                        ->color(
                            fn ($state) =>
                                CommercialDeliveriesTable
                                    ::statusColor($state)
                        ),

                    TextEntry::make(
                        'notification_registered_at'
                    )

                        ->label('Date d’enregistrement')

                        ->dateTime('d/m/Y H:i:s')

                        ->placeholder('Non disponible'),

                ])

                ->columns(2)

                ->columnSpanFull(),

            // ====================================
            // MAINTENANCE
            // ====================================

            Section::make('Maintenance et récupération')

                ->schema([

                    TextEntry::make('attempts')

                        ->label('Tentatives effectuées'),

                    TextEntry::make('max_attempts')

                        ->label('Tentatives maximales'),

                    TextEntry::make('last_attempt_at')

                        ->label('Dernière tentative')

                        ->dateTime('d/m/Y H:i:s')

                        ->placeholder('Aucune'),

                    TextEntry::make('next_attempt_at')

                        ->label('Prochaine tentative')

                        ->dateTime('d/m/Y H:i:s')

                        ->placeholder('Non programmée'),

                    TextEntry::make('processing_started_at')

                        ->label('Début du traitement')

                        ->dateTime('d/m/Y H:i:s')

                        ->placeholder('Non disponible'),

                    TextEntry::make('last_error_code')

                        ->label('Code incident')

                        ->placeholder('Aucun incident'),

                ])

                ->columns(2)

                ->columnSpanFull(),

            // ====================================
            // HISTORIQUE
            // ====================================

            Section::make('Historique')

                ->schema([

                    TextEntry::make('created_at')

                        ->label('Créée le')

                        ->dateTime('d/m/Y H:i:s'),

                    TextEntry::make('updated_at')

                        ->label('Dernière modification')

                        ->dateTime('d/m/Y H:i:s'),

                    TextEntry::make('completed_at')

                        ->label('Terminée le')

                        ->dateTime('d/m/Y H:i:s')

                        ->placeholder('Non terminée'),

                ])

                ->columns(3)

                ->columnSpanFull(),

        ]);
    }
}