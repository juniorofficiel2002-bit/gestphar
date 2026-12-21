<?php

namespace App\Filament\Resources\Releases;

use App\Filament\Resources\Releases\Pages\CreateRelease;
use App\Filament\Resources\Releases\Pages\EditRelease;
use App\Filament\Resources\Releases\Pages\ListReleases;
use App\Filament\Resources\Releases\Pages\ViewRelease;
use App\Models\Release;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReleaseResource extends Resource
{
    protected static ?string $model = Release::class;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-arrow-up-tray';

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
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('version')
                ->label('Version')
                ->required()
                ->maxLength(50)
                ->unique(ignoreRecord: true),

            TextInput::make('title')
                ->label(self::tr('Titre', 'Title'))
                ->required()
                ->maxLength(255),

            Textarea::make('changelog')
                ->label(self::tr(
                    'Nouveautés de la version',
                    'Release notes'
                ))
                ->rows(5)
                ->required()
                ->columnSpanFull(),

            FileUpload::make('r2_file_path')
                ->label(self::tr(
                    'Installateur GESTPHAR (.exe)',
                    'GESTPHAR installer (.exe)'
                ))
                ->disk('r2')
                ->directory('releases')
                ->visibility('private')
                ->acceptedFileTypes([
                    'application/octet-stream',
                    'application/x-msdownload',
                    'application/vnd.microsoft.portable-executable',
                ])
                ->rules(['extensions:exe'])
                ->maxSize(102400)
                ->preventFilePathTampering()
                ->previewable(false)
                ->required()
                ->columnSpanFull(),

            TextInput::make('file_size_mb')
                ->label(self::tr(
                    'Taille (Mo)',
                    'Size (MB)'
                ))
                ->numeric()
                ->minValue(0),

            DateTimePicker::make('published_at')
                ->label(self::tr(
                    'Date de publication',
                    'Publication date'
                ))
                ->default(now())
                ->seconds(false),

            DateTimePicker::make('available_until')
                ->label(self::tr(
                    'Téléchargeable jusqu’au',
                    'Available until'
                ))
                ->after('published_at')
                ->nullable()
                ->seconds(false),

            Toggle::make('is_published')
                ->label(self::tr('Publié', 'Published'))
                ->default(false),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('version')
                    ->label('Version')
                    ->searchable()
                    ->badge(),

                TextColumn::make('title')
                    ->label(self::tr('Titre', 'Title'))
                    ->searchable(),

                TextColumn::make('file_size_mb')
                    ->label(self::tr('Taille', 'Size'))
                    ->suffix(' MB')
                    ->sortable(),

                IconColumn::make('is_published')
                    ->label(self::tr('Publié', 'Published'))
                    ->boolean(),

                IconColumn::make('available')
                    ->label(self::tr(
                        'Téléchargeable',
                        'Downloadable'
                    ))
                    ->state(fn (Release $record): bool =>
                        $record->isAvailable()
                    )
                    ->boolean(),

                TextColumn::make('published_at')
                    ->label(self::tr(
                        'Publication',
                        'Publication'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('available_until')
                    ->label(self::tr(
                        'Expiration',
                        'Expiration'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReleases::route('/'),
            'create' => CreateRelease::route('/create'),
            'view' => ViewRelease::route('/{record}'),
            'edit' => EditRelease::route('/{record}/edit'),
        ];
    }
}