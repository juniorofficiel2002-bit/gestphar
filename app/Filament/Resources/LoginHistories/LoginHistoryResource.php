<?php

namespace App\Filament\Resources\LoginHistories;

use App\Filament\Resources\LoginHistories\Pages\ManageLoginHistories;
use App\Models\LoginHistory;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Model;

class LoginHistoryResource extends Resource
{
    protected static ?string $model = LoginHistory::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-shield-exclamation';


    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'ip_address';

    private static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Historique des connexions',
            'Login history'
        );
    }

    public static function getModelLabel(): string
    {
        return self::tr('Connexion', 'Sign-in');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Filament\Support\AdminNavigation::label(
            \App\Filament\Support\AdminNavigation::SECURITY
        );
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

    public static function getNavigationBadge(): ?string
    {
        if (!static::canViewAny()) {
            return null;
        }

        $count = LoginHistory::where('is_unusual', true)
            ->where('logged_in_at', '>=', now()->subDay())
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('logged_in_at', 'desc')

            ->columns([

                TextColumn::make('logged_in_at')
                    ->label(self::tr('Date et heure', 'Date and time'))
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(self::tr('Utilisateur', 'User'))
                    ->searchable()
                    ->placeholder(self::tr(
                        'Compte supprimé',
                        'Deleted account'
                    )),

                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('user.is_admin')
                    ->label(self::tr('Rôle actuel', 'Current role'))
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        $state
                            ? self::tr('Administrateur', 'Administrator')
                            : self::tr('Client', 'Customer')
                    )
                    ->color(fn ($state) =>
                        $state ? 'warning' : 'gray'
                    ),

                TextColumn::make('is_unusual')
                    ->label(self::tr('Niveau de vigilance', 'Risk signal'))
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        $state
                            ? self::tr('Inhabituelle', 'Unusual')
                            : self::tr('Normale', 'Normal')
                    )
                    ->color(fn ($state) =>
                        $state ? 'warning' : 'success'
                    ),

                TextColumn::make('ip_address')
                    ->label(self::tr('Adresse IP', 'IP address'))
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('user_agent')
                    ->label(self::tr(
                        'Navigateur et système',
                        'Browser and system'
                    ))
                    ->limit(65)
                    ->tooltip(fn (LoginHistory $record) =>
                        $record->user_agent
                    )
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('guard')
                    ->label(self::tr(
                        'Contexte d’authentification',
                        'Authentication guard'
                    ))
                    ->badge()
                    ->toggleable(),

            ])

            ->filters([

                TernaryFilter::make('is_unusual')
                    ->label(self::tr(
                        'Connexions inhabituelles',
                        'Unusual sign-ins'
                    ))
                    ->placeholder(self::tr(
                        'Toutes les connexions',
                        'All sign-ins'
                    ))
                    ->trueLabel(self::tr(
                        'Inhabituelles uniquement',
                        'Unusual only'
                    ))
                    ->falseLabel(self::tr(
                        'Normales uniquement',
                        'Normal only'
                    )),

            ])

            ->recordActions([])

            ->toolbarActions([])

            ->paginated([10, 25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLoginHistories::route('/'),
        ];
    }
}