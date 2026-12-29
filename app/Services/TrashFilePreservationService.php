<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

final class TrashFilePreservationService
{
    // GESTPHAR_FILE_PRESERVATION_C02

    private const OPERATIONS = [
        'soft_delete',
        'bulk_soft_delete',
        'restore',
        'bulk_restore',
        'force_delete',
        'bulk_force_delete',
        'automatic_cleanup',
        'file_replacement',
        'profile_photo_replacement',
        'installer_replacement',
    ];

    private const REQUIRED_SETTINGS = [
        'keep_files_by_default',
        'keep_files_on_restore',
        'keep_files_on_soft_delete',
        'keep_files_on_automatic_cleanup',
        'protect_shared_files',
    ];

    public function supportedOperations(): array
    {
        return self::OPERATIONS;
    }

    public function configuration(): array
    {
        $settings = [];

        foreach (self::REQUIRED_SETTINGS as $key) {

            $settings[$key] = config(
                'trash.storage.' . $key
            ) === true;
        }

        return [
            'settings' => $settings,

            'manual_file_deletion_disabled' =>
                config(
                    'trash.storage.allow_manual_file_deletion'
                ) === false,

            'physical_deletion_authorized' => false,
        ];
    }

    public function assertPreservationConfiguration(): void
    {
        foreach (self::REQUIRED_SETTINGS as $key) {

            if (
                config('trash.storage.' . $key)
                    !== true
            ) {

                throw new RuntimeException(
                    'GESTPHAR_FILE_PRESERVATION_REQUIRED: '
                        . $key
                );
            }
        }

        if (
            config(
                'trash.storage.allow_manual_file_deletion'
            ) !== false
        ) {

            throw new RuntimeException(
                'GESTPHAR_MANUAL_FILE_DELETION_MUST_REMAIN_DISABLED'
            );
        }
    }

    public function decision(
        string $operation
    ): array {

        $known = in_array(
            $operation,
            self::OPERATIONS,
            true
        );

        return [
            'operation' => $operation,

            'known_operation' => $known,

            'preserve_files' => true,

            'physical_deletion_authorized' => false,

            'requires_review' => !$known,

            'reason' => $known
                ? 'file_preservation_required'
                : 'unknown_operation_preserve_by_default',
        ];
    }

    public function mustPreserve(
        string $operation
    ): bool {

        return $this->decision(
            $operation
        )['preserve_files'];
    }

    public function assertPreservation(
        string $operation
    ): void {

        $this->assertPreservationConfiguration();

        if (!in_array(
            $operation,
            self::OPERATIONS,
            true
        )) {

            throw new RuntimeException(
                'GESTPHAR_FILE_PRESERVATION_OPERATION_UNKNOWN'
            );
        }

        if (!$this->mustPreserve($operation)) {

            throw new RuntimeException(
                'GESTPHAR_FILE_PRESERVATION_DENIED'
            );
        }
    }

    public function inspectRecord(
        Model $record,
        string $operation
    ): array {

        $this->assertPreservation($operation);

        $registry = app(
            TrashFileReferenceService::class
        );

        $references = $registry
            ->canonicalReferencesForModel($record);

        $resolved = 0;

        $unresolved = 0;

        foreach ($references as $reference) {

            if ($reference['resolved'] === true) {
                $resolved++;
            } else {
                $unresolved++;
            }
        }

        return [
            'table' => $record->getTable(),

            'record_id' => $record->getKey(),

            'operation' => $operation,

            'reference_count' => count($references),

            'resolved_references' => $resolved,

            'unresolved_references' => $unresolved,

            'references' => $references,

            'preserve_files' => true,

            'requires_review' =>
                $unresolved > 0,

            'reference_coverage_complete' => false,

            'physical_deletion_authorized' => false,
        ];
    }

    public function status(): array
    {
        $configuration = $this->configuration();

        $valid =
            $configuration['manual_file_deletion_disabled']
            && !in_array(
                false,
                $configuration['settings'],
                true
            );

        return [
            'configuration_valid' => $valid,

            'supported_operations' =>
                self::OPERATIONS,

            'default_preservation' => true,

            'unknown_operations_preserved' => true,

            'unresolved_references_preserved' => true,

            'shared_files_preserved' => true,

            'private_installers_preserved' => true,

            'reference_registry_available' =>
                class_exists(
                    TrashFileReferenceService::class
                ),

            'reference_coverage_complete' => false,

            'physical_deletion_authorized' => false,
        ];
    }
}