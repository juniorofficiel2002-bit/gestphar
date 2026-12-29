<?php

namespace App\Filament\Support;

use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

final class TrashAction
{
    // ============================================
    // TRADUCTIONS FR / EN
    // ============================================

    private static function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // ACTION DE MISE A LA CORBEILLE
    // ============================================

    
    // GESTPHAR_SQL_ORIGIN_CONTEXT_L09D

    private static ?\Illuminate\Database\Eloquent\Model
        $authorizedOriginRecord = null;

    public static function isSqlOriginAuthorized(
        \Illuminate\Database\Connection $connection,
        mixed $table,
        mixed $id
    ): bool {

        $record = self::$authorizedOriginRecord;

        if ($record === null) {
            return false;
        }

        if (
            config('trash.enabled') !== true
            || config('trash.audit.enabled') !== true
        ) {
            return false;
        }

        $allowed = [
            \App\Models\Media::class => 'media',
            \App\Models\Release::class => 'releases',
            \App\Models\Review::class => 'reviews',
            \App\Models\Testimonial::class => 'testimonials',
        ];

        $class = get_class($record);

        if (
            !isset($allowed[$class])
            || !is_string($table)
            || $allowed[$class] !== $table
            || $record->getTable() !== $table
        ) {
            return false;
        }

        if (
            !$record->exists
            || !$record->trashed()
            || $record->getRawOriginal('deletion_origin') !== null
            || $connection->getDriverName() !== 'sqlite'
            || $record->getConnection() !== $connection
            || $connection->transactionLevel() < 1
            || !$connection->getPdo()->inTransaction()
        ) {
            return false;
        }

        if (
            !is_int($id)
            && !is_string($id)
        ) {
            return false;
        }

        $normalizedId = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if (
            $normalizedId === false
            || (string) $normalizedId !== (string) $id
        ) {
            return false;
        }

        $key = $record->getKeyName();

        if ($record->isDirty($key)) {
            return false;
        }

        $originalId = $record->getRawOriginal($key);

        return $originalId !== null
            && (string) $record->getKey() === (string) $originalId
            && (string) $originalId === (string) $normalizedId;
    }

    public static function moveToTrash(Model $record, ?callable $eligibility = null): bool
    {

                    $resources = [
                        \App\Models\Media::class => 'media',
            \App\Models\Release::class => 'releases',
                        \App\Models\Review::class => 'reviews',
                        \App\Models\Testimonial::class => 'testimonials',
                    ];

                    $resource = $resources[get_class($record)]
                        ?? null;

                    if (
                        $resource === null
                        || !$record->exists
                        || $record->trashed()
                        || $record->isForceDeleting()
                    ) {
                        throw new
                            \Illuminate\Auth\Access\AuthorizationException(
                                'GESTPHAR_TRASH_ACTION_RECORD_INVALID'
                            );
                    }

                    $user = \Filament\Facades\Filament::auth()
                        ->user();

                    if (
                        !$user instanceof \App\Models\User
                        || !(bool) $user->is_admin
                    ) {
                        throw new
                            \Illuminate\Auth\Access\AuthorizationException(
                                'GESTPHAR_TRASH_ACTION_ADMIN_REQUIRED'
                            );
                    }

                    Gate::forUser($user)->authorize(
                        'delete',
                        $record
                    );

                    $rawKey = $record->getRawOriginal(
                        $record->getKeyName()
                    );

                    if (
                        (!is_int($rawKey) && !is_string($rawKey))
                        || $record->isDirty($record->getKeyName())
                    ) {
                        throw new \RuntimeException(
                            'GESTPHAR_TRASH_ACTION_KEY_INVALID'
                        );
                    }

                    $id = filter_var(
                        $rawKey,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if (
                        $id === false
                        || (string) $id !== (string) $rawKey
                    ) {
                        throw new \RuntimeException(
                            'GESTPHAR_TRASH_ACTION_KEY_INVALID'
                        );
                    }

                    $connection = $record->getConnection();

                    if (
                        $connection !==
                            \Illuminate\Support\Facades\DB::connection()
                        || $connection->transactionLevel() !== 0
                        || $connection->getPdo()->inTransaction()
                    ) {
                        throw new \RuntimeException(
                            'GESTPHAR_TRASH_ACTION_CONNECTION_INVALID'
                        );
                    }

                    $preservation = app(
                        \App\Services\TrashFilePreservationService::class
                    );

                    $preservation->assertPreservation(
                        'soft_delete'
                    );

                    $locks = app(
                        \App\Services\TrashLockService::class
                    );

                    $result = $locks->withRecord(
                        $resource,
                        $id,
                        static function () use (
                            $record,
                            $user,
                            $id,
                            $connection,
                            $preservation,
                            $eligibility
                        ): bool {

                            return $connection->transaction(
                                static function () use (
                                    $record,
                                    $user,
                                    $id,
                                    $connection,
                                    $preservation,
                            $eligibility
                                ): bool {

                                    \App\Services\TrashLockService
                                        ::assertActiveDeadline();

                                    $currentUser =
                                        \Filament\Facades\Filament::auth()
                                            ->user();

                                    $freshUser = $user->fresh();

                                    if (
                                        !$currentUser instanceof \App\Models\User
                                        || !$freshUser instanceof \App\Models\User
                                        || (string) $currentUser->getKey()
                                            !== (string) $freshUser->getKey()
                                        || !(bool) $freshUser->is_admin
                                    ) {
                                        throw new
                                            \Illuminate\Auth\Access\AuthorizationException(
                                                'GESTPHAR_TRASH_ACTION_ADMIN_CHANGED'
                                            );
                                    }

                                    $freshRecord = $record->newQuery()
                                        ->useWritePdo()
                                        ->whereKey($id)
                                        ->lockForUpdate()
                                        ->first();

                                    if (
                                        $freshRecord === null
                                        || $freshRecord->trashed()
                                        || $freshRecord->isForceDeleting()
                                        || $freshRecord->getConnection()
                                            !== $connection
                                    ) {
                                        throw new \RuntimeException(
                                            'GESTPHAR_TRASH_ACTION_RECORD_UNAVAILABLE'
                                        );
                                    }

                                    Gate::forUser($freshUser)->authorize(
                                        'delete',
                                        $freshRecord
                                    );

                                    if ($eligibility !== null && !$eligibility($freshRecord)) {
                                        throw new \RuntimeException('GESTPHAR_ROTATION_CANDIDATE_CHANGED');
                                    }

                                    $preservation->assertPreservation(
                                        'soft_delete'
                                    );

                                    if (
                                        $freshRecord instanceof \App\Models\Media
                                        || $freshRecord instanceof \App\Models\Testimonial
                                        || $freshRecord instanceof \App\Models\Release
                                    ) {
                                        $inspection =
                                            $preservation->inspectRecord(
                                                $freshRecord,
                                                'soft_delete'
                                            );

                                        if (
                                            ($inspection['preserve_files'] ?? false)
                                                !== true
                                            || (
                                                $inspection[
                                                    'physical_deletion_authorized'
                                                ] ?? true
                                            ) !== false
                                        ) {
                                            throw new \RuntimeException(
                                                'GESTPHAR_TRASH_ACTION_PRESERVATION_REQUIRED'
                                            );
                                        }
                                    }

                                    \App\Services\TrashLockService
                                        ::assertActiveDeadline();

                                    // GESTPHAR_ADMIN_DELETION_ORIGIN_L09D

                                    if ($freshRecord->delete() !== true) {
                                        throw new \RuntimeException(
                                            'GESTPHAR_TRASH_ACTION_DELETE_FAILED'
                                        );
                                    }

                                    if (self::$authorizedOriginRecord !== null) {

                                        throw new \RuntimeException(
                                            'GESTPHAR_NESTED_ORIGIN_CONTEXT_DENIED'
                                        );
                                    }

                                    self::$authorizedOriginRecord = $freshRecord;

                                    try {

                                        $affected = $connection
                                        ->table($freshRecord->getTable())
                                        ->where(
                                            $freshRecord->getKeyName(),
                                            $id
                                        )
                                        ->whereNotNull('deleted_at')
                                        ->whereNull('deletion_origin')
                                        ->update([
                                            'deletion_origin' => 'admin',
                                        ]);

                                    } finally {

                                        self::$authorizedOriginRecord = null;
                                    }

                                    if ($affected !== 1) {
                                        throw new \RuntimeException(
                                            'GESTPHAR_ADMIN_ORIGIN_WRITE_FAILED'
                                        );
                                    }

                                    $persisted = $freshRecord->newQuery()
                                        ->withTrashed()
                                        ->useWritePdo()
                                        ->whereKey($id)
                                        ->first();

                                    if (
                                        $persisted === null
                                        || !$persisted->trashed()
                                        || $persisted->getRawOriginal(
                                            'deletion_origin'
                                        ) !== 'admin'
                                    ) {
                                        throw new \RuntimeException(
                                            'GESTPHAR_TRASH_ACTION_STATE_INVALID'
                                        );
                                    }

                                    \App\Services\TrashLockService
                                        ::assertActiveDeadline();

                                    return true;
                                }
                            );
                        }
                    );

                    return $result === true;
                    }

    public static function make(): DeleteAction
    {
        return DeleteAction::make()

            // GESTPHAR_FILAMENT_TRASH_ACTION_D02B

            ->using(
                static fn (Model $record): bool => self::moveToTrash($record)
            )


            ->label(fn (): string => self::tr(
                'Mettre à la corbeille',
                'Move to trash'
            ))

            ->icon('heroicon-o-trash')

            ->color('danger')

            ->requiresConfirmation()

            ->modalHeading(fn (): string => self::tr(
                'Mettre à la corbeille',
                'Move to trash'
            ))

            ->modalDescription(fn (): string => self::tr(

                'Voulez-vous placer cet enregistrement dans la corbeille ? '
                . 'Ses données seront conservées pour une restauration ultérieure.',

                'Are you sure you want to move this record to the trash? '
                . 'Its data will be retained for future restoration.'

            ))

            ->modalSubmitActionLabel(
                fn (): string => self::tr(
                    'Mettre à la corbeille',
                    'Move to trash'
                )
            )

            ->modalCancelActionLabel(
                fn (): string => self::tr(
                    'Annuler',
                    'Cancel'
                )
            )

            ->successNotificationTitle(
                fn (): string => self::tr(
                    'Enregistrement placé dans la corbeille',
                    'Record moved to trash'
                )
            )

            ->failureNotificationTitle(
                fn (): string => self::tr(
                    'Impossible de placer cet enregistrement dans la corbeille',
                    'Unable to move this record to the trash'
                )
            )

            ->before(function (Model $record): void {

                Gate::authorize('delete', $record);

                abort_unless(
                    in_array(
                        \Illuminate\Database\Eloquent\SoftDeletes::class,
                        class_uses_recursive($record),
                        true
                    ),
                    403
                );

                abort_if(
                    $record->trashed(),
                    409
                );

            });
    }
}