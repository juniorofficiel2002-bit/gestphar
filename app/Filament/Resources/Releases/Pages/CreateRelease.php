<?php

namespace App\Filament\Resources\Releases\Pages;

use App\Filament\Resources\Releases\ReleaseResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CreateRelease extends CreateRecord
{
    protected static string $resource = ReleaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        abort_unless(
            auth()->check() && auth()->user()->is_admin,
            403
        );

        $path = $data['r2_file_path'] ?? '';

        if (
            !str_starts_with($path, 'releases/')
            || str_contains($path, '..')
            || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'exe'
        ) {
            throw ValidationException::withMessages([
                'r2_file_path' => 'Installateur invalide.',
            ]);
        }

        try {
            $disk = Storage::disk('r2');

            $data['file_size_mb'] = round(
                $disk->size($path) / 1048576,
                2
            );

        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'r2_file_path' => 'Impossible de vérifier le fichier sur Cloudflare R2.',
            ]);
        }

        if (!empty($data['is_published'])) {
            $data['published_at'] ??= now();
        }

        return $data;
    }
}