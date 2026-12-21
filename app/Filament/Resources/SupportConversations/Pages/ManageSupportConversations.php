<?php

namespace App\Filament\Resources\SupportConversations\Pages;

use App\Filament\Resources\SupportConversations\SupportConversationResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSupportConversations extends ManageRecords
{
    protected static string $resource =
        SupportConversationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}