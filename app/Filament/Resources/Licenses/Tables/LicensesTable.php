<?php

namespace App\Filament\Resources\Licenses\Tables;

use App\Models\BlockedMachine;
use App\Models\License;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LicensesTable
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

                TextColumn::make('order.reference')
                    ->label(self::tr(
                        'Commande',
                        'Order'
                    ))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('order.email')
                    ->label(self::tr(
                        'Client',
                        'Customer'
                    ))
                    ->searchable(),

                TextColumn::make('license_key')
                    ->label(self::tr(
                        'Clé de licence',
                        'License key'
                    ))
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono'),

                TextColumn::make('order.status')
                    ->label(self::tr(
                        'Statut de la commande',
                        'Order status'
                    ))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'paid' => self::tr('Payée', 'Paid'),
                        'blocked' => self::tr('Bloquée', 'Blocked'),
                        'pending' => self::tr('En attente', 'Pending'),
                        'failed' => self::tr('Échouée', 'Failed'),
                        default => self::tr('Inconnu', 'Unknown'),
                    })
                    ->color(fn ($state) => match ($state) {
                        'paid' => 'success',
                        'blocked', 'failed' => 'danger',
                        'pending' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('expires_at')->label(self::tr('Expiration', 'Expiry'))->dateTime()->placeholder('—'),
                TextColumn::make('validity')->label(self::tr('Validité', 'Validity'))->state(fn (License $record) => $record->isExpired() ? self::tr('Expirée', 'Expired') : ($record->isActive() ? self::tr('Active', 'Active') : self::tr('Indisponible', 'Unavailable')))->badge()->color(fn (License $record) => $record->isActive() ? 'success' : 'danger'),

                TextColumn::make('station_status')
                    ->label(self::tr(
                        'État de la station',
                        'Workstation status'
                    ))
                    ->state(function (License $record): string {

                        if (blank($record->machine_id)) {
                            return 'unassigned';
                        }

                        $blocked = BlockedMachine::where(
                            'license_id',
                            $record->id
                        )
                            ->where('machine_id', $record->machine_id)
                            ->whereNull('unlocked_at')
                            ->exists();

                        return $blocked ? 'blocked' : 'active';
                    })
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'active' => self::tr('Associée', 'Assigned'),
                        'blocked' => self::tr('Bloquée', 'Blocked'),
                        default => self::tr('Non associée', 'Unassigned'),
                    })
                    ->color(fn ($state) => match ($state) {
                        'active' => 'success',
                        'blocked' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('machine_id')
                    ->label(self::tr(
                        'Identifiant station',
                        'Workstation ID'
                    ))
                    ->searchable()
                    ->limit(25)
                    ->placeholder(self::tr(
                        'Non associée',
                        'Unassigned'
                    ))
                    ->toggleable(),

                TextColumn::make('reset_count')
                    ->label(self::tr(
                        'Réinitialisations',
                        'Resets'
                    ))
                    ->numeric()
                    ->sortable(),

                TextColumn::make('max_resets')
                    ->label(self::tr(
                        'Maximum autorisé',
                        'Maximum allowed'
                    ))
                    ->numeric()
                    ->sortable(),

                TextColumn::make('last_reset_at')
                    ->label(self::tr(
                        'Dernière réinitialisation',
                        'Last reset'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('activated_at')
                    ->label(self::tr(
                        'Date d’activation',
                        'Activation date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label(self::tr(
                        'Date de création',
                        'Creation date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label(self::tr(
                        'Dernière modification',
                        'Last update'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])

            ->filters([

                SelectFilter::make('order_status')
                    ->label(self::tr(
                        'Statut de la commande',
                        'Order status'
                    ))
                    ->options([
                        'paid' => self::tr('Payée', 'Paid'),
                        'blocked' => self::tr('Bloquée', 'Blocked'),
                        'pending' => self::tr('En attente', 'Pending'),
                        'failed' => self::tr('Échouée', 'Failed'),
                    ])
                    ->query(function ($query, array $data) {

                        if (filled($data['value'] ?? null)) {

                            $query->whereHas(
                                'order',
                                fn ($orderQuery) => $orderQuery
                                    ->where('status', $data['value'])
                            );
                        }

                        return $query;
                    }),

            ])

            ->recordActions([

                ViewAction::make(),

                EditAction::make()
                    ->label(self::tr(
                        'Limite de réinitialisation',
                        'Reset limit'
                    )),

            ])

            ->toolbarActions([]);
    }
}