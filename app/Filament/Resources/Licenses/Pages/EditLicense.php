<?php

namespace App\Filament\Resources\Licenses\Pages;

use App\Filament\Resources\Licenses\LicenseResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class EditLicense extends EditRecord
{
    protected static string $resource = LicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        abort_unless(
            auth()->check() && auth()->user()->is_admin,
            403
        );

        return Validator::make($data, [
            'max_resets' => [
                'required',
                'integer',
                'min:0',
                'max:100',
            ],
        ])->validate();
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        abort_unless(
            auth()->check() && auth()->user()->is_admin,
            403
        );

        $validated = Validator::make($data, [
            'max_resets' => [
                'required',
                'integer',
                'min:0',
                'max:100',
            ],
        ])->validate();

        $record->update([
            'max_resets' => $validated['max_resets'],
        ]);

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', [
            'record' => $this->getRecord(),
        ]);
    }
}