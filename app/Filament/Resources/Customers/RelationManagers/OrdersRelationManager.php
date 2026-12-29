<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\Order;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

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
            'Commandes et paiements',
            'Orders and payments'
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
    // TRADUCTION DES STATUTS
    // ============================================

    private static function statusLabel(
        ?string $status
    ): string {

        return match ($status) {

            'paid' => self::tr(
                'Payée',
                'Paid'
            ),

            'pending' => self::tr(
                'En attente',
                'Pending'
            ),

            'failed' => self::tr(
                'Échouée',
                'Failed'
            ),

            'blocked' => self::tr(
                'Bloquée',
                'Blocked'
            ),

            default => $status ?? '—',

        };
    }

    private static function statusColor(
        ?string $status
    ): string {

        return match ($status) {

            'paid' => 'success',

            'pending' => 'warning',

            'failed', 'blocked' => 'danger',

            default => 'gray',

        };
    }

    // ============================================
    // TABLEAU DES COMMANDES
    // ============================================

    public function table(Table $table): Table
    {
        return $table

            ->recordTitleAttribute('reference')

            ->modifyQueryUsing(
                fn (Builder $query): Builder =>
                    $query->withExists('license')
            )

            ->defaultSort('created_at', 'desc')

            ->columns([

                // ====================================
                // IDENTIFICATION
                // ====================================

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('reference')
                    ->label(self::tr(
                        'Référence',
                        'Reference'
                    ))
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('created_at')
                    ->label(self::tr(
                        'Date de commande',
                        'Order date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                // ====================================
                // STATUT DU PAIEMENT
                // ====================================

                TextColumn::make('status')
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
                    )
                    ->sortable(),

                // ====================================
                // INFORMATIONS FINANCIERES
                // ====================================

                TextColumn::make('original_amount')
                    ->label(self::tr(
                        'Montant initial',
                        'Original amount'
                    ))
                    ->state(
                        fn (Order $record) =>
                            $record->original_amount
                                ?? $record->amount
                    )
                    ->numeric(decimalPlaces: 2)
                    ->suffix(
                        fn (Order $record) =>
                            ' ' . $record->currency
                    )
                    ->toggleable(),

                TextColumn::make('discount_amount')
                    ->label(self::tr(
                        'Réduction',
                        'Discount'
                    ))
                    ->state(
                        fn (Order $record) =>
                            $record->discount_amount ?? 0
                    )
                    ->numeric(decimalPlaces: 2)
                    ->suffix(
                        fn (Order $record) =>
                            ' ' . $record->currency
                    )
                    ->color(
                        fn ($state) =>
                            (float) $state > 0
                                ? 'success'
                                : 'gray'
                    )
                    ->toggleable(),

                TextColumn::make('amount')
                    ->label(self::tr(
                        'Montant final',
                        'Final amount'
                    ))
                    ->numeric(decimalPlaces: 2)
                    ->suffix(
                        fn (Order $record) =>
                            ' ' . $record->currency
                    )
                    ->weight('bold')
                    ->color(
                        fn (Order $record) =>
                            $record->status === 'paid'
                                ? 'success'
                                : 'gray'
                    )
                    ->sortable(),

                TextColumn::make('currency')
                    ->label(self::tr(
                        'Devise',
                        'Currency'
                    ))
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // PROMOTIONS
                // ====================================

                TextColumn::make('promotion_code')
                    ->label(self::tr(
                        'Code promotionnel',
                        'Promotion code'
                    ))
                    ->badge()
                    ->color('success')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('discount_percentage')
                    ->label(self::tr(
                        'Taux de réduction',
                        'Discount rate'
                    ))
                    ->state(
                        fn (Order $record) =>
                            $record->getDiscountPercentage()
                    )
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' %')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // REFERENCE SIMPLYPAYE
                // ====================================

                TextColumn::make(
                    'simplypaye_order_number'
                )
                    ->label(self::tr(
                        'Référence SimplyPaye',
                        'SimplyPaye reference'
                    ))
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // LICENCE ASSOCIEE
                // ====================================

                IconColumn::make('license_exists')
                    ->label(self::tr(
                        'Licence associée',
                        'Associated license'
                    ))
                    ->boolean(),

                // ====================================
                // MISES A JOUR
                // ====================================

                TextColumn::make('updates_expires_at')
                    ->label(self::tr(
                        'Expiration des mises à jour',
                        'Updates expiration'
                    ))
                    ->dateTime('d/m/Y')
                    ->placeholder('—')
                    ->sortable()
                    ->color(
                        fn (Order $record) =>
                            $record->updates_expires_at
                                ? (
                                    $record->updates_expires_at->isPast()
                                        ? 'danger'
                                        : 'success'
                                )
                                : 'gray'
                    )
                    ->toggleable(),

                // ====================================
                // COORDONNEES DE COMMANDE
                // ====================================

                TextColumn::make('email')
                    ->label(self::tr(
                        'Email de commande',
                        'Order email'
                    ))
                    ->searchable()
                    ->copyable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('phone')
                    ->label(self::tr(
                        'Téléphone de commande',
                        'Order phone'
                    ))
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                SelectFilter::make('status')
                    ->label(self::tr(
                        'Statut de commande',
                        'Order status'
                    ))
                    ->options([

                        'paid' => self::tr(
                            'Payées',
                            'Paid'
                        ),

                        'pending' => self::tr(
                            'En attente',
                            'Pending'
                        ),

                        'failed' => self::tr(
                            'Échouées',
                            'Failed'
                        ),

                        'blocked' => self::tr(
                            'Bloquées',
                            'Blocked'
                        ),

                    ]),

                SelectFilter::make('currency')
                    ->label(self::tr(
                        'Devise',
                        'Currency'
                    ))
                    ->options(
                        fn (): array =>
                            $this->getOwnerRecord()
                                ->orders()
                                ->distinct()
                                ->orderBy('currency')
                                ->pluck('currency', 'currency')
                                ->all()
                    ),

                SelectFilter::make('promotion_status')
                    ->label(self::tr(
                        'Promotion',
                        'Promotion'
                    ))
                    ->options([

                        'with_discount' => self::tr(
                            'Avec réduction',
                            'With discount'
                        ),

                        'without_discount' => self::tr(
                            'Sans réduction',
                            'Without discount'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'with_discount' =>
                                $query->where(
                                    'discount_amount',
                                    '>',
                                    0
                                ),

                            'without_discount' =>
                                $query->where(
                                    function (Builder $query) {

                                        $query
                                            ->whereNull(
                                                'discount_amount'
                                            )
                                            ->orWhere(
                                                'discount_amount',
                                                '<=',
                                                0
                                            );

                                    }
                                ),

                            default => $query,

                        };
                    }),

                SelectFilter::make('license_status')
                    ->label(self::tr(
                        'Licence associée',
                        'Associated license'
                    ))
                    ->options([

                        'with_license' => self::tr(
                            'Avec licence',
                            'With license'
                        ),

                        'without_license' => self::tr(
                            'Sans licence',
                            'Without license'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match (
                            $data['value'] ?? null
                        ) {

                            'with_license' =>
                                $query->whereHas(
                                    'license'
                                ),

                            'without_license' =>
                                $query->whereDoesntHave(
                                    'license'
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

            // ========================================
            // PAGINATION
            // ========================================

            ->paginated([10, 25, 50, 100])

            ->defaultPaginationPageOption(10)

            // ========================================
            // ETAT VIDE
            // ========================================

            ->emptyStateHeading(
                self::tr(
                    'Aucune commande',
                    'No orders'
                )
            )

            ->emptyStateDescription(
                self::tr(
                    'Ce client ne possède encore aucune commande.',
                    'This customer has no orders yet.'
                )
            )

            ->emptyStateIcon(
                'heroicon-o-shopping-cart'
            );
    }
}