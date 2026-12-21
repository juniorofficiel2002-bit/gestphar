<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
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
        return $schema->components([

            Section::make(
                self::tr(
                    'Informations personnelles',
                    'Personal information'
                )
            )
                ->schema([

                    TextEntry::make('name')
                        ->label(self::tr('Nom', 'Name')),

                    TextEntry::make('email')
                        ->label('Email'),

                    TextEntry::make('phone')
                        ->label(self::tr('Téléphone', 'Phone'))
                        ->placeholder('—'),

                    TextEntry::make('created_at')
                        ->label(self::tr(
                            'Date d’inscription',
                            'Registration date'
                        ))
                        ->dateTime('d/m/Y H:i'),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(
                self::tr(
                    'Sécurité du compte',
                    'Account security'
                )
            )
                ->schema([

                    TextEntry::make('is_admin')
                        ->label(self::tr('Rôle', 'Role'))
                        ->badge()
                        ->formatStateUsing(fn ($state) =>
                            $state
                                ? self::tr(
                                    'Administrateur',
                                    'Administrator'
                                )
                                : self::tr(
                                    'Client',
                                    'Customer'
                                )
                        )
                        ->color(fn ($state) =>
                            $state ? 'warning' : 'success'
                        ),

                    IconEntry::make('email_verified')
                        ->label(self::tr(
                            'Email vérifié',
                            'Verified email'
                        ))
                        ->state(fn (User $record) =>
                            $record->email_verified_at !== null
                        )
                        ->boolean(),

                    IconEntry::make('two_factor_enabled')
                        ->label(self::tr(
                            'Double authentification',
                            'Two-factor authentication'
                        ))
                        ->state(fn (User $record) =>
                            $record->hasTwoFactorEnabled()
                        )
                        ->boolean(),

                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make(
                self::tr('Préférences', 'Preferences')
            )
                ->schema([

                    TextEntry::make('locale')
                        ->label(self::tr('Langue', 'Language'))
                        ->formatStateUsing(fn ($state) =>
                            $state === 'en'
                                ? 'English'
                                : 'Français'
                        ),

                    TextEntry::make('theme')
                        ->label(self::tr(
                            'Apparence',
                            'Appearance'
                        ))
                        ->formatStateUsing(fn ($state) =>
                            $state === 'dark'
                                ? self::tr('Sombre', 'Dark')
                                : self::tr('Clair', 'Light')
                        ),

                    IconEntry::make('notifications_updates')
                        ->label(self::tr(
                            'Notifications',
                            'Notifications'
                        ))
                        ->boolean(),

                ])
                ->columns(3)
                ->columnSpanFull(),

        ]);
    }
}