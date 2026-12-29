<?php

namespace App\Filament\Resources\Releases\Pages;

use App\Filament\Resources\Releases\ReleaseResource;
use App\Models\Release;
use App\Models\User;

use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

use Throwable;

class EditRelease extends EditRecord
{
    protected static string $resource =
        ReleaseResource::class;

    // ============================================
    // TRADUCTION
    // ============================================

    private function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // AUTORISATION ADMINISTRATIVE
    // ============================================

    private function ensureAdmin(): void
    {
        $user = auth()->user();

        abort_unless(

            $user instanceof User

            && User::query()

                ->whereKey($user->getKey())

                ->where('is_admin', true)

                ->exists(),

            403

        );
    }

    // ============================================
    // ACTIONS ADMINISTRATIVES
    // ============================================

    protected function getHeaderActions(): array
    {
        return [

            ViewAction::make(),

        ];
    }

    // ============================================
    // VALIDATION AVANT MODIFICATION
    // ============================================

    protected function mutateFormDataBeforeSave(
        array $data
    ): array {

        $this->ensureAdmin();

        $record = $this->getRecord();

        abort_unless(
            $record instanceof Release,
            404
        );

        // ========================================
        // 01. VALIDATION DE LA VERSION
        // ========================================

        $version = trim(

            (string) (

                $data['version']

                ?? $record->version

            )

        );

        if (!Release::validVersion($version)) {

            throw ValidationException::withMessages([

                'version' => $this->tr(

                    'Numéro de version invalide.',

                    'Invalid version number.'

                ),

            ]);
        }

        $data['version'] = $version;

        // ========================================
        // 02. VALIDATION CENTRALISEE DU CHEMIN
        // ========================================

        $path = $data['r2_file_path']

            ?? $record->r2_file_path;

        $candidate = new Release();

        $candidate->forceFill([

            'r2_file_path' => $path,

        ]);

        if (!$candidate->hasValidInstallerPath()) {

            throw ValidationException::withMessages([

                'r2_file_path' => $this->tr(

                    'Installateur invalide.',

                    'Invalid installer.'

                ),

            ]);
        }

        // ========================================
        // 03. VERIFICATION DU FICHIER R2
        // ========================================

        try {

            $disk = Storage::disk('r2');

            if (!$disk->exists($path)) {

                throw new \RuntimeException(
                    'RELEASE_FILE_NOT_FOUND'
                );
            }

            $size = $disk->size($path);

            if (

                $size <= 0

                || $size > 104857600

            ) {

                throw new \RuntimeException(
                    'RELEASE_FILE_SIZE_INVALID'
                );
            }

            $data['file_size_mb'] = round(

                $size / 1048576,

                2

            );

        } catch (Throwable $exception) {

            Log::warning(

                'GESTPHAR: release file verification failed.',

                [

                    'release_id' =>
                        $record->getKey(),

                    'exception' =>
                        get_class($exception),

                ]

            );

            throw ValidationException::withMessages([

                'r2_file_path' => $this->tr(

                    'Impossible de vérifier l’installateur sur Cloudflare R2.',

                    'Unable to verify the installer on Cloudflare R2.'

                ),

            ]);
        }

        // ========================================
        // 04. PUBLICATION
        // ========================================

        if (!empty($data['is_published'])) {

            $data['published_at'] ??=

                $record->published_at

                ?? now();

        }

        return $data;
    }
}