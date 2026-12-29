<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\Pages\ViewReview;
use App\Filament\Resources\Reviews\Schemas\ReviewForm;
use App\Filament\Resources\Reviews\Schemas\ReviewInfolist;
use App\Filament\Resources\Reviews\Tables\ReviewsTable;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Support\AdminNavigation;
use App\Filament\Support\FeedbackNavigation;
use App\Models\Review;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class ReviewResource extends Resource
{

    // ============================================
    // AUTORISATIONS ADMINISTRATIVES
    // ============================================

    public static function canViewAny(): bool
    {
        return \Illuminate\Support\Facades\Gate::allows(
            'viewAny',
            static::getModel()
        );
    }

    public static function canView(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return \Illuminate\Support\Facades\Gate::allows(
            'view',
            $record
        );
    }

    public static function canCreate(): bool
    {
        return \Illuminate\Support\Facades\Gate::allows(
            'create',
            static::getModel()
        );
    }

    public static function canEdit(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return \Illuminate\Support\Facades\Gate::allows(
            'update',
            $record
        );
    }

    public static function canDelete(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return \Illuminate\Support\Facades\Gate::allows(
            'delete',
            $record
        );
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDelete(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function canRestore(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }

    public static function canReplicate(
        \Illuminate\Database\Eloquent\Model $record
    ): bool {

        return false;
    }


    protected static ?string $model = Review::class;

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-star';

    protected static ?string $recordTitleAttribute = 'id';

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationGroup(): ?string
    {
        return AdminNavigation::label(
            AdminNavigation::WEBSITE
        );
    }

    public static function getNavigationLabel(): string
    {
        return FeedbackNavigation::title();
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en'
            ? 'Review'
            : 'Avis client';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en'
            ? 'Customer reviews'
            : 'Avis clients';
    }

    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [

            static::getRouteBaseName() . '.*',

            TestimonialResource::getRouteBaseName() . '.*',

        ];
    }

    // ============================================
    // FORMULAIRE
    // ============================================

    public static function form(Schema $schema): Schema
    {
        return ReviewForm::configure($schema);
    }

    // ============================================
    // CONSULTATION
    // ============================================

    public static function infolist(Schema $schema): Schema
    {
        return ReviewInfolist::configure($schema);
    }

    // ============================================
    // TABLEAU
    // ============================================

    public static function table(Table $table): Table
    {
        return ReviewsTable::configure($table);
    }

    // ============================================
    // RELATIONS
    // ============================================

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

            'index' =>
                ListReviews::route('/'),

            'create' =>
                CreateReview::route('/create'),

            'view' =>
                ViewReview::route('/{record}'),

            'edit' =>
                EditReview::route('/{record}/edit'),

        ];
    }
}