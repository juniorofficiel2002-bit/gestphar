<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Pages\ViewMedia;
use App\Models\Media;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')->label('Type')->options(['image' => 'Image', 'video' => 'Vidéo'])->required(),
                TextInput::make('title')->label('Titre')->required()->maxLength(255),
                Textarea::make('description')->label('Description')->rows(3),

                // ✅ Stockage local (public)
                FileUpload::make('file_path')
                    ->label('Fichier')
                    ->disk('public')
                    ->directory('media')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'video/mp4'])
                    ->maxSize(102400) // 100 Mo (à ajuster selon PHP)
                    ->required(),

                Toggle::make('is_published')->label('Publié')->default(true),
                TextInput::make('sort_order')->label('Ordre d\'affichage')->numeric()->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Titre')->searchable(),
                TextColumn::make('type')->label('Type')->badge(),
                IconColumn::make('is_published')->label('Publié')->boolean(),
                TextColumn::make('sort_order')->label('Ordre')->sortable(),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y'),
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