<?php

namespace App\Filament\Resources\Licenses\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LicenseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('order.id')
                    ->label('Order'),
                TextEntry::make('license_key'),
                TextEntry::make('machine_id')
                    ->placeholder('-'),
                TextEntry::make('reset_count')
                    ->numeric(),
                TextEntry::make('max_resets')
                    ->numeric(),
                TextEntry::make('last_reset_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('activated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
