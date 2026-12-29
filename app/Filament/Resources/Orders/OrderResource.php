<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Filament\Resources\Orders\Schemas\OrderInfolist;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Filament\Support\AdminNavigation;
use App\Models\Order;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-shopping-cart';

    protected static ?string $recordTitleAttribute = 'reference';

    protected static ?int $navigationSort = 10;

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
            ? 'Orders'
            : 'Commandes';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en'
            ? 'Order'
            : 'Commande';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    // ============================================
    // AUTORISATIONS
    // ============================================

    private static function administratorAuthorized(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (bool) $user->is_admin;
    }

    public static function canAccess(): bool
    {
        return static::administratorAuthorized();
    }

    public static function canViewAny(): bool
    {
        return static::administratorAuthorized();
    }

    public static function canView(Model $record): bool
    {
        return static::administratorAuthorized();
    }

    public static function canCreate(): bool
    {
        return static::administratorAuthorized();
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

    public static function canForceDelete(Model $record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    // ============================================
    // FORMULAIRE
    // ============================================

    public static function form(Schema $schema): Schema
    {
        return OrderForm::configure($schema);
    }

    // ============================================
    // CONSULTATION
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    // ============================================
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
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

            'index' => ListOrders::route('/'),

            'create' => CreateOrder::route('/create'),

            'view' => ViewOrder::route('/{record}'),

        ];
    }
}