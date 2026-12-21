<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use App\Models\Setting;
use BackedEnum;
use UnitEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup =
        'Sécurité';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'action';

    private static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Journal d’audit',
            'Audit log'
        );
    }

    public static function getModelLabel(): string
    {
        return self::tr('Événement', 'Event');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getNavigationGroup(): ?string
    {
        return self::tr('Sécurité', 'Security');
    }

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

    /**
     * Détails complets d'un événement.
     */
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

                    TextEntry::make('created_at')
                        ->label(self::tr('Date et heure', 'Date and time'))
                        ->dateTime('d/m/Y H:i:s'),

                    TextEntry::make('user.name')
                        ->label(self::tr('Administrateur', 'Administrator'))
                        ->placeholder('Système ou compte supprimé'),

                    TextEntry::make('action')
                        ->label(self::tr('Action', 'Action'))
                        ->badge(),

                    TextEntry::make('subject_type')
                        ->label(self::tr('Module', 'Module'))
                        ->formatStateUsing(
                            fn ($state) => $state
                                ? class_basename($state)
                                : 'Système'
                        ),

                    TextEntry::make('subject_id')
                        ->label('Identifiant')
                        ->placeholder('—'),

                    TextEntry::make('ip_address')
                        ->label('Adresse IP')
                        ->placeholder('—'),

                    TextEntry::make('description')
                        ->label(self::tr('Description', 'Description'))
                        ->columnSpanFull(),

                ])
                ->columns(2),

            Section::make(
                self::tr(
                    'Détails des modifications',
                    'Modification details'
                )
            )
                ->icon('heroicon-o-document-text')
                ->schema([

                    TextEntry::make('metadata')
                        ->label(self::tr('Données enregistrées', 'Recorded data'))
                        ->formatStateUsing(function ($state): string {

                            if (!is_array($state)) {
                                return 'Aucun détail disponible.';
                            }

                            return json_encode(
                                $state,
                                JSON_PRETTY_PRINT
                                | JSON_UNESCAPED_UNICODE
                                | JSON_UNESCAPED_SLASHES
                            ) ?: 'Aucun détail disponible.';

                        })
                        ->columnSpanFull(),

                ]),

        ]);
    }

    /**
     * Tableau des événements.
     */
    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('created_at')
                    ->label(self::tr('Date', 'Date'))
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(self::tr('Administrateur', 'Administrator'))
                    ->searchable()
                    ->placeholder('Système'),

                TextColumn::make('action')
                    ->label(self::tr('Action', 'Action'))
                    ->badge()
                    ->searchable()
                    ->formatStateUsing(fn ($state) => match ($state) {

                        'auth.login' => self::tr('Connexion', 'Sign-in'),

                        'auth.logout' => self::tr('Déconnexion', 'Sign-out'),

                        'record.created' => self::tr('Création', 'Creation'),

                        'record.updated' => self::tr('Modification', 'Update'),

                        'record.deleted' => self::tr('Suppression', 'Deletion'),

                        'settings.updated' => self::tr(
                            'Paramètres modifiés',
                            'Settings updated'
                        ),

                        default => $state,

                    })
                    ->color(fn ($state) => match ($state) {

                        'auth.login',
                        'record.created' => 'success',

                        'record.updated',
                        'settings.updated' => 'warning',

                        'record.deleted' => 'danger',

                        default => 'gray',

                    }),

                TextColumn::make('subject_type')
                    ->label(self::tr('Module', 'Module'))
                    ->formatStateUsing(
                        fn ($state) => $state
                            ? class_basename($state)
                            : 'Système'
                    )
                    ->badge()
                    ->searchable(),

                TextColumn::make('description')
                    ->label(self::tr('Description', 'Description'))
                    ->searchable()
                    ->wrap()
                    ->limit(80),

                TextColumn::make('metadata.changed_count')
                    ->label(self::tr('Modifications', 'Changes'))
                    ->numeric()
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

            ])

            ->filters([

                SelectFilter::make('action')
                    ->label(self::tr('Type d’action', 'Action type'))
                    ->options([

                        'auth.login' => self::tr('Connexion', 'Sign-in'),

                        'auth.logout' => self::tr('Déconnexion', 'Sign-out'),

                        'record.created' => self::tr('Création', 'Creation'),

                        'record.updated' => self::tr('Modification', 'Update'),

                        'record.deleted' => self::tr('Suppression', 'Deletion'),

                        'settings.updated' => self::tr(
                            'Paramètres modifiés',
                            'Settings updated'
                        ),

                    ]),

                SelectFilter::make('subject_type')
                    ->label(self::tr('Module', 'Module'))
                    ->options([

                        Setting::class => self::tr('Paramètres', 'Settings'),

                        'App\\Models\\User' => self::tr('Utilisateurs', 'Users'),

                        'App\\Models\\Order' => self::tr('Commandes', 'Orders'),

                        'App\\Models\\License' => self::tr('Licences', 'Licenses'),

                        'App\\Models\\Release' => self::tr('Versions', 'Releases'),

                        'App\\Models\\Media' => self::tr('Médias', 'Media'),

                        'App\\Models\\BlockedMachine' => self::tr(
                            'Stations',
                            'Workstations'
                        ),

                    ]),

            ])

            ->recordActions([

                ViewAction::make()
                    ->label(self::tr('Consulter', 'View')),

            ])

            ->toolbarActions([])

            ->paginated([10, 25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuditLogs::route('/'),
        ];
    }
}