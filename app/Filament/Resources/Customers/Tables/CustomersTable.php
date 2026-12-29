<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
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

                // ====================================
                // IDENTITE
                // ====================================

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('name')
                    ->label(self::tr(
                        'Client',
                        'Customer'
                    ))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->label(self::tr(
                        'Téléphone',
                        'Phone'
                    ))
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(),

                // ====================================
                // CLASSIFICATION COMMERCIALE
                // ====================================

                TextColumn::make('customer_type')
                    ->label(self::tr(
                        'Type de client',
                        'Customer type'
                    ))
                    ->state(fn (User $record) =>
                        $record->paid_orders_count > 0
                            ? self::tr(
                                'Client acheteur',
                                'Purchasing customer'
                            )
                            : self::tr(
                                'Prospect',
                                'Prospect'
                            )
                    )
                    ->badge()
                    ->color(fn (User $record) =>
                        $record->paid_orders_count > 0
                            ? 'success'
                            : 'info'
                    ),

                // ====================================
                // COMMANDES
                // ====================================

                TextColumn::make('orders_count')
                    ->label(self::tr(
                        'Commandes',
                        'Orders'
                    ))
                    ->numeric()
                    ->sortable(),

                TextColumn::make('paid_orders_count')
                    ->label(self::tr(
                        'Achats',
                        'Purchases'
                    ))
                    ->numeric()
                    ->badge()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('pending_orders_count')
                    ->label(self::tr(
                        'En attente',
                        'Pending'
                    ))
                    ->numeric()
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // LICENCES
                // ====================================

                TextColumn::make('licenses_count')
                    ->label(self::tr(
                        'Licences',
                        'Licenses'
                    ))
                    ->numeric()
                    ->sortable(),

                TextColumn::make('active_licenses_count')
                    ->label(self::tr(
                        'Licences actives',
                        'Active licenses'
                    ))
                    ->numeric()
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('blocked_licenses_count')
                    ->label(self::tr(
                        'Licences bloquées',
                        'Blocked licenses'
                    ))
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) =>
                        (int) $state > 0
                            ? 'danger'
                            : 'gray'
                    )
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // INCIDENTS TECHNIQUES
                // ====================================

                TextColumn::make(
                    'unresolved_application_errors_count'
                )
                    ->label(self::tr(
                        'Incidents ouverts',
                        'Unresolved incidents'
                    ))
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) =>
                        (int) $state > 0
                            ? 'warning'
                            : 'success'
                    )
                    ->sortable(),

                TextColumn::make(
                    'critical_application_errors_count'
                )
                    ->label(self::tr(
                        'Incidents critiques',
                        'Critical incidents'
                    ))
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) =>
                        (int) $state > 0
                            ? 'danger'
                            : 'gray'
                    )
                    ->sortable()
                    ->toggleable(),

                // ====================================
                // ASSISTANCE
                // ====================================

                TextColumn::make(
                    'open_support_conversations_count'
                )
                    ->label(self::tr(
                        'Assistance ouverte',
                        'Open support'
                    ))
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) =>
                        (int) $state > 0
                            ? 'warning'
                            : 'gray'
                    )
                    ->sortable()
                    ->toggleable(),

                // ====================================
                // FIDELITE
                // ====================================

                TextColumn::make('loyalty_points')
                    ->label(self::tr(
                        'Points fidélité',
                        'Loyalty points'
                    ))
                    ->state(fn (User $record) =>
                        $record->loyaltyPoints()
                    )
                    ->numeric()
                    ->badge()
                    ->color('info')
                    ->toggleable(),

                TextColumn::make('loyalty_level')
                    ->label(self::tr(
                        'Niveau',
                        'Tier'
                    ))
                    ->state(fn (User $record) =>
                        $record->loyaltyLevel()
                    )
                    ->formatStateUsing(fn ($state) =>
                        match ($state) {

                            'bronze' => 'Bronze',

                            'silver' => self::tr(
                                'Argent',
                                'Silver'
                            ),

                            'gold' => self::tr(
                                'Or',
                                'Gold'
                            ),

                            'platinum' => self::tr(
                                'Platine',
                                'Platinum'
                            ),

                            default => $state,

                        }
                    )
                    ->badge()
                    ->color(fn ($state) =>
                        match ($state) {

                            'bronze' => 'warning',

                            'silver' => 'gray',

                            'gold' => 'success',

                            'platinum' => 'info',

                            default => 'gray',

                        }
                    )
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // SECURITE
                // ====================================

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
                    ->boolean()
                    ->toggleable(),

                TextColumn::make(
                    'unusual_login_histories_count'
                )
                    ->label(self::tr(
                        'Connexions inhabituelles',
                        'Unusual logins'
                    ))
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) =>
                        (int) $state > 0
                            ? 'danger'
                            : 'gray'
                    )
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // COMMUNICATION
                // ====================================

                IconColumn::make('marketing_consent')
                    ->label(self::tr(
                        'Consentement marketing',
                        'Marketing consent'
                    ))
                    ->state(fn (User $record) =>
                        $record->hasMarketingConsent()
                    )
                    ->boolean()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('locale')
                    ->label(self::tr(
                        'Langue',
                        'Language'
                    ))
                    ->formatStateUsing(fn ($state) =>
                        $state === 'en'
                            ? 'English'
                            : 'Français'
                    )
                    ->badge()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // ACTIVITE
                // ====================================

                TextColumn::make(
                    'latestLogin.logged_in_at'
                )
                    ->label(self::tr(
                        'Dernière connexion',
                        'Last login'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make(
                    'latestPaidOrder.created_at'
                )
                    ->label(self::tr(
                        'Dernière commande payée',
                        'Last paid order'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('created_at')
                    ->label(self::tr(
                        'Inscription',
                        'Registration'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

            ])

            // ========================================
            // FILTRES AVANCES
            // ========================================

            ->filters([

                SelectFilter::make('customer_type')
                    ->label(self::tr(
                        'Type de client',
                        'Customer type'
                    ))
                    ->options([

                        'customer' => self::tr(
                            'Clients acheteurs',
                            'Purchasing customers'
                        ),

                        'prospect' => self::tr(
                            'Prospects',
                            'Prospects'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'customer' =>
                                $query->whereHas(
                                    'paidOrders'
                                ),

                            'prospect' =>
                                $query->whereDoesntHave(
                                    'paidOrders'
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('email_status')
                    ->label(self::tr(
                        'Vérification email',
                        'Email verification'
                    ))
                    ->options([

                        'verified' => self::tr(
                            'Vérifié',
                            'Verified'
                        ),

                        'unverified' => self::tr(
                            'Non vérifié',
                            'Unverified'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'verified' =>
                                $query->whereNotNull(
                                    'email_verified_at'
                                ),

                            'unverified' =>
                                $query->whereNull(
                                    'email_verified_at'
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('license_status')
                    ->label(self::tr(
                        'Situation des licences',
                        'License status'
                    ))
                    ->options([

                        'active' => self::tr(
                            'Licence active',
                            'Active license'
                        ),

                        'blocked' => self::tr(
                            'Licence bloquée',
                            'Blocked license'
                        ),

                        'none' => self::tr(
                            'Sans licence',
                            'No license'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'active' =>
                                $query->whereHas(
                                    'activeLicenses'
                                ),

                            'blocked' =>
                                $query->whereHas(
                                    'blockedLicenses'
                                ),

                            'none' =>
                                $query->whereDoesntHave(
                                    'licenses'
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('incident_status')
                    ->label(self::tr(
                        'Incidents techniques',
                        'Technical incidents'
                    ))
                    ->options([

                        'unresolved' => self::tr(
                            'Incidents non résolus',
                            'Unresolved incidents'
                        ),

                        'critical' => self::tr(
                            'Incidents critiques',
                            'Critical incidents'
                        ),

                        'none' => self::tr(
                            'Aucun incident non résolu',
                            'No unresolved incidents'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'unresolved' =>
                                $query->whereHas(
                                    'unresolvedApplicationErrors'
                                ),

                            'critical' =>
                                $query->whereHas(
                                    'criticalApplicationErrors'
                                ),

                            'none' =>
                                $query->whereDoesntHave(
                                    'unresolvedApplicationErrors'
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('support_status')
                    ->label(self::tr(
                        'Assistance',
                        'Support'
                    ))
                    ->options([

                        'open' => self::tr(
                            'Assistance ouverte',
                            'Open support'
                        ),

                        'none' => self::tr(
                            'Aucune assistance ouverte',
                            'No open support'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'open' =>
                                $query->whereHas(
                                    'openSupportConversations'
                                ),

                            'none' =>
                                $query->whereDoesntHave(
                                    'openSupportConversations'
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('marketing_status')
                    ->label(self::tr(
                        'Consentement marketing',
                        'Marketing consent'
                    ))
                    ->options([

                        'accepted' => self::tr(
                            'Accepté',
                            'Accepted'
                        ),

                        'not_granted' => self::tr(
                            'Non accordé',
                            'Not granted'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'accepted' =>
                                $query->whereNotNull(
                                    'marketing_consent_at'
                                ),

                            'not_granted' =>
                                $query->whereNull(
                                    'marketing_consent_at'
                                ),

                            default => $query,

                        };

                    }),

                SelectFilter::make('locale')
                    ->label(self::tr(
                        'Langue',
                        'Language'
                    ))
                    ->options([

                        'fr' => 'Français',

                        'en' => 'English',

                    ]),

            ])

            // ========================================
            // ACTIONS
            // ========================================

            ->recordActions([

                ViewAction::make()
                    ->label(self::tr(
                        'Fiche client',
                        'Customer profile'
                    )),

            ])

            ->toolbarActions([])

            ->paginated([10, 25, 50, 100])

            ->defaultPaginationPageOption(25)

            ->emptyStateHeading(
                self::tr(
                    'Aucun client trouvé',
                    'No customers found'
                )
            )

            ->emptyStateDescription(
                self::tr(
                    'Les comptes clients apparaîtront ici.',
                    'Customer accounts will appear here.'
                )
            )

            ->emptyStateIcon(
                'heroicon-o-user-group'
            );
    }
}