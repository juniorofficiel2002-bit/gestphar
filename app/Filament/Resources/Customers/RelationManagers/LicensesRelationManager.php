<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\License;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LicensesRelationManager extends RelationManager
{
    protected static string $relationship = 'licenses';

    // ============================================
    // TRADUCTIONS
    // ============================================

    private static function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public static function getTitle(
        Model $ownerRecord,
        string $pageClass
    ): string {

        return self::tr(
            'Licences du client',
            'Customer licenses'
        );
    }

    // ============================================
    // SECURITE ADMINISTRATIVE
    // ============================================

    public static function canViewForRecord(
        Model $ownerRecord,
        string $pageClass
    ): bool {

        return auth()->check()

            && (bool) auth()->user()->is_admin

            && $ownerRecord instanceof User

            && !$ownerRecord->is_admin;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    // ============================================
    // STATUT DES LICENCES
    // ============================================

    private static function statusLabel(
        ?string $status
    ): string {

        return match ($status) {

            'paid' => self::tr(
                'Active',
                'Active'
            ),

            'blocked' => self::tr(
                'Bloquée',
                'Blocked'
            ),

            'pending' => self::tr(
                'En attente',
                'Pending'
            ),

            'failed' => self::tr(
                'Paiement échoué',
                'Payment failed'
            ),

            default => self::tr(
                'Inconnue',
                'Unknown'
            ),

        };
    }

    private static function statusColor(
        ?string $status
    ): string {

        return match ($status) {

            'paid' => 'success',

            'blocked', 'failed' => 'danger',

            'pending' => 'warning',

            default => 'gray',

        };
    }

    // ============================================
    // TABLEAU DES LICENCES
    // ============================================

    public function table(Table $table): Table
    {
        return $table

            ->recordTitleAttribute('id')

            ->modifyQueryUsing(
                fn (Builder $query): Builder =>
                    $query
                        ->with('order')
                        ->withCount([

                            'installations',

                            'blockedMachines',

                            'activeBlockedMachines',

                            'resetLogs',

                        ])
            )

            ->defaultSort('licenses.created_at', 'desc')

            ->columns([

                // ====================================
                // IDENTIFICATION
                // ====================================

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('order.reference')
                    ->label(self::tr(
                        'Commande associée',
                        'Associated order'
                    ))
                    ->searchable()
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('license_reference')
                    ->label(self::tr(
                        'Licence masquée',
                        'Masked license'
                    ))
                    ->state(function (License $record): string {

                        $key = (string) $record->license_key;

                        if (mb_strlen($key) <= 4) {
                            return '••••';
                        }

                        return '••••-••••-'
                            . mb_substr($key, -4);

                    }),

                // ====================================
                // STATUT COMMERCIAL
                // ====================================

                TextColumn::make('order.status')
                    ->label(self::tr(
                        'Statut',
                        'Status'
                    ))
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) =>
                            self::statusLabel($state)
                    )
                    ->color(
                        fn ($state) =>
                            self::statusColor($state)
                    ),

                // ====================================
                // ACTIVATION
                // ====================================

                IconColumn::make('is_activated')
                    ->label(self::tr(
                        'Activée',
                        'Activated'
                    ))
                    ->state(
                        fn (License $record): bool =>
                            $record->isActivated()
                    )
                    ->boolean(),

                TextColumn::make('activated_at')
                    ->label(self::tr(
                        'Date d’activation',
                        'Activation date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),

                IconColumn::make('has_machine')
                    ->label(self::tr(
                        'Machine associée',
                        'Associated machine'
                    ))
                    ->state(
                        fn (License $record): bool =>
                            $record->hasMachine()
                    )
                    ->boolean(),

                // ====================================
                // REINITIALISATIONS
                // ====================================

                TextColumn::make('reset_count')
                    ->label(self::tr(
                        'Réinitialisations utilisées',
                        'Used resets'
                    ))
                    ->numeric()
                    ->sortable(),

                TextColumn::make('max_resets')
                    ->label(self::tr(
                        'Limite autorisée',
                        'Maximum resets'
                    ))
                    ->numeric()
                    ->toggleable(),

                TextColumn::make('remaining_resets')
                    ->label(self::tr(
                        'Réinitialisations restantes',
                        'Remaining resets'
                    ))
                    ->state(
                        fn (License $record): int =>
                            $record->remainingResets()
                    )
                    ->numeric()
                    ->badge()
                    ->color(
                        fn ($state) =>
                            (int) $state > 0
                                ? 'success'
                                : 'danger'
                    ),

                TextColumn::make('last_reset_at')
                    ->label(self::tr(
                        'Dernière réinitialisation',
                        'Last reset'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),

                // ====================================
                // STATIONS BLOQUEES
                // ====================================

                TextColumn::make(
                    'active_blocked_machines_count'
                )
                    ->label(self::tr(
                        'Stations bloquées',
                        'Blocked workstations'
                    ))
                    ->numeric()
                    ->badge()
                    ->color(
                        fn ($state) =>
                            (int) $state > 0
                                ? 'danger'
                                : 'gray'
                    )
                    ->sortable(),

                TextColumn::make('blocked_machines_count')
                    ->label(self::tr(
                        'Historique des blocages',
                        'Blocking history'
                    ))
                    ->numeric()
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // INSTALLATIONS
                // ====================================

                TextColumn::make('installations_count')
                    ->label(self::tr(
                        'Installations',
                        'Installations'
                    ))
                    ->numeric()
                    ->badge()
                    ->color('info')
                    ->sortable(),

                // ====================================
                // MISES A JOUR
                // ====================================

                TextColumn::make('order.updates_expires_at')
                    ->label(self::tr(
                        'Expiration des mises à jour',
                        'Updates expiration'
                    ))
                    ->dateTime('d/m/Y')
                    ->placeholder('—')
                    ->color(
                        fn (License $record) =>
                            $record->order?->updates_expires_at
                                ? (
                                    $record->order
                                        ->updates_expires_at
                                        ->isPast()
                                            ? 'danger'
                                            : 'success'
                                )
                                : 'gray'
                    )
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label(self::tr(
                        'Date de création',
                        'Creation date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                SelectFilter::make('license_status')
                    ->label(self::tr(
                        'Statut de la licence',
                        'License status'
                    ))
                    ->options([

                        'paid' => self::tr(
                            'Active',
                            'Active'
                        ),

                        'blocked' => self::tr(
                            'Bloquée',
                            'Blocked'
                        ),

                        'pending' => self::tr(
                            'En attente',
                            'Pending'
                        ),

                        'failed' => self::tr(
                            'Échouée',
                            'Failed'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        $status = $data['value'] ?? null;

                        if (!in_array(
                            $status,
                            ['paid', 'blocked', 'pending', 'failed'],
                            true
                        )) {
                            return $query;
                        }

                        return $query->whereHas(
                            'order',
                            fn (Builder $orderQuery) =>
                                $orderQuery->where(
                                    'status',
                                    $status
                                )
                        );

                    }),

                SelectFilter::make('activation_status')
                    ->label(self::tr(
                        'Activation',
                        'Activation'
                    ))
                    ->options([

                        'activated' => self::tr(
                            'Activées',
                            'Activated'
                        ),

                        'not_activated' => self::tr(
                            'Non activées',
                            'Not activated'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'activated' =>
                                $query->whereNotNull(
                                    'licenses.activated_at'
                                ),

                            'not_activated' =>
                                $query->whereNull(
                                    'licenses.activated_at'
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('machine_status')
                    ->label(self::tr(
                        'Machine associée',
                        'Associated machine'
                    ))
                    ->options([

                        'associated' => self::tr(
                            'Avec machine',
                            'With machine'
                        ),

                        'not_associated' => self::tr(
                            'Sans machine',
                            'Without machine'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'associated' =>
                                $query
                                    ->whereNotNull(
                                        'licenses.machine_id'
                                    )
                                    ->where(
                                        'licenses.machine_id',
                                        '!=',
                                        ''
                                    ),

                            'not_associated' =>
                                $query->where(
                                    function (Builder $query) {

                                        $query
                                            ->whereNull(
                                                'licenses.machine_id'
                                            )
                                            ->orWhere(
                                                'licenses.machine_id',
                                                ''
                                            );

                                    }
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('blocked_machine_status')
                    ->label(self::tr(
                        'Stations bloquées',
                        'Blocked workstations'
                    ))
                    ->options([

                        'blocked' => self::tr(
                            'Avec blocage actif',
                            'With active blocking'
                        ),

                        'not_blocked' => self::tr(
                            'Sans blocage actif',
                            'Without active blocking'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'blocked' =>
                                $query->whereHas(
                                    'activeBlockedMachines'
                                ),

                            'not_blocked' =>
                                $query->whereDoesntHave(
                                    'activeBlockedMachines'
                                ),

                            default => $query,

                        };

                    }),

            ])

            // ========================================
            // CONSULTATION UNIQUEMENT
            // ========================================

            ->headerActions([])

            ->recordActions([])

            ->toolbarActions([])

            ->paginated([10, 25, 50, 100])

            ->defaultPaginationPageOption(10)

            ->emptyStateHeading(
                self::tr(
                    'Aucune licence',
                    'No licenses'
                )
            )

            ->emptyStateDescription(
                self::tr(
                    'Ce client ne possède encore aucune licence.',
                    'This customer has no licenses yet.'
                )
            )

            ->emptyStateIcon('heroicon-o-key');
    }
}