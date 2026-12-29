<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\TrashDeletionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

trait ProtectsPermanentDeletion
{
    // ============================================
    // INITIALISATION DE LA PROTECTION
    // ============================================

    public static function bootProtectsPermanentDeletion(): void
    {
        static::forceDeleting(
            static function (Model $record): void {

                $record->assertPermanentDeletionAllowed();

            }
        );
    }

    // ============================================
    // VERIFICATION DE LA SUPPRESSION DEFINITIVE
    // ============================================

    protected function assertPermanentDeletionAllowed(): void
    {
        // ========================================
        // 01. ACTIVATION GENERALE
        // ========================================

        if (
            config('trash.enabled', false) !== true

            || config(
                'trash.force_delete.enabled',
                false
            ) !== true
        ) {

            throw new AuthorizationException(
                'GESTPHAR_PERMANENT_DELETION_DISABLED'
            );
        }

        // ========================================
        // 02. PROTECTION DES ELEMENTS ACTIFS
        // ========================================

        if (
            !$this->exists

            || !$this->trashed()
        ) {

            throw new AuthorizationException(
                'GESTPHAR_ACTIVE_RECORD_PROTECTED'
            );
        }

        // ========================================
        // 03. TRANSACTION OBLIGATOIRE
        // ========================================

        if (
            $this->getConnection()
                ->transactionLevel() < 1
        ) {

            throw new AuthorizationException(
                'GESTPHAR_DELETION_TRANSACTION_REQUIRED'
            );
        }

        // ========================================
        // 04. AUTORISATION INTERNE DU SERVICE
        // ========================================

        if (
            !TrashDeletionService::isDeletionAuthorized(
                $this
            )
        ) {

            throw new AuthorizationException(
                'GESTPHAR_DIRECT_FORCE_DELETE_DENIED'
            );
        }
    }

    // ============================================
    // PROTECTION DES APPELS DIRECTS
    // ============================================


    // ============================================
    // GESTPHAR_QUIET_DELETION_PROTECTION_C05C
    // ============================================

    public function delete()
    {
        $dispatcher = static::getEventDispatcher();

        if (
            $dispatcher === null
            || $dispatcher instanceof
                \Illuminate\Events\NullDispatcher
            || $dispatcher !== app('events')
        ) {

            throw new AuthorizationException(
                'GESTPHAR_DELETION_EVENTS_REQUIRED'
            );
        }

        if ($this->isForceDeleting()) {

            $this->assertPermanentDeletionAllowed();
        }

        $operation = $this->isForceDeleting()
            ? 'force_delete'
            : 'soft_delete';

        $preservation = app(
            \App\Services\TrashFilePreservationService::class
        );

        $preservation->assertPreservation(
            $operation
        );

        if (
            in_array(
                get_class($this),
                [
                    \App\Models\Media::class,
                    \App\Models\Testimonial::class,
                ],
                true
            )
            && $this->exists
        ) {

            $inspection = $preservation->inspectRecord(
                $this,
                $operation
            );

            if (
                ($inspection['preserve_files'] ?? false)
                    !== true
                || ($inspection['physical_deletion_authorized'] ?? true)
                    !== false
            ) {

                throw new AuthorizationException(
                    'GESTPHAR_MODEL_FILE_PRESERVATION_REQUIRED'
                );
            }
        }

        return parent::delete();
    }

    
    // GESTPHAR_DIRECT_RESTORE_PROTECTION_L09D

    public function restore()
    {
        $dispatcher = static::getEventDispatcher();

        if (
            $dispatcher === null
            || $dispatcher instanceof
                \Illuminate\Events\NullDispatcher
            || $dispatcher !== app('events')
        ) {
            throw new AuthorizationException(
                'GESTPHAR_RESTORE_EVENTS_REQUIRED'
            );
        }

        if (
            !\App\Services\TrashService::isRestorationAuthorized($this)
            || !$this->exists
            || !$this->trashed()
            || $this->getRawOriginal('deletion_origin') !== 'admin'
        ) {
            throw new AuthorizationException(
                'GESTPHAR_DIRECT_RESTORE_DENIED'
            );
        }

        $preservation = app(
            \App\Services\TrashFilePreservationService::class
        );

        $preservation->assertPreservation('restore');

        $inspection = $preservation->inspectRecord(
            $this,
            'restore'
        );

        if (
            ($inspection['preserve_files'] ?? false) !== true
            || ($inspection['physical_deletion_authorized'] ?? true)
                !== false
        ) {
            throw new AuthorizationException(
                'GESTPHAR_RESTORE_FILE_PRESERVATION_REQUIRED'
            );
        }

        $this->setAttribute('deletion_origin', null);

        return $this->performProtectedRestore();
    }

    public function restoreQuietly()
    {
        throw new AuthorizationException(
            'GESTPHAR_QUIET_RESTORE_DENIED'
        );
    }

    public function deleteQuietly()
    {
        throw new AuthorizationException(
            'GESTPHAR_QUIET_DELETE_DENIED'
        );
    }

    public function forceDelete()
    {
        $this->assertPermanentDeletionAllowed();

        return $this->performProtectedForceDelete();
    }

    // ============================================
    // SUPPRESSION SANS EVENEMENTS INTERDITE
    // ============================================

    public function forceDeleteQuietly()
    {
        throw new AuthorizationException(
            'GESTPHAR_QUIET_FORCE_DELETE_DENIED'
        );
    }
}