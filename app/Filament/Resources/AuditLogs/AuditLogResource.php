<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'action';

    // ============================================
    // TRADUCTIONS
    // ============================================

    public static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    public static function getNavigationLabel(): string
    {
        return self::tr('Journal administratif', 'Audit log');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return \App\Filament\Support\AdminNavigation::label(\App\Filament\Support\AdminNavigation::SECURITY);
    }

    public static function getModelLabel(): string
    {
        return self::tr('Journal', 'Audit record');
    }

    public static function getPluralModelLabel(): string
    {
        return self::tr('Journal administratif', 'Audit logs');
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    public static function canAccess(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', AuditLog::class);
    }

    public static function canView(Model $record): bool
    {
        return Gate::allows('view', $record);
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

    public static function canReplicate(Model $record): bool
    {
        return false;
    }

    // ============================================
    // LIBELLES DES ACTIONS
    // ============================================

    public static function actionLabels(): array
    {
        return [

            'auth.login' => self::tr(
                'Connexion', 'Sign-in'
            ),

            'auth.logout' => self::tr(
                'Déconnexion', 'Sign-out'
            ),

            'record.created' => self::tr(
                'Création', 'Creation'
            ),

            'record.updated' => self::tr(
                'Modification', 'Update'
            ),

            'record.trashed' => self::tr(
                'Mise à la corbeille', 'Moved to trash'
            ),

            'record.deleted' => self::tr(
                'Suppression', 'Deletion'
            ),

            'trash.bulk_restored' => self::tr(
                'Restauration groupée', 'Bulk restoration'
            ),

            'record.restored' => self::tr(
                'Restauration', 'Restoration'
            ),

            'settings.updated' => self::tr(
                'Paramètres modifiés', 'Settings updated'
            ),

            'application_error.status_changed' => self::tr(
                'Incident mis à jour', 'Error updated'
            ),

            'application_errors.purged' => self::tr(
                'Nettoyage des incidents', 'Errors purged'
            ),

            'installation.registered' => self::tr(
                'Installation enregistrée', 'Installation registered'
            ),

            'installation.consent_granted' => self::tr(
                'Consentement accordé', 'Consent granted'
            ),

            'installation.consent_revoked' => self::tr(
                'Consentement retiré', 'Consent revoked'
            ),

            'installation.token_rotated' => self::tr(
                'Jeton renouvelé', 'Token rotated'
            ),

            'installation.token_revoked' => self::tr(
                'Jeton révoqué', 'Token revoked'
            ),

        ];
    }

    public static function actionLabel(?string $action): string
    {
        return self::actionLabels()[$action ?? '']
            ?? $action
            ?? '—';
    }

    public static function actionColor(?string $action): string
    {
        return match ($action) {

            'auth.login',
            'record.created',
            'trash.bulk_restored',
            'record.restored',
            'installation.consent_granted' => 'success',

            'record.updated',
            'settings.updated',
            'installation.token_rotated' => 'info',

            'record.trashed',
            'installation.consent_revoked',
            'application_error.status_changed' => 'warning',

            'record.deleted',
            'installation.token_revoked' => 'danger',

            default => 'gray',

        };
    }

    // ============================================
    // LIBELLES DES MODULES
    // ============================================

    public static function moduleLabels(): array
    {
        return [

            'User' => self::tr(
                'Utilisateurs', 'Users'
            ),

            'Order' => self::tr(
                'Commandes', 'Orders'
            ),

            'License' => self::tr(
                'Licences', 'Licenses'
            ),

            'BlockedMachine' => self::tr(
                'Machines bloquées', 'Blocked machines'
            ),

            'Release' => self::tr(
                'Versions du logiciel', 'Software releases'
            ),

            'Media' => self::tr(
                'Médias', 'Media'
            ),

            'Setting' => self::tr(
                'Paramètres', 'Settings'
            ),

            'Review' => self::tr(
                'Avis clients', 'Customer reviews'
            ),

            'Trash' => self::tr(
                'Corbeille générale', 'General trash'
            ),

            'Testimonial' => self::tr(
                'Témoignages', 'Testimonials'
            ),

            'ApplicationError' => self::tr(
                'Incidents techniques', 'Application errors'
            ),

            'ClientInstallation' => self::tr(
                'Installations clientes', 'Client installations'
            ),

            'Translation' => self::tr(
                'Traductions', 'Translations'
            ),

        ];
    }

    public static function moduleLabel(?string $module): string
    {
        if (!$module) {
            return self::tr('Système', 'System');
        }

        $name = class_basename($module);

        return self::moduleLabels()[$name] ?? $name;
    }

    // ============================================
    // OPTIONS DYNAMIQUES DES FILTRES
    // ============================================

    public static function actionOptions(): array
    {
        $options = self::actionLabels();

        foreach (
            AuditLog::query()
                ->distinct()
                ->pluck('action') as $action
        ) {

            if (is_string($action) && $action !== '') {

                $options[$action] =
                    self::actionLabel($action);
            }
        }

        return $options;
    }

    public static function moduleOptions(): array
    {
        $options = self::moduleLabels();

        foreach (
            AuditLog::query()
                ->whereNotNull('subject_type')
                ->distinct()
                ->pluck('subject_type') as $module
        ) {

            $name = class_basename($module);

            $options[$name] =
                self::moduleLabel($module);
        }

        return $options;
    }

    // ============================================
    // CHAMPS MODIFIES
    // ============================================

    public static function changedFields(AuditLog $record): array
    {
        $metadata = $record->metadata;

        if (!is_array($metadata)) {
            return [];
        }

        $fields = $metadata['changed_fields'] ?? [];

        if (!is_array($fields)) {
            return [];
        }

        return array_values(
            array_unique(
                array_filter(
                    $fields,
                    fn ($field) =>
                        is_string($field)
                        && preg_match(
                            '/^[a-zA-Z_][a-zA-Z0-9_.-]{0,100}$/D',
                            $field
                        )
                )
            )
        );
    }

    public static function changedCount(AuditLog $record): ?int
    {
        $fields = self::changedFields($record);

        if ($fields !== []) {
            return count($fields);
        }

        $count = $record->metadata['changed_count'] ?? null;

        return is_numeric($count) && (int) $count >= 0
            ? (int) $count
            : null;
    }

    public static function fieldLabel(string $field): string
    {
        return match ($field) {

            'name' => self::tr('Nom', 'Name'),

            'email' => self::tr('Adresse e-mail', 'Email'),

            'phone' => self::tr('Téléphone', 'Phone'),

            'status' => self::tr('Statut', 'Status'),

            'rating' => self::tr('Note', 'Rating'),

            'comment' => self::tr('Commentaire', 'Comment'),

            'content' => self::tr('Contenu', 'Content'),

            'client_name' => self::tr('Nom du client', 'Client name'),

            'is_published' => self::tr('Publication', 'Publication'),

            'photo_path' => self::tr('Photo', 'Photo'),

            'file_path' => self::tr('Fichier', 'File'),

            'amount' => self::tr('Montant', 'Amount'),

            'currency' => self::tr('Devise', 'Currency'),

            'price_cdf' => self::tr('Prix CDF', 'CDF price'),

            'price_usd' => self::tr('Prix USD', 'USD price'),

            'default_currency' => self::tr(
                'Devise par défaut', 'Default currency'
            ),

            'default_price' => self::tr(
                'Prix par défaut', 'Default price'
            ),

            'password' => self::tr(
                'Mot de passe', 'Password'
            ),

            'is_admin' => self::tr(
                'Droits administratifs', 'Administrative rights'
            ),

            'license_key' => self::tr(
                'Clé de licence', 'License key'
            ),

            'version' => self::tr('Version', 'Version'),

            default => str_replace('_', ' ', $field),

        };
    }

    // ============================================
    // CONSULTATION EN LECTURE SEULE
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([

            Section::make(
                self::tr(
                    'Informations générales',
                    'General information'
                )
            )
                ->icon('heroicon-o-information-circle')
                ->schema([

                    TextEntry::make('id')
                        ->label(self::tr('Identifiant', 'ID')),

                    TextEntry::make('action')
                        ->label(self::tr('Action', 'Action'))
                        ->badge()
                        ->formatStateUsing(
                            fn ($state) =>
                                self::actionLabel($state)
                        )
                        ->color(
                            fn ($state) =>
                                self::actionColor($state)
                        ),

                    TextEntry::make('user.name')
                        ->label(self::tr('Utilisateur', 'User'))
                        ->placeholder(
                            self::tr('Système', 'System')
                        ),

                    TextEntry::make('subject_type')
                        ->label(self::tr('Module', 'Module'))
                        ->formatStateUsing(
                            fn ($state) =>
                                self::moduleLabel($state)
                        ),

                    TextEntry::make('subject_id')
                        ->label(
                            self::tr(
                                'Enregistrement concerné',
                                'Related record'
                            )
                        )
                        ->placeholder('—'),

                    TextEntry::make('created_at')
                        ->label(self::tr('Date et heure', 'Date and time'))
                        ->dateTime('d/m/Y H:i:s'),

                    TextEntry::make('ip_address')
                        ->label(self::tr('Adresse IP', 'IP address'))
                        ->placeholder('—'),

                ])
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ]),

            Section::make(
                self::tr('Description', 'Description')
            )
                ->schema([

                    TextEntry::make('description')
                        ->hiddenLabel()
                        ->placeholder('—')
                        ->columnSpanFull(),

                ]),

            Section::make(
                self::tr(
                    'Détails des modifications',
                    'Modification details'
                )
            )
                ->icon('heroicon-o-document-text')
                ->schema([

                    TextEntry::make('changed_count_display')
                        ->label(
                            self::tr(
                                'Nombre de modifications',
                                'Number of changes'
                            )
                        )
                        ->state(
                            fn (AuditLog $record) =>
                                self::changedCount($record)
                        )
                        ->placeholder('—'),

                    TextEntry::make('changed_fields_display')
                        ->label(
                            self::tr(
                                'Champs modifiés',
                                'Changed fields'
                            )
                        )
                        ->state(
                            fn (AuditLog $record) =>
                                array_map(
                                    fn (string $field) =>
                                        self::fieldLabel($field),
                                    self::changedFields($record)
                                )
                        )
                        ->badge()
                        ->placeholder(
                            self::tr(
                                'Aucun détail disponible',
                                'No details available'
                            )
                        )
                        ->columnSpanFull(),

                ]),

        ]);
    }

    // ============================================
    // TABLEAU ADMINISTRATIF
    // ============================================

    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')

            ->poll('15s')

            ->columns([

                TextColumn::make('created_at')
                    ->label(self::tr('Date', 'Date'))
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(self::tr('Utilisateur', 'User'))
                    ->searchable()
                    ->placeholder(
                        self::tr('Système', 'System')
                    ),

                TextColumn::make('action')
                    ->label(self::tr('Action', 'Action'))
                    ->badge()
                    ->searchable()
                    ->formatStateUsing(
                        fn ($state) =>
                            self::actionLabel($state)
                    )
                    ->color(
                        fn ($state) =>
                            self::actionColor($state)
                    ),

                TextColumn::make('subject_type')
                    ->label(self::tr('Module', 'Module'))
                    ->badge()
                    ->searchable()
                    ->formatStateUsing(
                        fn ($state) =>
                            self::moduleLabel($state)
                    ),

                TextColumn::make('description')
                    ->label(self::tr('Description', 'Description'))
                    ->searchable()
                    ->wrap()
                    ->limit(80)
                    ->visibleFrom('lg'),

                TextColumn::make('changed_count_display')
                    ->label(
                        self::tr('Modifications', 'Changes')
                    )
                    ->state(
                        fn (AuditLog $record) =>
                            self::changedCount($record)
                    )
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

            ])

            // ====================================
            // FILTRES
            // ====================================

            ->filters([

                SelectFilter::make('action')
                    ->label(
                        self::tr(
                            'Type d’action',
                            'Action type'
                        )
                    )
                    ->options(
                        fn (): array => self::actionOptions()
                    )
                    ->searchable(),

                SelectFilter::make('subject_type')
                    ->label(self::tr('Module', 'Module'))
                    ->options(
                        fn (): array => self::moduleOptions()
                    )
                    ->searchable()
                    ->query(
                        function (
                            Builder $query,
                            array $data
                        ): Builder {

                            $value = $data['value'] ?? null;

                            if (!$value) {
                                return $query;
                            }

                            return $query->whereIn(
                                'subject_type',
                                [
                                    $value,
                                    'App\\Models\\' . $value,
                                ]
                            );
                        }
                    ),

                SelectFilter::make('user_id')
                    ->label(self::tr('Utilisateur', 'User'))
                    ->options(
                        fn (): array => User::query()
                            ->whereIn(
                                'id',
                                AuditLog::query()
                                    ->whereNotNull('user_id')
                                    ->select('user_id')
                            )
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()
                    )
                    ->searchable(),

                SelectFilter::make('quick_period')
                    ->label(self::tr('Période rapide', 'Quick period'))
                    ->options([

                        'today' => self::tr(
                            'Aujourd’hui', 'Today'
                        ),

                        'yesterday' => self::tr(
                            'Hier', 'Yesterday'
                        ),

                        '7days' => self::tr(
                            '7 derniers jours', 'Last 7 days'
                        ),

                        '30days' => self::tr(
                            '30 derniers jours', 'Last 30 days'
                        ),

                    ])
                    ->query(
                        function (
                            Builder $query,
                            array $data
                        ): Builder {

                            return match ($data['value'] ?? null) {

                                'today' => $query->whereDate(
                                    'created_at',
                                    today()
                                ),

                                'yesterday' => $query->whereDate(
                                    'created_at',
                                    today()->subDay()
                                ),

                                '7days' => $query->where(
                                    'created_at',
                                    '>=',
                                    today()->subDays(6)
                                ),

                                '30days' => $query->where(
                                    'created_at',
                                    '>=',
                                    today()->subDays(29)
                                ),

                                default => $query,

                            };
                        }
                    ),

                Filter::make('date_range')
                    ->label(
                        self::tr(
                            'Période personnalisée',
                            'Custom period'
                        )
                    )
                    ->schema([

                        DatePicker::make('from')
                            ->label(
                                self::tr('Date de début', 'Start date')
                            ),

                        DatePicker::make('until')
                            ->label(
                                self::tr('Date de fin', 'End date')
                            )
                            ->afterOrEqual('from'),

                    ])
                    ->query(
                        function (
                            Builder $query,
                            array $data
                        ): Builder {

                            return $query

                                ->when(
                                    $data['from'] ?? null,
                                    fn (Builder $query, $date) =>
                                        $query->whereDate(
                                            'created_at',
                                            '>=',
                                            $date
                                        )
                                )

                                ->when(
                                    $data['until'] ?? null,
                                    fn (Builder $query, $date) =>
                                        $query->whereDate(
                                            'created_at',
                                            '<=',
                                            $date
                                        )
                                );
                        }
                    ),

            ])

            // ====================================
            // CONSULTATION UNIQUEMENT
            // ====================================

            ->recordActions([

                ViewAction::make()
                    ->label(self::tr('Consulter', 'View'))
                    ->icon('heroicon-o-eye')
                    ->slideOver()
                    ->modalWidth('2xl')
                    ->modalHeading(
                        self::tr(
                            'Détails de l’action',
                            'Action details'
                        )
                    ),

            ])

            ->toolbarActions([])

            ->paginated([10, 25, 50, 90])

            ->defaultPaginationPageOption(10)

            ->emptyStateHeading(
                self::tr(
                    'Aucun journal disponible',
                    'No audit records available'
                )
            )

            ->emptyStateDescription(
                self::tr(
                    'Aucune action ne correspond à votre recherche.',
                    'No actions match your search.'
                )
            );
    }

    // ============================================
    // ROUTES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' => ManageAuditLogs::route('/'),

        ];
    }
}