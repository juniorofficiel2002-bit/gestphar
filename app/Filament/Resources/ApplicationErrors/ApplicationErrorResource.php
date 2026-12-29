<?php

namespace App\Filament\Resources\ApplicationErrors;

use App\Filament\Resources\ApplicationErrors\Pages\ManageApplicationErrors;
use App\Models\ApplicationError;
use App\Models\AuditLog;
use BackedEnum;
use UnitEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ApplicationErrorResource extends Resource
{
    protected static ?string $model = ApplicationError::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-exclamation-triangle';


    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    private static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationLabel(): string
    {
        return self::tr('Centre de logs', 'Error center');
    }

    public static function getModelLabel(): string
    {
        return self::tr('Erreur technique', 'Technical error');
    }

    public static function getPluralModelLabel(): string
    {
        return self::tr('Erreurs techniques', 'Technical errors');
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Filament\Support\AdminNavigation::label(
            \App\Filament\Support\AdminNavigation::MONITORING
        );
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = ApplicationError::unresolved()->count();

            return $count > 0 ? (string) $count : null;

        } catch (\Throwable $exception) {

            return null;

        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    private static function isAdmin(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
    }

    public static function canViewAny(): bool
    {
        return self::isAdmin();
    }

    public static function canView(Model $record): bool
    {
        return self::isAdmin();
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
    // CONSULTATION DES ERREURS
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([

            Section::make(
                self::tr('Identification', 'Identification')
            )
                ->icon('heroicon-o-information-circle')
                ->schema([

                    TextEntry::make('reference')
                        ->label(self::tr('Référence', 'Reference'))
                        ->copyable(),

                    TextEntry::make('title')
                        ->label(self::tr('Titre', 'Title')),

                    TextEntry::make('source')
                        ->label(self::tr('Origine', 'Source'))
                        ->badge()
                        ->formatStateUsing(
                            fn (ApplicationError $record) =>
                                $record->sourceLabel()
                        ),

                    TextEntry::make('level')
                        ->label(self::tr('Gravité', 'Severity'))
                        ->badge()
                        ->formatStateUsing(
                            fn (ApplicationError $record) =>
                                $record->levelLabel()
                        )
                        ->color(
                            fn (ApplicationError $record) =>
                                $record->levelColor()
                        ),

                    TextEntry::make('status')
                        ->label(self::tr('Statut', 'Status'))
                        ->badge()
                        ->formatStateUsing(
                            fn (ApplicationError $record) =>
                                $record->statusLabel()
                        )
                        ->color(
                            fn (ApplicationError $record) =>
                                $record->statusColor()
                        ),

                    TextEntry::make('occurrences')
                        ->label('Occurrences')
                        ->numeric(),

                    TextEntry::make('category')
                        ->label(self::tr('Catégorie', 'Category'))
                        ->placeholder('—'),

                    TextEntry::make('error_code')
                        ->label(self::tr('Code erreur', 'Error code'))
                        ->placeholder('—'),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(
                self::tr('Diagnostic technique', 'Technical diagnosis')
            )
                ->icon('heroicon-o-command-line')
                ->schema([

                    TextEntry::make('exception_class')
                        ->label('Exception')
                        ->placeholder('—')
                        ->columnSpanFull(),

                    TextEntry::make('file')
                        ->label(self::tr('Fichier', 'File'))
                        ->placeholder('—')
                        ->columnSpanFull(),

                    TextEntry::make('line')
                        ->label(self::tr('Ligne', 'Line'))
                        ->placeholder('—'),

                    TextEntry::make('route')
                        ->label('Route')
                        ->placeholder('—'),

                    TextEntry::make('http_method')
                        ->label(self::tr('Méthode HTTP', 'HTTP method'))
                        ->placeholder('—'),

                    TextEntry::make('http_status')
                        ->label(self::tr('Statut HTTP', 'HTTP status'))
                        ->placeholder('—'),

                    TextEntry::make('environment')
                        ->label(self::tr('Environnement', 'Environment'))
                        ->badge()
                        ->placeholder('—'),

                    TextEntry::make('application_version')
                        ->label(self::tr('Version du logiciel', 'Application version'))
                        ->placeholder('—'),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(
                self::tr('Client concerné', 'Affected customer')
            )
                ->icon('heroicon-o-user-circle')
                ->schema([

                    TextEntry::make('user.name')
                        ->label(self::tr('Utilisateur', 'User'))
                        ->placeholder('—'),

                    TextEntry::make('user.email')
                        ->label('Email')
                        ->placeholder('—'),

                    TextEntry::make('license_id')
                        ->label(self::tr('Identifiant licence', 'License ID'))
                        ->placeholder('—'),

                    TextEntry::make('installation_reference')
                        ->label('Installation')
                        ->placeholder('—'),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(
                self::tr('Historique', 'History')
            )
                ->icon('heroicon-o-clock')
                ->schema([

                    TextEntry::make('first_seen_at')
                        ->label(self::tr('Première apparition', 'First seen'))
                        ->dateTime('d/m/Y H:i:s'),

                    TextEntry::make('last_seen_at')
                        ->label(self::tr('Dernière apparition', 'Last seen'))
                        ->dateTime('d/m/Y H:i:s'),

                    TextEntry::make('assignedAdministrator.name')
                        ->label(self::tr('Responsable', 'Assigned administrator'))
                        ->placeholder('—'),

                    TextEntry::make('resolvedBy.name')
                        ->label(self::tr('Résolu par', 'Resolved by'))
                        ->placeholder('—'),

                    TextEntry::make('resolved_at')
                        ->label(self::tr('Date de résolution', 'Resolved at'))
                        ->dateTime('d/m/Y H:i:s')
                        ->placeholder('—'),

                    TextEntry::make('resolution_notes')
                        ->label(self::tr('Notes de résolution', 'Resolution notes'))
                        ->placeholder('—')
                        ->columnSpanFull(),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(
                self::tr('Informations techniques complémentaires', 'Additional technical information')
            )
                ->icon('heroicon-o-document-text')
                ->schema([

                    TextEntry::make('technical_metadata')
                        ->label(self::tr('Métadonnées', 'Metadata'))
                        ->state(
                            fn (ApplicationError $record): string =>
                                json_encode(
                                    $record->metadata ?? [],
                                    JSON_PRETTY_PRINT
                                    | JSON_UNESCAPED_UNICODE
                                    | JSON_UNESCAPED_SLASHES
                                ) ?: '—'
                        )
                        ->columnSpanFull(),

                ])
                ->collapsed()
                ->columnSpanFull(),

        ]);
    }

    // ============================================
    // TABLEAU PRINCIPAL
    // ============================================

    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('last_seen_at', 'desc')

            ->columns([

                TextColumn::make('last_seen_at')
                    ->label(self::tr('Dernière apparition', 'Last seen'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('title')
                    ->label(self::tr('Erreur', 'Error'))
                    ->searchable()
                    ->wrap()
                    ->limit(80),

                TextColumn::make('source')
                    ->label(self::tr('Origine', 'Source'))
                    ->badge()
                    ->formatStateUsing(
                        fn (ApplicationError $record) =>
                            $record->sourceLabel()
                    ),

                TextColumn::make('level')
                    ->label(self::tr('Gravité', 'Severity'))
                    ->badge()
                    ->formatStateUsing(
                        fn (ApplicationError $record) =>
                            $record->levelLabel()
                    )
                    ->color(
                        fn (ApplicationError $record) =>
                            $record->levelColor()
                    ),

                TextColumn::make('occurrences')
                    ->label('Occurrences')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('status')
                    ->label(self::tr('Statut', 'Status'))
                    ->badge()
                    ->formatStateUsing(
                        fn (ApplicationError $record) =>
                            $record->statusLabel()
                    )
                    ->color(
                        fn (ApplicationError $record) =>
                            $record->statusColor()
                    ),

                TextColumn::make('user.name')
                    ->label(self::tr('Client', 'Customer'))
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('application_version')
                    ->label('Version')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('reference')
                    ->label(self::tr('Référence', 'Reference'))
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('route')
                    ->label('Route')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('assignedAdministrator.name')
                    ->label(self::tr('Responsable', 'Assigned to'))
                    ->placeholder('—')
                    ->toggleable(),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                SelectFilter::make('source')
                    ->label(self::tr('Origine', 'Source'))
                    ->options(ApplicationError::sources()),

                SelectFilter::make('level')
                    ->label(self::tr('Gravité', 'Severity'))
                    ->options(ApplicationError::levels()),

                SelectFilter::make('status')
                    ->label(self::tr('Statut', 'Status'))
                    ->options(ApplicationError::statuses()),

                SelectFilter::make('user_id')
                    ->label(self::tr('Client', 'Customer'))
                    ->relationship('user', 'name')
                    ->searchable(),

            ])

            // ========================================
            // ACTIONS ADMINISTRATIVES
            // ========================================

            ->recordActions([

                ViewAction::make()
                    ->label(self::tr('Consulter', 'View')),

                Action::make('investigate')
                    ->label(self::tr('Prendre en charge', 'Investigate'))
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('warning')
                    ->visible(
                        fn (ApplicationError $record): bool =>
                            self::isAdmin()
                            && $record->isOpen()
                    )
                    ->requiresConfirmation()
                    ->action(function (ApplicationError $record): void {

                        self::transition(
                            $record,
                            ApplicationError::STATUS_INVESTIGATING
                        );

                    }),

                Action::make('resolve')
                    ->label(self::tr('Résoudre', 'Resolve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(
                        fn (ApplicationError $record): bool =>
                            self::isAdmin()
                            && (
                                $record->isOpen()
                                || $record->isInvestigating()
                            )
                    )
                    ->schema([

                        Textarea::make('notes')
                            ->label(self::tr('Notes de résolution', 'Resolution notes'))
                            ->required()
                            ->maxLength(5000)
                            ->rows(5),

                    ])
                    ->action(function (
                        ApplicationError $record,
                        array $data
                    ): void {

                        self::transition(
                            $record,
                            ApplicationError::STATUS_RESOLVED,
                            $data['notes']
                        );

                    }),

                Action::make('ignore')
                    ->label(self::tr('Ignorer', 'Ignore'))
                    ->icon('heroicon-o-eye-slash')
                    ->color('gray')
                    ->visible(
                        fn (ApplicationError $record): bool =>
                            self::isAdmin()
                            && (
                                $record->isOpen()
                                || $record->isInvestigating()
                            )
                    )
                    ->schema([

                        Textarea::make('notes')
                            ->label(self::tr('Motif', 'Reason'))
                            ->required()
                            ->maxLength(5000)
                            ->rows(4),

                    ])
                    ->action(function (
                        ApplicationError $record,
                        array $data
                    ): void {

                        self::transition(
                            $record,
                            ApplicationError::STATUS_IGNORED,
                            $data['notes']
                        );

                    }),

                Action::make('reopen')
                    ->label(self::tr('Réouvrir', 'Reopen'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->visible(
                        fn (ApplicationError $record): bool =>
                            self::isAdmin()
                            && (
                                $record->isResolved()
                                || $record->isIgnored()
                            )
                    )
                    ->requiresConfirmation()
                    ->action(function (ApplicationError $record): void {

                        self::transition(
                            $record,
                            ApplicationError::STATUS_OPEN
                        );

                    }),

            ])

            ->toolbarActions([])

            ->paginated([10, 25, 50, 100])

            ->emptyStateHeading(
                self::tr(
                    'Aucune erreur enregistrée',
                    'No recorded errors'
                )
            )

            ->emptyStateDescription(
                self::tr(
                    'Les incidents techniques collectés apparaîtront ici.',
                    'Collected technical incidents will appear here.'
                )
            )

            ->emptyStateIcon('heroicon-o-shield-check');
    }

    // ============================================
    // GESTION DES TRANSITIONS ET AUDIT
    // ============================================

    private static function transition(
        ApplicationError $record,
        string $status,
        ?string $notes = null
    ): void {

        abort_unless(self::isAdmin(), 403);

        DB::transaction(function () use (
            $record,
            $status,
            $notes
        ): void {

            $error = ApplicationError::query()
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            $oldStatus = $error->status;

            $allowed = match ($oldStatus) {

                ApplicationError::STATUS_OPEN => [
                    ApplicationError::STATUS_INVESTIGATING,
                    ApplicationError::STATUS_RESOLVED,
                    ApplicationError::STATUS_IGNORED,
                ],

                ApplicationError::STATUS_INVESTIGATING => [
                    ApplicationError::STATUS_RESOLVED,
                    ApplicationError::STATUS_IGNORED,
                ],

                ApplicationError::STATUS_RESOLVED,
                ApplicationError::STATUS_IGNORED => [
                    ApplicationError::STATUS_OPEN,
                ],

                default => [],
            };

            abort_unless(
                in_array($status, $allowed, true),
                409
            );

            $error->status = $status;

            if ($status === ApplicationError::STATUS_INVESTIGATING) {

                $error->assigned_to = auth()->id();

            } elseif (
                $status === ApplicationError::STATUS_RESOLVED
                || $status === ApplicationError::STATUS_IGNORED
            ) {

                $error->resolved_by = auth()->id();

                $error->resolved_at = now();

                $error->resolution_notes = $notes;

            } elseif ($status === ApplicationError::STATUS_OPEN) {

                $error->resolved_by = null;

                $error->resolved_at = null;

                $error->assigned_to = null;

                $error->resolution_notes = null;

            }

            $error->save();

            AuditLog::query()->forceCreate([

                'user_id' => auth()->id(),

                'action' => 'application_error.status_changed',

                'subject_type' => 'ApplicationError',

                'subject_id' => $error->id,

                'description' =>
                    'Modification du statut d’une erreur technique.',

                'metadata' => [
                    'reference' => $error->reference,
                    'old_status' => $oldStatus,
                    'new_status' => $status,
                ],

                'ip_address' => request()->ip(),

            ]);

        });

        Notification::make()
            ->title(
                self::tr(
                    'Statut mis à jour',
                    'Status updated'
                )
            )
            ->success()
            ->send();
    }

    // ============================================
    // ROUTES
    // ============================================

    public static function getPages(): array
    {
        return [
            'index' => ManageApplicationErrors::route('/'),
        ];
    }
}