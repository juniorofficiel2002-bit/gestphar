<?php

namespace App\Filament\Resources\LoyaltyAccounts;

use App\Filament\Resources\LoyaltyAccounts\Pages\ManageLoyaltyAccounts;
use App\Filament\Support\AdminNavigation;
use App\Models\LoyaltyAccount;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LoyaltyAccountResource extends Resource
{
    protected static ?string $model =
        LoyaltyAccount::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-gift';

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?int $navigationSort = 30;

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

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::CUSTOMERS
        );
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Fidélité',
            'Loyalty'
        );
    }

    public static function getModelLabel(): string
    {
        return self::tr(
            'Compte de fidélité',
            'Loyalty account'
        );
    }

    public static function getPluralModelLabel(): string
    {
        return self::tr(
            'Comptes de fidélité',
            'Loyalty accounts'
        );
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    public static function canViewAny(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    // ============================================
    // NIVEAUX DE FIDELITE
    // ============================================

    private static function levelLabel(
        string $level
    ): string {

        return match ($level) {

            'platinum' => self::tr(
                'Platine',
                'Platinum'
            ),

            'gold' => self::tr(
                'Or',
                'Gold'
            ),

            'silver' => self::tr(
                'Argent',
                'Silver'
            ),

            default => 'Bronze',

        };
    }

    // ============================================
    // TABLEAU ADMINISTRATIF
    // ============================================

    public static function table(Table $table): Table
    {
        return $table

            ->modifyQueryUsing(
                fn ($query) => $query

                    ->with('user')

                    ->withCount('transactions')
            )

            ->defaultSort(
                'lifetime_points',
                'desc'
            )

            ->columns([

                // ====================================
                // CLIENT
                // ====================================

                TextColumn::make('user.name')

                    ->label(self::tr(
                        'Client',
                        'Customer'
                    ))

                    ->searchable(),

                TextColumn::make('user.email')

                    ->label('Email')

                    ->searchable()

                    ->toggleable(),

                // ====================================
                // POINTS DISPONIBLES
                // ====================================

                TextColumn::make('points')

                    ->label(self::tr(
                        'Points disponibles',
                        'Available points'
                    ))

                    ->numeric()

                    ->sortable()

                    ->badge()

                    ->color('success'),

                // ====================================
                // POINTS CUMULES
                // ====================================

                TextColumn::make('lifetime_points')

                    ->label(self::tr(
                        'Points cumulés',
                        'Lifetime points'
                    ))

                    ->numeric()

                    ->sortable(),

                // ====================================
                // NIVEAU
                // ====================================

                TextColumn::make('level')

                    ->label(self::tr(
                        'Niveau',
                        'Level'
                    ))

                    ->state(
                        fn (LoyaltyAccount $record) =>
                            $record->level()
                    )

                    ->formatStateUsing(
                        fn ($state) =>
                            self::levelLabel($state)
                    )

                    ->badge()

                    ->color(
                        fn ($state) => match ($state) {

                            'platinum' => 'info',

                            'gold' => 'warning',

                            'silver' => 'gray',

                            default => 'primary',

                        }
                    ),

                // ====================================
                // TRANSACTIONS
                // ====================================

                TextColumn::make('transactions_count')

                    ->label('Transactions')

                    ->sortable(),

                // ====================================
                // ETAT DU COMPTE
                // ====================================

                IconColumn::make('is_active')

                    ->label(self::tr(
                        'Actif',
                        'Active'
                    ))

                    ->boolean(),

                // ====================================
                // DATE DE CREATION
                // ====================================

                TextColumn::make('created_at')

                    ->label(self::tr(
                        'Date de création',
                        'Created at'
                    ))

                    ->dateTime('d/m/Y H:i')

                    ->sortable()

                    ->toggleable(),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                TernaryFilter::make('is_active')

                    ->label(self::tr(
                        'Compte actif',
                        'Active account'
                    )),

            ])

            // ========================================
            // ACTIONS ADMINISTRATIVES
            // ========================================

            ->recordActions([

                // ====================================
                // HISTORIQUE DES POINTS
                // ====================================

                Action::make('history')

                    ->label(self::tr(
                        'Historique',
                        'History'
                    ))

                    ->icon('heroicon-o-clock')

                    ->modalHeading(
                        self::tr(
                            'Historique des points',
                            'Points history'
                        )
                    )

                    ->modalWidth('5xl')

                    ->fillForm(function (
                        LoyaltyAccount $record
                    ): array {

                        abort_unless(
                            static::canViewAny(),
                            403
                        );

                        $history = $record->transactions()

                            ->latest('id')

                            ->limit(100)

                            ->get()

                            ->map(function ($transaction) {

                                return

                                    $transaction->created_at
                                        ->format('d/m/Y H:i')

                                    . "\n"

                                    . $transaction->reference

                                    . "\n"

                                    . (
                                        $transaction->points > 0
                                            ? '+'
                                            : ''
                                    )

                                    . $transaction->points

                                    . ' points'

                                    . "\n"

                                    . self::tr(
                                        'Solde : ',
                                        'Balance: '
                                    )

                                    . $transaction->balance_after

                                    . "\n"

                                    . $transaction->description;

                            })

                            ->implode(
                                "\n\n--------------------\n\n"
                            );

                        return [

                            'history' => $history,

                        ];
                    })

                    ->schema([

                        Textarea::make('history')

                            ->label(self::tr(
                                '100 dernières transactions',
                                'Last 100 transactions'
                            ))

                            ->rows(20)

                            ->disabled()

                            ->dehydrated(false),

                    ])

                    ->modalSubmitAction(false)

                    ->modalCancelActionLabel(
                        self::tr(
                            'Fermer',
                            'Close'
                        )
                    ),

                // ====================================
                // SUSPENSION DU COMPTE
                // ====================================

                Action::make('disable')

                    ->label(self::tr(
                        'Suspendre',
                        'Suspend'
                    ))

                    ->icon('heroicon-o-lock-closed')

                    ->color('danger')

                    ->requiresConfirmation()

                    ->visible(
                        fn (LoyaltyAccount $record) =>
                            $record->is_active
                    )

                    ->action(function (
                        LoyaltyAccount $record
                    ) {

                        abort_unless(
                            static::canViewAny(),
                            403
                        );

                        $record->update([

                            'is_active' => false,

                        ]);

                        Notification::make()

                            ->title(self::tr(
                                'Compte suspendu',
                                'Account suspended'
                            ))

                            ->success()

                            ->send();
                    }),

                // ====================================
                // REACTIVATION DU COMPTE
                // ====================================

                Action::make('enable')

                    ->label(self::tr(
                        'Réactiver',
                        'Reactivate'
                    ))

                    ->icon('heroicon-o-lock-open')

                    ->color('success')

                    ->requiresConfirmation()

                    ->visible(
                        fn (LoyaltyAccount $record) =>
                            !$record->is_active
                    )

                    ->action(function (
                        LoyaltyAccount $record
                    ) {

                        abort_unless(
                            static::canViewAny(),
                            403
                        );

                        $record->update([

                            'is_active' => true,

                        ]);

                        Notification::make()

                            ->title(self::tr(
                                'Compte réactivé',
                                'Account reactivated'
                            ))

                            ->success()

                            ->send();
                    }),

            ])

            // ========================================
            // ACTIONS GROUPEES
            // ========================================

            ->toolbarActions([])

            // ========================================
            // PAGINATION
            // ========================================

            ->paginated([10, 25, 50]);
    }

    // ============================================
    // ROUTES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' => ManageLoyaltyAccounts::route('/'),

        ];
    }
}