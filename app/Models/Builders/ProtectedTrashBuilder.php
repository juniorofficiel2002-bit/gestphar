<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Models\Media;
use App\Models\Review;
use App\Models\Testimonial;
use App\Services\TrashDeletionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

class ProtectedTrashBuilder extends Builder
{
    // ============================================
    // MODELES AUTORISES
    // ============================================

    private const PROTECTED_MODELS = [
        Media::class,
        Review::class,
        Testimonial::class,
    ];

    // ============================================
    // SUPPRESSION DE MASSE INTERDITE
    // ============================================

    public function delete()
    {
        throw new AuthorizationException(
            'GESTPHAR_MASS_DELETE_DENIED'
        );
    }

    // ============================================
    // SUPPRESSION DEFINITIVE SECURISEE
    // ============================================

    public function forceDelete()
    {
        $record = $this->getModel();

        if (
            !in_array(
                get_class($record),
                self::PROTECTED_MODELS,
                true
            )
        ) {
            throw new AuthorizationException(
                'GESTPHAR_PROTECTED_MODEL_REQUIRED'
            );
        }

        if (
            !TrashDeletionService::isDeletionAuthorized(
                $record
            )
        ) {
            throw new AuthorizationException(
                'GESTPHAR_MASS_FORCE_DELETE_DENIED'
            );
        }

        if (
            !$record->exists
            || !$record->trashed()
            || !$record->isForceDeleting()
        ) {
            throw new AuthorizationException(
                'GESTPHAR_INVALID_DELETION_STATE'
            );
        }

        $connection = $record->getConnection();

        if ($connection->transactionLevel() < 1) {
            throw new AuthorizationException(
                'GESTPHAR_DELETION_TRANSACTION_REQUIRED'
            );
        }

        if (
            $this->getQuery()->getConnection()
                !== $connection
        ) {
            throw new AuthorizationException(
                'GESTPHAR_DELETION_CONNECTION_MISMATCH'
            );
        }

        $keyName = $record->getKeyName();

        $originalKey = $record->getRawOriginal(
            $keyName
        );

        if (
            $originalKey === null
            || $originalKey === ''
            || $record->isDirty($keyName)
        ) {
            throw new AuthorizationException(
                'GESTPHAR_INVALID_DELETION_KEY'
            );
        }

        // Ne jamais reutiliser les conditions
        // potentiellement multiples du Builder.


        // GESTPHAR_BUILDER_PRESERVATION_C05B

        $preservation = app(
            \App\Services\TrashFilePreservationService::class
        );

        $preservation->assertPreservation(
            'force_delete'
        );

        $inspection = $preservation->inspectRecord(
            $record,
            'force_delete'
        );

        if (
            ($inspection['preserve_files'] ?? false) !== true
            || ($inspection['physical_deletion_authorized'] ?? true)
                !== false
        ) {

            throw new RuntimeException(
                'GESTPHAR_BUILDER_FILE_PRESERVATION_REQUIRED'
            );
        }

        $deleted = $connection
            ->table($record->getTable())
            ->where($keyName, '=', $originalKey)
            ->whereNotNull(
                $record->getDeletedAtColumn()
            )
            ->delete();

        if ($deleted !== 1) {
            throw new RuntimeException(
                'GESTPHAR_UNEXPECTED_DELETION_COUNT'
            );
        }

        return $deleted;
    }

    // ============================================
    // VIDAGE DIRECT INTERDIT
    // ============================================

    
    // GESTPHAR_BUILDER_RESTORE_PROTECTION_L09D

    public function restore()
    {
        throw new AuthorizationException(
            'GESTPHAR_MASS_RESTORE_DENIED'
        );
    }

    public function restoreOrCreate(
        array $attributes = [],
        array $values = []
    ) {
        throw new AuthorizationException(
            'GESTPHAR_RESTORE_OR_CREATE_DENIED'
        );
    }

    public function createOrRestore(
        array $attributes = [],
        array $values = []
    ) {
        throw new AuthorizationException(
            'GESTPHAR_CREATE_OR_RESTORE_DENIED'
        );
    }

    public function truncate()
    {
        throw new AuthorizationException(
            'GESTPHAR_TRUNCATE_DENIED'
        );
    }
}