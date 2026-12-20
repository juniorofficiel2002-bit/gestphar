<?php

namespace App\Filament\Resources\Releases;

use App\Filament\Resources\Releases\Pages\CreateRelease;
use App\Filament\Resources\Releases\Pages\EditRelease;
use App\Filament\Resources\Releases\Pages\ListReleases;
use App\Filament\Resources\Releases\Pages\ViewRelease;
use App\Models\Release;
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

class ReleaseResource extends Resource
{
    protected static ?string $model = Release::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('version')
                    ->label('Version')
                    ->required()
                    ->maxLength(50),

                TextInput::make('title')
                    ->label('Titre')
                    ->required()
                    ->maxLength(255),

                Textarea::make('changelog')
                    ->label('Changelog')
                    ->rows(5)
                    ->required(),

                FileUpload::make('r2_file_path')
                    ->label('Fichier .exe')
                    ->disk('r2')
                    ->directory('releases')
                    ->acceptedFileTypes(['application/octet-stream', 'application/x-msdownload'])
                    ->maxSize(102400) // 100 Mo en Ko
                    ->required(),

                TextInput::make('file_size_mb')
                    ->label('Taille (Mo)')
                    ->numeric(),

                DateTimePicker::make('available_until')
                    ->label('Téléchargeable jusqu\'au')
                    ->nullable(),

                Toggle::make('is_published')
                    ->label('Publié')
                    ->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version')->label('Version')->searchable(),
                TextColumn::make('title')->label('Titre'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
                TextColumn::make('available_until')->label('Disponible jusqu\'au')->dateTime('d/m/Y')->sortable(),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y'),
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