<?php

namespace App\Filament\Resources\Licenses;

use App\Filament\Resources\Licenses\Pages\EditLicense;
use App\Filament\Resources\Licenses\Pages\ListLicenses;
use App\Filament\Resources\Licenses\Pages\ViewLicense;
use App\Filament\Resources\Licenses\Schemas\LicenseForm;
use App\Filament\Resources\Licenses\Schemas\LicenseInfolist;
use App\Filament\Resources\Licenses\Tables\LicensesTable;
use App\Filament\Support\AdminNavigation;
use App\Models\License;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LicenseResource extends Resource
{
    protected static ?string $model = License::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedKey;

    protected static ?string $recordTitleAttribute =
        'license_key';

    protected static ?int $navigationSort = 20;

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
        return app()->getLocale() === 'en'
            ? 'Licenses'
            : 'Licences';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en'
            ? 'License'
            : 'Licence';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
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
        return static::isAdmin();
    }

    public static function canView(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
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
        return LicenseForm::configure($schema);
    }

    // ============================================
    // CONSULTATION
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return LicenseInfolist::configure($schema);
    }

    // ============================================
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return LicensesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    // ============================================
    // ROUTES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' => ListLicenses::route('/'),

            'view' => ViewLicense::route('/{record}'),

            'edit' => EditLicense::route('/{record}/edit'),

        ];
    }
}