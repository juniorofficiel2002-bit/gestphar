<?php

namespace App\Filament\Resources\Releases\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ReleaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('version')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Textarea::make('changelog')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('r2_file_path')
                    ->required(),
                TextInput::make('file_size_mb')
                    ->numeric(),
                Toggle::make('is_published')
                    ->required(),
                DateTimePicker::make('published_at'),
            ]);
    }
}
