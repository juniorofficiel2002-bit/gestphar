<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {

        abort_unless(
            auth()->check()
            && auth()->user()->is_admin,
            403
        );

        $validated = Validator::make($data, [

            'name' => 'required|string|max:255',

            'phone' => 'nullable|string|max:20',

            'locale' => 'required|in:fr,en',

            'theme' => 'required|in:light,dark',

            'notifications_updates' => 'required|boolean',

        ])->validate();

        $record->update($validated);

        return $record;
    }
}