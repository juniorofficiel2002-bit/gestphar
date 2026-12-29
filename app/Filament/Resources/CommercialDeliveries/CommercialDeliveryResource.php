<?php

namespace App\Filament\Resources\CommercialDeliveries;

use App\Filament\Resources\CommercialDeliveries\Pages\ListCommercialDeliveries;
use App\Filament\Resources\CommercialDeliveries\Pages\ViewCommercialDelivery;
use App\Filament\Resources\CommercialDeliveries\Tables\CommercialDeliveriesTable;
use App\Filament\Resources\CommercialDeliveries\Schemas\CommercialDeliveryInfolist;
use App\Filament\Support\AdminNavigation;
use App\Models\CommercialDelivery;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema as DatabaseSchema;

class CommercialDeliveryResource extends Resource
{
    protected static ?string $model =
        CommercialDelivery::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'id';

    // ============================================
    // NAVIGATION
    // ============================================

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::COMMERCE
        );
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en'
            ? 'Commercial deliveries'
            : 'Livraisons commerciales';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en'
            ? 'Commercial delivery'
            : 'Livraison commerciale';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    private static function administratorAllowed(): bool
    {
        $user = auth()->user();

        return $user instanceof User

            && User::query()

                ->whereKey($user->getKey())

                ->where('is_admin', true)

                ->exists();
    }

    public static function canAccess(): bool
    {
        return static::administratorAllowed()

            && DatabaseSchema::hasTable(
                'commercial_deliveries'
            );
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canView(Model $record): bool
    {
        return static::canAccess();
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
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return CommercialDeliveriesTable::configure(
            $table
        );
    }

    // ============================================
    // CONSULTATION
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return CommercialDeliveryInfolist::configure(
            $schema
        );
    }

    // ============================================
    // ROUTES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' =>
                ListCommercialDeliveries::route('/'),

            'view' =>
                ViewCommercialDelivery::route('/{record}'),

        ];
    }
}