<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class Testimonial extends Model
{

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

    // ============================================
    // CHAMPS AUTORISES
    // ============================================

    protected $fillable = [

        'client_name',

        'content',

        'photo_path',

        'is_published',

    ];

    protected $casts = [

        'is_published' => 'boolean',

    ];

    // ============================================
    // VALIDATION METIER
    // ============================================

    protected static function booted(): void
    {

        // GESTPHAR_TESTIMONIAL_REPLACEMENT_C03

        static::updating(
            static function (self $record): void {

                if (!$record->isDirty('photo_path')) {
                    return;
                }

                $operation = 'file_replacement';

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
                        'GESTPHAR_TESTIMONIAL_REPLACEMENT_PRESERVATION_REQUIRED'
                    );
                }
            }
        );


        // GESTPHAR_TESTIMONIAL_PRESERVATION_C04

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
                        'GESTPHAR_TESTIMONIAL_FILE_PRESERVATION_REQUIRED'
                    );
                }
            }
        );

        static::saving(function (Testimonial $testimonial): void {

            Validator::make(

                $testimonial->getAttributes(),

                [

                    'client_name' => [

                        'required',

                        'string',

                        'max:255',

                    ],

                    'content' => [

                        'required',

                        'string',

                    ],

                    'photo_path' => [

                        'nullable',

                        'string',

                        'max:255',

                    ],

                    'is_published' => [

                        'sometimes',

                        'boolean',

                    ],

                ]

            )->validate();

        });
    }

    // ============================================
    // ETAT DE PUBLICATION
    // ============================================

    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    // ============================================
    // FILTRES ELOQUENT
    // ============================================

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(
            'is_published',
            true
        );
    }

    public function scopeUnpublished(Builder $query): Builder
    {
        return $query->where(
            'is_published',
            false
        );
    }

    // ============================================
    // URL DE LA PHOTO CLOUDFLARE R2
    // ============================================

    public function getPhotoUrlAttribute(): ?string
    {
        if (blank($this->photo_path)) {

            return null;

        }

        if (blank(config('filesystems.disks.public.url'))) {

            return null;

        }

        try {

            return Storage::disk('public')->url(
                $this->photo_path
            );

        } catch (\Throwable $exception) {

            return null;

        }
    }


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
