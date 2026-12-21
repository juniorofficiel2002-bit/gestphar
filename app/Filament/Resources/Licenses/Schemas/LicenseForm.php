<?php

namespace App\Filament\Resources\Licenses\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LicenseForm
{
    private static function tr(
        string $fr,
        string $en
    ): string {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                // ============================================
                // INFORMATIONS DE LA LICENCE
                // ============================================

                Section::make(self::tr(
                    'Informations de la licence',
                    'License information'
                ))

                    ->description(self::tr(
                        'Les informations sensibles sont protégées. Utilisez les actions administratives pour gérer cette licence.',
                        'Sensitive information is protected. Use administrative actions to manage this license.'
                    ))

                    ->schema([

                        Select::make('order_id')

                            ->label(self::tr(
                                'Commande associée',
                                'Associated order'
                            ))

                            ->relationship(
                                'order',
                                'reference'
                            )

                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('license_key')

                            ->label(self::tr(
                                'Clé de licence',
                                'License key'
                            ))

                            ->disabled()
                            ->dehydrated(false)

                            ->helperText(self::tr(
                                'Utilisez l’action Régénérer la clé pour produire une nouvelle licence.',
                                'Use the Regenerate license key action to generate a new key.'
                            )),

                    ])

                    ->columns(2)
                    ->columnSpanFull(),

                // ============================================
                // STATION ET ACTIVATION
                // ============================================

                Section::make(self::tr(
                    'Station et activation',
                    'Workstation and activation'
                ))

                    ->schema([

                        TextInput::make('machine_id')

                            ->label(self::tr(
                                'Identifiant de la station',
                                'Workstation identifier'
                            ))

                            ->disabled()
                            ->dehydrated(false)

                            ->placeholder(self::tr(
                                'Aucune station associée',
                                'No associated workstation'
                            ))

                            ->helperText(self::tr(
                                'Le changement de station doit être effectué depuis les actions administratives.',
                                'Workstation transfers must be performed using administrative actions.'
                            )),

                        DateTimePicker::make('activated_at')

                            ->label(self::tr(
                                'Date d’activation',
                                'Activation date'
                            ))

                            ->disabled()
                            ->dehydrated(false)
                            ->seconds(false),

                    ])

                    ->columns(2)
                    ->columnSpanFull(),

                // ============================================
                // GESTION DES RÉINITIALISATIONS
                // ============================================

                Section::make(self::tr(
                    'Gestion des réinitialisations',
                    'Reset management'
                ))

                    ->description(self::tr(
                        'Configurez le nombre de réinitialisations autorisées pour le client.',
                        'Configure the number of resets allowed for the customer.'
                    ))

                    ->schema([

                        TextInput::make('reset_count')

                            ->label(self::tr(
                                'Réinitialisations effectuées',
                                'Completed resets'
                            ))

                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('max_resets')

                            ->label(self::tr(
                                'Maximum de réinitialisations',
                                'Maximum resets'
                            ))

                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(3)

                            ->helperText(self::tr(
                                'Nombre maximal de réinitialisations autorisées au client. La valeur 0 désactive les réinitialisations client.',
                                'Maximum number of resets allowed for the customer. A value of 0 disables customer resets.'
                            )),

                        DateTimePicker::make('last_reset_at')

                            ->label(self::tr(
                                'Dernière réinitialisation',
                                'Last reset'
                            ))

                            ->disabled()
                            ->dehydrated(false)
                            ->seconds(false),

                    ])

                    ->columns(3)
                    ->columnSpanFull(),

            ]);
    }
}