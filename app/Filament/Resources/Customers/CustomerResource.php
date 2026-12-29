<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\Pages\ViewBlockedMachines;
use App\Filament\Resources\Customers\Pages\ViewResetLogs;
use App\Filament\Resources\Customers\Pages\ViewInstallations;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Customers\RelationManagers\LicensesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\ApplicationErrorsRelationManager;
use App\Filament\Resources\Customers\Schemas\CustomerInfolist;
use App\Filament\Resources\Customers\Tables\CustomersTable;
use App\Filament\Support\AdminNavigation;
use App\Models\User;
use App\Services\CustomerService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'customers';

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-user-group';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    // ============================================
    // TRADUCTIONS
    // ============================================

    private static function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::CUSTOMERS
        );
    }

    public static function getNavigationLabel(): string
    {
        return self::tr(
            'Clients',
            'Customers'
        );
    }

    public static function getModelLabel(): string
    {
        return self::tr(
            'Client',
            'Customer'
        );
    }

    public static function getPluralModelLabel(): string
    {
        return self::tr(
            'Clients',
            'Customers'
        );
    }

    // ============================================
    // SECURITE ADMINISTRATIVE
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
        return static::isAdmin()
            && $record instanceof User
            && !$record->is_admin;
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
    // REQUETE DES CLIENTS
    // ============================================

    public static function getEloquentQuery(): Builder
    {
        return app(CustomerService::class)
            ->customersQuery();
    }

    // ============================================
    // BADGE DE NAVIGATION
    // ============================================

    public static function getNavigationBadge(): ?string
    {
        return null;
    }

    // ============================================
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    // ============================================
    // FICHE CLIENT
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return CustomerInfolist::configure($schema);
    }

    // ============================================
    // HISTORIQUES ET RELATIONS
    // ============================================

    public static function getRelations(): array
    {
        return [

            OrdersRelationManager::class,

            LicensesRelationManager::class,

            ApplicationErrorsRelationManager::class,

        ];
    }

    // ============================================
    // PAGES
    // ============================================

    public static function getPages(): array
    {
        return [

            'index' =>
                ListCustomers::route('/'),

            'view' =>
                ViewCustomer::route('/{record}'),

            'blocked-machines' =>
                ViewBlockedMachines::route(
                    '/{record}/blocked-machines'
                ),

            'reset-logs' =>
                ViewResetLogs::route(
                    '/{record}/reset-logs'
                ),

            'installations' =>
                ViewInstallations::route(
                    '/{record}/installations'
                ),

        ];
    }
}