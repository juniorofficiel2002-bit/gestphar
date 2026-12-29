<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{

    protected static function booted(): void
    {
        
        // GESTPHAR_MEDIA_REPLACEMENT_B03B

        static::updating(
            static function (self $record): void {

                if (!$record->isDirty([
                    'file_path',
                    'url',
                ])) {
                    return;
                }

                $preservation = app(
                    \App\Services\TrashFilePreservationService::class
                );

                $preservation->assertPreservation(
                    'file_replacement'
                );

                $inspection = $preservation->inspectRecord(
                    $record,
                    'file_replacement'
                );

                if (
                    ($inspection['preserve_files'] ?? false)
                        !== true
                    || ($inspection['physical_deletion_authorized'] ?? true)
                        !== false
                ) {
                    throw new \RuntimeException(
                        'GESTPHAR_MEDIA_REPLACEMENT_PRESERVATION_REQUIRED'
                    );
                }

                // Previous references are inspected through
                // getRawOriginal() by the central registry.
                // No previous object is removed or overwritten.
            }
        );

// GESTPHAR_MEDIA_PRESERVATION_C03

        static::deleting(
            static function (self $record): void {

                $operation = $record->isForceDeleting()
                    ? 'force_delete'
                    : 'soft_delete';

                $preservation = app(
                    \App\Services\TrashFilePreservationService::class
                );

                $preservation->assertPreservation(
                    $operation
                );

                $inspection = $preservation->inspectRecord(
                    $record,
                    $operation
                );

                if (
                    ($inspection['preserve_files'] ?? false)
                        !== true
                    || ($inspection['physical_deletion_authorized'] ?? true)
                        !== false
                ) {

                    throw new \RuntimeException(
                        'GESTPHAR_MEDIA_FILE_PRESERVATION_REQUIRED'
                    );
                }
            }
        );
    }



    use \Illuminate\Database\Eloquent\SoftDeletes,
        \App\Models\Concerns\ProtectsPermanentDeletion {

        \App\Models\Concerns\ProtectsPermanentDeletion::forceDelete
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \App\Models\Concerns\ProtectsPermanentDeletion::forceDeleteQuietly
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \Illuminate\Database\Eloquent\SoftDeletes::forceDelete
            as private performProtectedForceDelete;

        \App\Models\Concerns\ProtectsPermanentDeletion::restore
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \App\Models\Concerns\ProtectsPermanentDeletion::restoreQuietly
            insteadof \Illuminate\Database\Eloquent\SoftDeletes;

        \Illuminate\Database\Eloquent\SoftDeletes::restore
            as private performProtectedRestore;
    }
    protected $fillable = [
        'type', 'title', 'description', 'file_path', 'url', 'is_published', 'sort_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];


    // ============================================
    // BUILDER SECURISE DE LA CORBEILLE
    // ============================================

    public function newEloquentBuilder($query)
    {
        return new \App\Models\Builders\ProtectedTrashBuilder(
            $query
        );
    }

}
