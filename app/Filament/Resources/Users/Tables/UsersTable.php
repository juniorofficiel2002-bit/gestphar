<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    private static function tr(
        string $fr,
        string $en
    ): string {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public static function configure(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('name')
                    ->label(self::tr('Nom', 'Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),

                TextColumn::make('phone')
                    ->label(self::tr(
                        'Téléphone',
                        'Phone'
                    ))
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('is_admin')
                    ->label(self::tr(
                        'Rôle',
                        'Role'
                    ))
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

                IconColumn::make('email_verified')
                    ->label(self::tr(
                        'Email vérifié',
                        'Verified email'
                    ))
                    ->state(fn (User $record) =>
                        $record->email_verified_at !== null
                    )
                    ->boolean(),

                IconColumn::make('two_factor_enabled')
                    ->label('2FA')
                    ->state(fn (User $record) =>
                        $record->hasTwoFactorEnabled()
                    )
                    ->boolean(),

                TextColumn::make('locale')
                    ->label(self::tr(
                        'Langue',
                        'Language'
                    ))
                    ->badge(),

                TextColumn::make('theme')
                    ->label(self::tr(
                        'Apparence',
                        'Appearance'
                    ))
                    ->toggleable(),

                IconColumn::make('notifications_updates')
                    ->label(self::tr(
                        'Notifications',
                        'Notifications'
                    ))
                    ->boolean()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label(self::tr(
                        'Inscription',
                        'Registration'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('is_admin')
                    ->label(self::tr('Rôle', 'Role'))
                    ->options([
                        '0' => self::tr(
                            'Clients',
                            'Customers'
                        ),
                        '1' => self::tr(
                            'Administrateurs',
                            'Administrators'
                        ),
                    ]),

            ])

            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])

            ->toolbarActions([]);
    }
}