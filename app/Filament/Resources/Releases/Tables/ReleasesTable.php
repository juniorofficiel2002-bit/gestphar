<?php

namespace App\Filament\Resources\Releases\Tables;

use App\Filament\Resources\Releases\ReleaseResource;
use Filament\Tables\Table;

class ReleasesTable
{
    // ============================================
    // CONFIGURATION CENTRALISEE DU TABLEAU
    // ============================================

    public static function configure(
        Table $table
    ): Table {

        return ReleaseResource::table(
            $table
        );
    }
}