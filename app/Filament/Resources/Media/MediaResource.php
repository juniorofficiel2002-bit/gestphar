<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Pages\ViewMedia;
use App\Models\Media;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-photo';

    private static function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $fr;
    }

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
        return static::isAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('title')
                ->label(self::tr('Titre', 'Title'))
                ->required()
                ->maxLength(255),

            Select::make('type')
                ->label('Type')
                ->options([
                    'image' => 'Image',
                    'video' => self::tr('Vidéo', 'Video'),
                ])
                ->live()
                ->required()
                ->disabledOn('edit'),

            FileUpload::make('file_path')
                ->label(self::tr('Fichier', 'File'))
                ->disk('public')
                ->directory(fn (Get $get): string =>
                    $get('type') === 'video'
                        ? 'media/videos'
                        : 'media/images'
                )
                ->visibility('public')
                ->acceptedFileTypes(fn (Get $get): array =>
                    $get('type') === 'video'
                        ? ['video/mp4']
                        : [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                            'image/gif',
                        ]
                )
                ->maxSize(fn (Get $get): int =>
                    $get('type') === 'video'
                        ? 102400
                        : 10240
                )
                ->preventFilePathTampering()
                ->downloadable()
                ->openable()
                ->required(),

            TextInput::make('sort_order')
                ->label(self::tr('Ordre', 'Sort order'))
                ->integer()
                ->minValue(0)
                ->default(0),

            Toggle::make('is_published')
                ->label(self::tr('Publié', 'Published'))
                ->default(false),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('title')
                    ->label(self::tr('Titre', 'Title'))
                    ->searchable(),

                TextColumn::make('type')
                    ->label('Type')
                    ->badge(),

                IconColumn::make('is_published')
                    ->label(self::tr('Publié', 'Published'))
                    ->boolean(),

                TextColumn::make('sort_order')
                    ->label(self::tr('Ordre', 'Sort order'))
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(self::tr('Date', 'Date'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'create' => CreateMedia::route('/create'),
            'view' => ViewMedia::route('/{record}'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}