<?php

namespace App\Filament\Resources\PromotionCodes;

use App\Filament\Resources\PromotionCodes\Pages\ManagePromotionCodes;
use App\Filament\Support\AdminNavigation;
use App\Models\PromotionCode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PromotionCodeResource extends Resource
{
    protected static ?string $model = PromotionCode::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-ticket';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?int $navigationSort = 30;

    // ============================================
    // TRADUCTIONS
    // ============================================

    private static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::COMMERCE
        );
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Codes promotionnels',
            'Promotion codes'
        );
    }

    public static function getModelLabel(): string
    {
        return self::tr(
            'Code promotionnel',
            'Promotion code'
        );
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    // ============================================
    // AUTORISATIONS ADMINISTRATIVES
    // ============================================

    private static function isAdmin(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
    }

    public static function canViewAny(): bool
    {
        return static::isAdmin();
    }

    public static function canView(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isAdmin();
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
    // FORMULAIRE
    // ============================================

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            // ========================================
            // INFORMATIONS GENERALES
            // ========================================

            Section::make(
                self::tr(
                    'Informations générales',
                    'General information'
                )
            )
                ->schema([

                    TextInput::make('code')
                        ->label(self::tr(
                            'Code promotionnel',
                            'Promotion code'
                        ))
                        ->required()
                        ->maxLength(50)
                        ->regex('/^[A-Za-z0-9_-]+$/D')
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(
                            fn ($state) => strtoupper(trim($state))
                        )
                        ->placeholder('GESTPHAR2027'),

                    TextInput::make('name')
                        ->label(self::tr(
                            'Nom de la promotion',
                            'Promotion name'
                        ))
                        ->required()
                        ->maxLength(150),

                    Textarea::make('description')
                        ->label('Description')
                        ->rows(3)
                        ->maxLength(2000)
                        ->columnSpanFull(),

                ])
                ->columns(2)
                ->columnSpanFull(),

            // ========================================
            // CONFIGURATION DE LA REDUCTION
            // ========================================

            Section::make(
                self::tr(
                    'Configuration de la réduction',
                    'Discount configuration'
                )
            )
                ->schema([

                    Select::make('type')
                        ->label(self::tr(
                            'Type de réduction',
                            'Discount type'
                        ))
                        ->options([

                            'percentage' => self::tr(
                                'Pourcentage',
                                'Percentage'
                            ),

                            'fixed' => self::tr(
                                'Montant fixe',
                                'Fixed amount'
                            ),

                        ])
                        ->default('percentage')
                        ->required()
                        ->live(),

                    TextInput::make('value')
                        ->label(self::tr(
                            'Valeur de la réduction',
                            'Discount value'
                        ))
                        ->numeric()
                        ->required()
                        ->minValue(
                            fn (Get $get) =>
                                $get('type') === 'percentage'
                                    ? 0.01
                                    : 1
                        )
                        ->maxValue(
                            fn (Get $get) =>
                                $get('type') === 'percentage'
                                    ? 99.99
                                    : 99999999
                        )
                        ->suffix(
                            fn (Get $get) =>
                                $get('type') === 'percentage'
                                    ? '%'
                                    : ($get('currency') ?? '')
                        ),

                    Select::make('currency')
                        ->label(self::tr(
                            'Devise applicable',
                            'Applicable currency'
                        ))
                        ->options([

                            'CDF' => 'CDF',

                            'USD' => 'USD',

                        ])
                        ->placeholder(
                            self::tr(
                                'Toutes les devises',
                                'All currencies'
                            )
                        )
                        ->required(
                            fn (Get $get) =>
                                $get('type') === 'fixed'
                                || filled($get('minimum_amount'))
                        )
                        ->live(),

                    TextInput::make('minimum_amount')
                        ->label(self::tr(
                            'Montant minimum d’achat',
                            'Minimum purchase amount'
                        ))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(99999999)
                        ->nullable()
                        ->suffix(
                            fn (Get $get) =>
                                $get('currency') ?? ''
                        ),

                ])
                ->columns(2)
                ->columnSpanFull(),

            // ========================================
            // LIMITES D'UTILISATION
            // ========================================

            Section::make(
                self::tr(
                    'Limites d’utilisation',
                    'Usage limits'
                )
            )
                ->schema([

                    TextInput::make('max_uses')
                        ->label(self::tr(
                            'Nombre maximal d’utilisations',
                            'Maximum uses'
                        ))
                        ->integer()
                        ->minValue(1)
                        ->maxValue(1000000)
                        ->nullable()
                        ->helperText(self::tr(
                            'Laissez vide pour une utilisation illimitée.',
                            'Leave blank for unlimited use.'
                        )),

                    TextInput::make('max_uses_per_customer')
                        ->label(self::tr(
                            'Limite par client',
                            'Limit per customer'
                        ))
                        ->integer()
                        ->minValue(1)
                        ->maxValue(1000000)
                        ->default(1)
                        ->nullable(),

                ])
                ->columns(2)
                ->columnSpanFull(),

            // ========================================
            // PERIODE DE VALIDITE
            // ========================================

            Section::make(
                self::tr(
                    'Période de validité',
                    'Validity period'
                )
            )
                ->schema([

                    DateTimePicker::make('starts_at')
                        ->label(self::tr(
                            'Date de début',
                            'Start date'
                        ))
                        ->seconds(false)
                        ->nullable(),

                    DateTimePicker::make('expires_at')
                        ->label(self::tr(
                            'Date d’expiration',
                            'Expiration date'
                        ))
                        ->seconds(false)
                        ->nullable(),

                    Toggle::make('is_active')
                        ->label(self::tr(
                            'Promotion active',
                            'Active promotion'
                        ))
                        ->default(false)
                        ->columnSpanFull(),

                ])
                ->columns(2)
                ->columnSpanFull(),

        ]);
    }

    // ============================================
    // VALIDATION COTE SERVEUR
    // ============================================

    public static function validatePromotion(
        array $data,
        ?PromotionCode $record = null
    ): array {

        abort_unless(static::isAdmin(), 403);

        $data['code'] = strtoupper(
            trim($data['code'] ?? '')
        );

        $validated = Validator::make($data, [

            'code' => [

                'required',

                'string',

                'max:50',

                'regex:/^[A-Z0-9_-]+$/D',

                \Illuminate\Validation\Rule::unique(
                    'promotion_codes',
                    'code'
                )->ignore($record?->id),

            ],

            'name' => 'required|string|max:150',

            'description' => 'nullable|string|max:2000',

            'type' => 'required|in:percentage,fixed',

            'value' => 'required|numeric|min:0.01|max:99999999',

            'currency' => 'nullable|in:CDF,USD',

            'minimum_amount' => 'nullable|integer|min:1|max:99999999',

            'max_uses' => 'nullable|integer|min:1|max:1000000',

            'max_uses_per_customer' => 'nullable|integer|min:1|max:1000000',

            'starts_at' => 'nullable|date',

            'expires_at' => 'nullable|date',

            'is_active' => 'required|boolean',

        ])->validate();

        $value = (float) $validated['value'];

        // ========================================
        // VALIDATION DU POURCENTAGE
        // ========================================

        if (
            $validated['type'] === 'percentage'
            && (
                $value >= 100
                || abs($value * 100 - round($value * 100)) > 0.000001
            )
        ) {

            throw ValidationException::withMessages([

                'value' => self::tr(
                    'Le pourcentage doit être compris entre 0,01 et 99,99.',
                    'Percentage must be between 0.01 and 99.99.'
                ),

            ]);
        }

        // ========================================
        // VALIDATION DU MONTANT FIXE
        // ========================================

        if ($validated['type'] === 'fixed') {

            if ($value < 1 || floor($value) !== $value) {

                throw ValidationException::withMessages([

                    'value' => self::tr(
                        'La réduction fixe doit être un montant entier positif.',
                        'Fixed discount must be a positive integer.'
                    ),

                ]);
            }

            if (empty($validated['currency'])) {

                throw ValidationException::withMessages([

                    'currency' => self::tr(
                        'Sélectionnez une devise.',
                        'Select a currency.'
                    ),

                ]);
            }
        }

        // ========================================
        // VALIDATION DU MONTANT MINIMUM
        // ========================================

        if (
            !empty($validated['minimum_amount'])
            && empty($validated['currency'])
        ) {

            throw ValidationException::withMessages([

                'currency' => self::tr(
                    'Une devise est obligatoire pour le montant minimum.',
                    'A currency is required for the minimum amount.'
                ),

            ]);
        }

        // ========================================
        // VALIDATION DES DATES
        // ========================================

        if (
            !empty($validated['starts_at'])
            && !empty($validated['expires_at'])
            && \Illuminate\Support\Carbon::parse(
                $validated['expires_at']
            )->lte(
                \Illuminate\Support\Carbon::parse(
                    $validated['starts_at']
                )
            )
        ) {

            throw ValidationException::withMessages([

                'expires_at' => self::tr(
                    'La date d’expiration doit suivre la date de début.',
                    'Expiration must be after the start date.'
                ),

            ]);
        }

        // ========================================
        // PROTECTION DES PROMOTIONS EXPIREES
        // ========================================

        if (
            !empty($validated['is_active'])
            && !empty($validated['expires_at'])
            && \Illuminate\Support\Carbon::parse(
                $validated['expires_at']
            )->lte(now())
        ) {

            throw ValidationException::withMessages([

                'expires_at' => self::tr(
                    'Impossible d’activer une promotion expirée.',
                    'An expired promotion cannot be activated.'
                ),

            ]);
        }

        // ========================================
        // PROTECTION DES PROMOTIONS DEJA UTILISEES
        // ========================================

        if ($record && $record->redemptions()->exists()) {

            $immutableFields = [

                'code',

                'type',

                'value',

                'currency',

                'minimum_amount',

            ];

            $record->fill($validated);

            foreach ($immutableFields as $field) {

                if ($record->isDirty($field)) {

                    throw ValidationException::withMessages([

                        $field => self::tr(
                            'Ce paramètre ne peut plus être modifié après utilisation.',
                            'This setting cannot be changed after use.'
                        ),

                    ]);
                }
            }

            $used = $record->activeRedemptions()->count();

            if (
                isset($validated['max_uses'])
                && $validated['max_uses'] < $used
            ) {

                throw ValidationException::withMessages([

                    'max_uses' => self::tr(
                        'La limite ne peut pas être inférieure aux utilisations et réservations existantes.',
                        'The limit cannot be below existing uses and reservations.'
                    ),

                ]);
            }
        }

        return $validated;
    }

    // ============================================
    // TABLEAU ADMINISTRATIF
    // ============================================

    public static function table(Table $table): Table
    {
        return $table

            ->modifyQueryUsing(
                fn ($query) => $query->withCount([

                    'completedRedemptions',

                    'reservedRedemptions',

                    'activeRedemptions',

                ])
            )

            ->defaultSort('created_at', 'desc')

            ->columns([

                // ====================================
                // CODE PROMOTIONNEL
                // ====================================

                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->copyable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('name')
                    ->label(self::tr('Nom', 'Name'))
                    ->searchable()
                    ->wrap(),

                // ====================================
                // REDUCTION
                // ====================================

                TextColumn::make('value')
                    ->label(self::tr(
                        'Réduction',
                        'Discount'
                    ))
                    ->formatStateUsing(
                        fn ($state, PromotionCode $record) =>
                            $record->type === 'percentage'
                                ? $state . ' %'
                                : $state . ' ' . $record->currency
                    )
                    ->badge()
                    ->color('success'),

                // ====================================
                // ACTIVATION
                // ====================================

                IconColumn::make('is_active')
                    ->label(self::tr('Active', 'Active'))
                    ->boolean(),

                // ====================================
                // DISPONIBILITE
                // ====================================

                TextColumn::make('availability')
                    ->label(self::tr(
                        'Disponibilité',
                        'Availability'
                    ))
                    ->state(function (PromotionCode $record) {

                        if (!$record->is_active) {

                            return self::tr(
                                'Désactivée',
                                'Disabled'
                            );
                        }

                        if ($record->isExpired()) {

                            return self::tr(
                                'Expirée',
                                'Expired'
                            );
                        }

                        if (!$record->hasStarted()) {

                            return self::tr(
                                'Programmée',
                                'Scheduled'
                            );
                        }

                        if (
                            $record->max_uses !== null
                            && $record->active_redemptions_count
                                >= $record->max_uses
                        ) {

                            return self::tr(
                                'Épuisée',
                                'Exhausted'
                            );
                        }

                        return self::tr(
                            'Disponible',
                            'Available'
                        );

                    })
                    ->badge(),

                // ====================================
                // UTILISATIONS
                // ====================================

                TextColumn::make('completed_redemptions_count')
                    ->label(self::tr(
                        'Utilisations',
                        'Redemptions'
                    ))
                    ->sortable(),

                TextColumn::make('reserved_redemptions_count')
                    ->label(self::tr(
                        'Réservations',
                        'Reservations'
                    ))
                    ->badge()
                    ->color('warning'),

                TextColumn::make('max_uses')
                    ->label(self::tr(
                        'Limite',
                        'Limit'
                    ))
                    ->placeholder('∞'),

                TextColumn::make('remaining_uses')
                    ->label(self::tr(
                        'Restantes',
                        'Remaining'
                    ))
                    ->state(
                        fn (PromotionCode $record) =>
                            $record->max_uses === null
                                ? '∞'
                                : max(
                                    0,
                                    $record->max_uses
                                    - $record->active_redemptions_count
                                )
                    ),

                // ====================================
                // EXPIRATION
                // ====================================

                TextColumn::make('expires_at')
                    ->label(self::tr(
                        'Expiration',
                        'Expiration'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('∞'),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                TernaryFilter::make('is_active')
                    ->label(self::tr(
                        'Activation',
                        'Activation'
                    )),

                SelectFilter::make('type')
                    ->label(self::tr(
                        'Type de réduction',
                        'Discount type'
                    ))
                    ->options([

                        'percentage' => self::tr(
                            'Pourcentage',
                            'Percentage'
                        ),

                        'fixed' => self::tr(
                            'Montant fixe',
                            'Fixed amount'
                        ),

                    ]),

                SelectFilter::make('currency')
                    ->options([

                        'CDF' => 'CDF',

                        'USD' => 'USD',

                    ]),

            ])

            // ========================================
            // ACTIONS ADMINISTRATIVES
            // ========================================

            ->recordActions([

                // ====================================
                // MODIFICATION
                // ====================================

                EditAction::make()

                    ->using(function (
                        PromotionCode $record,
                        array $data
                    ): PromotionCode {

                        abort_unless(
                            static::isAdmin(),
                            403
                        );

                        return DB::transaction(function () use (
                            $record,
                            $data
                        ) {

                            $promotion = PromotionCode::whereKey(
                                $record->id
                            )
                                ->lockForUpdate()
                                ->firstOrFail();

                            $validated = static::validatePromotion(
                                $data,
                                $promotion
                            );

                            $promotion->update($validated);

                            return $promotion;

                        }, 3);

                    }),

                // ====================================
                // DESACTIVATION
                // ====================================

                Action::make('disable')

                    ->label(self::tr(
                        'Désactiver',
                        'Disable'
                    ))

                    ->icon('heroicon-o-pause-circle')

                    ->color('danger')

                    ->requiresConfirmation()

                    ->visible(
                        fn (PromotionCode $record) =>
                            $record->is_active
                    )

                    ->action(function (PromotionCode $record) {

                        abort_unless(
                            static::isAdmin(),
                            403
                        );

                        $record->update([

                            'is_active' => false,

                        ]);

                        Notification::make()

                            ->title(self::tr(
                                'Promotion désactivée',
                                'Promotion disabled'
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

            'index' => ManagePromotionCodes::route('/'),

        ];
    }
}