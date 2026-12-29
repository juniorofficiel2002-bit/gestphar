<?php

namespace App\Filament\Resources\Orders\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('reference')
                    ->label('Référence')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Utilisateur')
                    ->searchable()
                    ->placeholder('Client invité'),

                TextColumn::make('email')
                    ->label('Adresse e-mail')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('phone')
                    ->label('Téléphone')
                    ->formatStateUsing(
                        fn ($record) => $record->maskedPhone()
                    ),

                TextColumn::make('amount')
                    ->label('Montant')
                    ->sortable()
                    ->formatStateUsing(
                        fn ($state) => number_format(
                            (float) $state,
                            2,
                            ',',
                            ' '
                        )
                    ),

                TextColumn::make('currency')
                    ->label('Devise')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => match ($state) {
                            'pending' => 'En attente',
                            'paid' => 'Payée',
                            'failed' => 'Échouée',
                            'cancelled' => 'Annulée',
                            'expired' => 'Expirée',
                            'blocked' => 'Bloquée',
                            'requires_review' => 'À vérifier',
                            default => 'Inconnu',
                        }
                    )
                    ->color(
                        fn (string $state): string => match ($state) {
                            'paid' => 'success',
                            'pending' => 'warning',
                            'failed', 'blocked' => 'danger',
                            'requires_review' => 'warning',
                            default => 'gray',
                        }
                    ),

                TextColumn::make('confirmation_source')
                    ->label('Confirmation')
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) => match ($state) {
                            'manual' => 'Administration',
                            'simplypaye' => 'SimplyPaye',
                            default => 'Non enregistrée',
                        }
                    )
                    ->placeholder('-'),

                TextColumn::make('confirmed_at')
                    ->label('Confirmée le')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Créée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'pending' => 'En attente',
                        'paid' => 'Payée',
                        'failed' => 'Échouée',
                        'cancelled' => 'Annulée',
                        'expired' => 'Expirée',
                        'blocked' => 'Bloquée',
                        'requires_review' => 'À vérifier',
                    ]),

                SelectFilter::make('currency')
                    ->label('Devise')
                    ->options([
                        'CDF' => 'Franc congolais',
                        'USD' => 'Dollar américain',
                    ]),

            ])

            ->recordActions([
                ViewAction::make(),
            ])

            ->toolbarActions([])

            ->paginationPageOptions([
                10,
                25,
                50,
            ])

            ->defaultPaginationPageOption(25);
    }
}