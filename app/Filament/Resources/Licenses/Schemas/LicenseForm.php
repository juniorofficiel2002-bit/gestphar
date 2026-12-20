<?php

namespace App\Filament\Resources\Licenses\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LicenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->relationship('order', 'id')
                    ->required(),
                TextInput::make('license_key')
                    ->required(),
                TextInput::make('machine_id'),
                TextInput::make('reset_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('max_resets')
                    ->required()
                    ->numeric()
                    ->default(3),
                DateTimePicker::make('last_reset_at'),
                DateTimePicker::make('activated_at'),
            ]);
    }
}
