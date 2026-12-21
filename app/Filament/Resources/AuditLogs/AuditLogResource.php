<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Model;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-clipboard-document-list';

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
        return self::tr('Journal d’audit', 'Audit log');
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

    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('created_at')
                    ->label(self::tr('Date et heure', 'Date and time'))
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(self::tr('Utilisateur', 'User'))
                    ->searchable()
                    ->placeholder(self::tr(
                        'Système ou compte supprimé',
                        'System or deleted account'
                    )),

                TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->searchable()
                    ->formatStateUsing(fn ($state) => match ($state) {

                        'auth.login' =>
                            self::tr('Connexion', 'Sign-in'),

                        'auth.logout' =>
                            self::tr('Déconnexion', 'Sign-out'),

                        'record.created' =>
                            self::tr('Création', 'Creation'),

                        'record.updated' =>
                            self::tr('Modification', 'Update'),

                        'record.deleted' =>
                            self::tr('Suppression', 'Deletion'),

                        default => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'auth.login', 'record.created' => 'success',
                        'record.updated' => 'warning',
                        'record.deleted' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('subject_type')
                    ->label(self::tr('Module', 'Module'))
                    ->badge()
                    ->searchable(),

                TextColumn::make('subject_id')
                    ->label(self::tr('Identifiant', 'Record ID'))
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->searchable(),

                TextColumn::make('changed_fields')
                    ->label(self::tr(
                        'Champs modifiés',
                        'Changed fields'
                    ))
                    ->state(function (AuditLog $record): string {

                        $fields = $record->metadata['changed_fields'] ?? [];

                        return is_array($fields)
                            ? implode(', ', $fields)
                            : '—';

                    })
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('ip_address')
                    ->label(self::tr('Adresse IP', 'IP address'))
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
                    ]),

                SelectFilter::make('subject_type')
                    ->label('Module')
                    ->options([
                        'User' => self::tr('Utilisateurs', 'Users'),
                        'Order' => self::tr('Commandes', 'Orders'),
                        'License' => self::tr('Licences', 'Licenses'),
                        'BlockedMachine' => self::tr('Stations', 'Workstations'),
                        'Release' => self::tr('Versions', 'Releases'),
                        'Media' => self::tr('Médias', 'Media'),
                        'Setting' => self::tr('Paramètres', 'Settings'),
                    ]),

            ])

            ->recordActions([])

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