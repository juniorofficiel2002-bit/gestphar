<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Media;
use App\Models\Review;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class TrashStorageService
{
    // ============================================
    // RESSOURCES AUTORISEES
    // ============================================

    private const ALLOWED_MODELS = [
        Review::class,
        Testimonial::class,
        Media::class,
    ];

    // ============================================
    // REFERENCES CONNUES DES FICHIERS PUBLICS
    // ============================================

    private const REFERENCE_FIELDS = [

        'users' => [
            'profile_photo_path',
        ],

        'testimonials' => [
            'photo_path',
        ],

        'media' => [
            'file_path',
            'url',
        ],

    ];

    // ============================================
    // EXTENSIONS AUTORISEES
    // ============================================

    private const ALLOWED_EXTENSIONS = [

        'jpg',
        'jpeg',
        'png',
        'webp',
        'gif',
        'avif',
        'mp4',
        'webm',
        'mov',
        'm4v',

    ];

    // ============================================
    // REPERTOIRES AUTORISES
    // ============================================

    private const ALLOWED_PREFIXES = [

        'testimonials/',
        'media/images/',
        'media/videos/',

    ];

    // ============================================
    // CONFIGURATION
    // ============================================

    public function manualDeletionEnabled(): bool
    {
        return config('trash.enabled', false) === true

            && config(
                'trash.storage.allow_manual_file_deletion',
                false
            ) === true;
    }

    public function keepFilesByDefault(): bool
    {
        return config(
            'trash.storage.keep_files_by_default',
            true
        ) === true;
    }

    public function keepFilesOnAutomaticCleanup(): bool
    {
        return config(
            'trash.storage.keep_files_on_automatic_cleanup',
            true
        ) === true;
    }

    // ============================================
    // VALIDATION DU DISQUE
    // ============================================

    public function isAllowedDisk(string $disk): bool
    {
        return $disk === 'public'

            && in_array(
                $disk,
                config('trash.storage.allowed_disks', []),
                true
            )

            && config(
                "filesystems.disks.{$disk}.driver"
            ) === 's3';
    }

    // ============================================
    // VALIDATION DU CHEMIN
    // ============================================

    public function isSafePath(string $path): bool
    {
        if (
            $path === ''

            || strlen($path) > 1024

            || trim($path) !== $path

            || str_starts_with($path, '/')

            || str_contains($path, '\\')

            || str_contains($path, '..')

            || str_contains($path, '://')

            || str_contains($path, '//')
        ) {
            return false;
        }

        if (!preg_match(
            '/^[a-zA-Z0-9_\/.-]+$/D',
            $path
        )) {
            return false;
        }

        $extension = strtolower(
            pathinfo($path, PATHINFO_EXTENSION)
        );

        if (!in_array(
            $extension,
            self::ALLOWED_EXTENSIONS,
            true
        )) {
            return false;
        }

        foreach (self::ALLOWED_PREFIXES as $prefix) {

            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    // ============================================
    // FICHIERS ASSOCIES A UN ELEMENT
    // ============================================

    public function filesFor(Model $record): array
    {
        if (!in_array(
            get_class($record),
            self::ALLOWED_MODELS,
            true
        )) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_STORAGE_MODEL_NOT_ALLOWED'
            );
        }

        $fields = match (true) {

            $record instanceof Testimonial => [
                'photo_path',
            ],

            $record instanceof Media => [
                'file_path',
            ],

            default => [],

        };

        $files = [];

        foreach ($fields as $field) {

            $path = $record->getAttribute($field);

            if (!is_string($path) || $path === '') {
                continue;
            }

            $files[] = [

                'field' => $field,

                'disk' => 'public',

                'path' => $path,

                'safe_path' => $this->isSafePath($path),

            ];
        }

        return $files;
    }

    // ============================================
    // RECHERCHE DES REFERENCES CONNUES
    // ============================================
    //
    // Utilisation directe de Query Builder pour
    // inclure les enregistrements actifs et supprimes.
    //
    // Aucune modification de la base.
    // ============================================

    public function references(
        string $disk,
        string $path,
        ?Model $excluding = null
    ): array {

        if (!$this->isAllowedDisk($disk)) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_STORAGE_DISK_NOT_ALLOWED'
            );
        }

        if (!$this->isSafePath($path)) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_STORAGE_UNSAFE_PATH'
            );
        }

        $identity = (new TrashObjectIdentityService())->identifyPath($disk, $path)['identity'];
        $inventory = (new TrashFileReferenceService())->canonicalInventory();
        if ($inventory['unresolved_references'] !== 0) {
            throw new RuntimeException('GESTPHAR_TRASH_STORAGE_UNRESOLVED_REFERENCES');
        }
        $references = [];
        foreach ($inventory['objects'] as $object) {
            if ($object['identity'] !== $identity) {
                continue;
            }
            foreach ($object['references'] as $reference) {
                if ($excluding instanceof Model && $excluding->exists
                    && $excluding->getTable() === $reference['table']
                    && (string) $excluding->getKey() === (string) $reference['id']) {
                    continue;
                }
                $references[] = $reference;
            }
        }
        return $references;
    }

    // ============================================
    // DETECTION DES FICHIERS PARTAGES
    // ============================================

    public function isShared(
        string $disk,
        string $path,
        ?Model $excluding = null
    ): bool {

        return count(

            $this->references(
                $disk,
                $path,
                $excluding
            )

        ) > 0;
    }

    // ============================================
    // VERIFICATION DE L'EXISTENCE DU FICHIER
    // ============================================

    public function fileExists(
        string $disk,
        string $path
    ): bool {

        if (
            !$this->isAllowedDisk($disk)

            || !$this->isSafePath($path)
        ) {
            return false;
        }

        return Storage::disk($disk)
            ->fileExists($path);
    }

    // ============================================
    // EMPREINTE SHA256 PAR FLUX
    // ============================================

    public function checksum(
        string $disk,
        string $path
    ): string {

        if (
            !$this->isAllowedDisk($disk)

            || !$this->isSafePath($path)
        ) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_STORAGE_INVALID_FILE'
            );
        }

        $stream = Storage::disk($disk)
            ->readStream($path);

        if (!is_resource($stream)) {

            throw new RuntimeException(
                'GESTPHAR_TRASH_STORAGE_UNREADABLE_FILE'
            );
        }

        try {

            $context = hash_init('sha256');

            if (hash_update_stream(
                $context,
                $stream
            ) === false) {

                throw new RuntimeException(
                    'GESTPHAR_TRASH_STORAGE_CHECKSUM_FAILED'
                );
            }

            return hash_final($context);

        } finally {

            fclose($stream);
        }
    }

    // ============================================
    // INSPECTION D'UN FICHIER
    // ============================================

    public function inspect(
        string $disk,
        string $path,
        ?Model $excluding = null
    ): array {

        $result = [

            'disk' => $disk,

            'path' => $path,

            'allowed_disk' => $this->isAllowedDisk($disk),

            'safe_path' => $this->isSafePath($path),

            'exists' => null,

            'size' => null,

            'references' => [],

            'reference_count' => null,

            'shared' => null,

            'candidate_for_deletion' => false,

            'deletion_authorized' => false,

            'reason' => null,

        ];

        if (!$result['allowed_disk']) {

            $result['reason'] = 'disk_not_allowed';

            return $result;
        }

        if (!$result['safe_path']) {

            $result['reason'] = 'unsafe_path';

            return $result;
        }

        try {

            $references = $this->references(

                $disk,

                $path,

                $excluding

            );

            $result['references'] = $references;

            $result['reference_count'] = count($references);

            $result['shared'] = count($references) > 0;

            $storage = Storage::disk($disk);

            $result['exists'] = $storage->fileExists($path);

            if ($result['exists']) {

                $result['size'] = $storage->size($path);
            }

            if ($result['shared']) {

                $result['reason'] = 'file_still_referenced';

                return $result;
            }

            if (!$result['exists']) {

                $result['reason'] = 'file_not_found';

                return $result;
            }

            if (!$this->manualDeletionEnabled()) {

                $result['reason'] = 'manual_deletion_disabled';

                return $result;
            }

            $result['candidate_for_deletion'] = true;

            $result['reason'] = 'requires_final_verification';

            return $result;

        } catch (Throwable $exception) {

            $result['candidate_for_deletion'] = false;

            $result['deletion_authorized'] = false;

            $result['reason'] = 'verification_failed';

            return $result;
        }
    }

    // ============================================
    // SIMULATION POUR UN ELEMENT
    // ============================================

    public function simulate(Model $record): array
    {
        $files = [];

        foreach ($this->filesFor($record) as $file) {

            $files[] = $this->inspect(

                $file['disk'],

                $file['path'],

                $record

            );
        }

        return [

            'simulation' => true,

            'model' => class_basename($record),

            'record_id' => $record->getKey(),

            'trashed' => $record->trashed(),

            'files' => $files,

            'files_count' => count($files),

            'shared_files' => count(

                array_filter(

                    $files,

                    fn (array $file): bool =>

                        $file['shared'] === true

                )

            ),

            'deletion_candidates' => count(

                array_filter(

                    $files,

                    fn (array $file): bool =>

                        $file['candidate_for_deletion'] === true

                )

            ),

            'deleted_files' => 0,

            'r2_modified' => false,

            'database_modified' => false,

        ];
    }
}