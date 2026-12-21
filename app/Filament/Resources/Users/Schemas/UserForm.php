<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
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

                    TextInput::make('name')
                        ->label(self::tr('Nom', 'Name'))
                        ->required()
                        ->maxLength(255),

                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit'),

                    TextInput::make('phone')
                        ->label(self::tr(
                            'Téléphone',
                            'Phone'
                        ))
                        ->tel()
                        ->maxLength(20),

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

                    TextInput::make('password')
                        ->label(self::tr(
                            'Mot de passe',
                            'Password'
                        ))
                        ->password()
                        ->revealable()
                        ->minLength(12)
                        ->maxLength(255)
                        ->requiredOn('create')
                        ->visibleOn('create')
                        ->dehydrated(
                            fn ($state) => filled($state)
                        ),

                    Toggle::make('is_admin')
                        ->label(self::tr(
                            'Administrateur',
                            'Administrator'
                        ))
                        ->disabled()
                        ->dehydrated(false)
                        ->default(false),

                    Placeholder::make('security_status')
                        ->label(self::tr(
                            'Double authentification',
                            'Two-factor authentication'
                        ))
                        ->content(fn (?User $record) =>
                            $record?->hasTwoFactorEnabled()
                                ? self::tr(
                                    'Activée',
                                    'Enabled'
                                )
                                : self::tr(
                                    'Non activée',
                                    'Not enabled'
                                )
                        ),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(
                self::tr(
                    'Préférences',
                    'Preferences'
                )
            )
                ->schema([

                    Select::make('locale')
                        ->label(self::tr(
                            'Langue',
                            'Language'
                        ))
                        ->options([
                            'fr' => 'Français',
                            'en' => 'English',
                        ])
                        ->required()
                        ->default('fr'),

                    Select::make('theme')
                        ->label(self::tr(
                            'Apparence',
                            'Appearance'
                        ))
                        ->options([
                            'light' => self::tr(
                                'Clair',
                                'Light'
                            ),
                            'dark' => self::tr(
                                'Sombre',
                                'Dark'
                            ),
                        ])
                        ->required()
                        ->default('light'),

                    Toggle::make('notifications_updates')
                        ->label(self::tr(
                            'Notifications des mises à jour',
                            'Update notifications'
                        ))
                        ->default(true),

                ])
                ->columns(2)
                ->columnSpanFull(),

        ]);
    }
}