<?php

namespace App\Filament\Resources\Releases\Schemas;

use App\Filament\Resources\Releases\ReleaseResource;
use Filament\Schemas\Schema;

class ReleaseForm
{
    public static function configure(
        Schema $schema
    ): Schema {

        return ReleaseResource::form(
            $schema
        );
    }
}