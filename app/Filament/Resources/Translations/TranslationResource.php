<?php

namespace App\Filament\Resources\Translations;

use App\Filament\Resources\Translations\Pages\ListTranslations;
use App\Filament\Resources\Translations\Pages\ViewTranslation;
use App\Filament\Resources\Translations\Pages\EditTranslation;
use App\Filament\Resources\Translations\Schemas\TranslationForm;
use App\Filament\Resources\Translations\Schemas\TranslationInfolist;
use App\Filament\Resources\Translations\Tables\TranslationsTable;
use App\Models\Translation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use UnitEnum;

class TranslationResource extends Resource
{
    protected static ?string $model = Translation::class;

    protected static ?string $slug = 'translations';

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-document-text';


    protected static ?int $navigationSort = 50;

    protected static ?string $recordTitleAttribute =
        'source_text';

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationLabel(): string
    {
        return tr('Traductions');
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Filament\Support\AdminNavigation::label(
            \App\Filament\Support\AdminNavigation::CONFIGURATION
        );
    }

    public static function getModelLabel(): string
    {
        return tr('Traduction');
    }

    public static function getPluralModelLabel(): string
    {
        return tr('Traductions');
    }

    // ============================================
    // SECURITE
    // ============================================

    private static function isAdmin(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
    }

    private static function isAvailable(): bool
    {
        return DatabaseSchema::hasTable('translations');
    }

    public static function canViewAny(): bool
    {
        return static::isAdmin()
            && static::isAvailable();
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny()
            && $record instanceof Translation;
    }

    public static function canEdit(Model $record): bool
    {
        return static::canView($record);
    }

    public static function canCreate(): bool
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
    // BADGE DE NAVIGATION
    // ============================================

    public static function getNavigationBadge(): ?string
    {
        if (!static::canViewAny()) {
            return null;
        }

        return (string) Translation::query()->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    // ============================================
    // FORMULAIRE
    // ============================================

    public static function form(Schema $schema): Schema
    {
        return TranslationForm::configure($schema);
    }

    // ============================================
    // FICHE DETAILLEE
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return TranslationInfolist::configure($schema);
    }

    // ============================================
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return TranslationsTable::configure($table);
    }

    // ============================================
    // PAGES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' => ListTranslations::route('/'),

            'view' => ViewTranslation::route('/{record}'),

            'edit' => EditTranslation::route('/{record}/edit'),

        ];
    }
}