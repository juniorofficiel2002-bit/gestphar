<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class TrashFileReferenceService
{
    // GESTPHAR_FILE_REFERENCE_REGISTRY_B02B

    private const REFERENCES = [
        'media' => [
            'file_path' => [
                'disk' => 'public',
                'type' => 'path',
            ],
            'url' => [
                'disk' => 'public',
                'type' => 'url',
            ],
        ],

        'testimonials' => [
            'photo_path' => [
                'disk' => 'public',
                'type' => 'path',
            ],
        ],

        'users' => [
            'profile_photo_path' => [
                'disk' => 'public',
                'type' => 'path',
            ],
        ],

        'releases' => [
            'r2_file_path' => [
                'disk' => 'r2',
                'type' => 'path',
            ],
        ],
    ];

    public function registry(): array
    {
        return self::REFERENCES;
    }

    public function supportedDisks(): array
    {
        return ['public', 'r2'];
    }

    public function fieldsForTable(string $table): array
    {
        return self::REFERENCES[$table] ?? [];
    }

    public function fieldsForDisk(string $disk): array
    {
        if (!in_array(
            $disk,
            $this->supportedDisks(),
            true
        )) {
            throw new RuntimeException(
                'GESTPHAR_REFERENCE_DISK_NOT_SUPPORTED'
            );
        }

        $result = [];

        foreach (self::REFERENCES as $table => $fields) {

            foreach ($fields as $field => $definition) {

                if ($definition['disk'] !== $disk) {
                    continue;
                }

                $result[$table][$field] = $definition;
            }
        }

        return $result;
    }

    public function assertRegistryAvailable(): void
    {
        $schema = DB::connection()->getSchemaBuilder();

        foreach (self::REFERENCES as $table => $fields) {

            if (!$schema->hasTable($table)) {

                throw new RuntimeException(
                    "GESTPHAR_REFERENCE_TABLE_MISSING: {$table}"
                );
            }

            if (!$schema->hasColumn($table, 'id')) {

                throw new RuntimeException(
                    "GESTPHAR_REFERENCE_ID_MISSING: {$table}"
                );
            }

            foreach ($fields as $field => $definition) {

                if (!$schema->hasColumn($table, $field)) {

                    throw new RuntimeException(
                        "GESTPHAR_REFERENCE_COLUMN_MISSING: {$table}.{$field}"
                    );
                }

                if (!in_array(
                    $definition['disk'],
                    $this->supportedDisks(),
                    true
                )) {

                    throw new RuntimeException(
                        'GESTPHAR_REFERENCE_INVALID_DISK'
                    );
                }

                if (config(
                    'filesystems.disks.'
                        . $definition['disk']
                        . '.driver'
                ) !== 's3') {

                    throw new RuntimeException(
                        'GESTPHAR_REFERENCE_STORAGE_DRIVER_INVALID'
                    );
                }
            }
        }
    }

    public function referencesForModel(
        Model $record
    ): array {

        $fields = $this->fieldsForTable(
            $record->getTable()
        );

        $references = [];

        foreach ($fields as $field => $definition) {

            $value = $record->getRawOriginal($field);

            if (!is_string($value) || $value === '') {
                continue;
            }

            $references[] = [
                'table' => $record->getTable(),
                'id' => $record->getKey(),
                'field' => $field,
                'disk' => $definition['disk'],
                'type' => $definition['type'],
                'value' => $value,
            ];
        }

        return $references;
    }

    public function inventory(): array
    {
        $this->assertRegistryAvailable();

        $connection = DB::connection();

        $schema = $connection->getSchemaBuilder();

        $result = [];

        foreach (self::REFERENCES as $table => $fields) {

            $softDeletes = $schema->hasColumn(
                $table,
                'deleted_at'
            );

            foreach ($fields as $field => $definition) {

                $query = $connection
                    ->table($table)
                    ->whereNotNull($field)
                    ->where($field, '<>', '');

                $total = (clone $query)->count();

                $active = $total;
                $trashed = 0;

                if ($softDeletes) {

                    $active = (clone $query)
                        ->whereNull('deleted_at')
                        ->count();

                    $trashed = (clone $query)
                        ->whereNotNull('deleted_at')
                        ->count();
                }

                $result[] = [
                    'table' => $table,
                    'field' => $field,
                    'disk' => $definition['disk'],
                    'type' => $definition['type'],
                    'total' => $total,
                    'active' => $active,
                    'trashed' => $trashed,
                ];
            }
        }

        return $result;
    }


    public function resolveRegisteredReference(
        string $table,
        string $field,
        mixed $value
    ): array {

        // GESTPHAR_REFERENCE_INTEGRATION_B05

        $definition = self::REFERENCES[$table][$field]
            ?? null;

        if (
            $definition === null
            || !is_string($value)
            || $value === ''
        ) {

            return [
                'resolved' => false,
                'object' => null,
                'requires_review' => true,
                'physical_deletion_authorized' => false,
            ];
        }

        return app(
            TrashObjectIdentityService::class
        )->resolveReference(
            $definition['disk'],
            $definition['type'],
            $value
        );
    }

    public function canonicalReferencesForModel(
        Model $record
    ): array {

        $references = $this->referencesForModel(
            $record
        );

        $result = [];

        foreach ($references as $reference) {

            $resolution = $this->resolveRegisteredReference(
                $reference['table'],
                $reference['field'],
                $reference['value']
            );

            $result[] = [
                'table' => $reference['table'],
                'id' => $reference['id'],
                'field' => $reference['field'],
                'disk' => $reference['disk'],
                'type' => $reference['type'],
                'resolved' => $resolution['resolved'],
                'object' => $resolution['object'],
                'requires_review' =>
                    $resolution['requires_review'],
                'physical_deletion_authorized' => false,
            ];
        }

        return $result;
    }

    public function canonicalInventory(): array
    {
        $this->assertRegistryAvailable();

        $connection = DB::connection();

        $schema = $connection->getSchemaBuilder();

        $objects = [];

        $unresolved = [];

        $total = 0;

        $resolved = 0;

        $active = 0;

        $trashed = 0;

        foreach (self::REFERENCES as $table => $fields) {

            $softDeletes = $schema->hasColumn(
                $table,
                'deleted_at'
            );

            foreach ($fields as $field => $definition) {

                $columns = [
                    'id',
                    $field,
                ];

                if ($softDeletes) {
                    $columns[] = 'deleted_at';
                }

                $query = $connection
                    ->table($table)
                    ->select($columns)
                    ->whereNotNull($field)
                    ->where($field, '<>', '');

                $query->chunkById(
                    200,
                    function ($rows) use (
                        $table,
                        $field,
                        $definition,
                        $softDeletes,
                        &$objects,
                        &$unresolved,
                        &$total,
                        &$resolved,
                        &$active,
                        &$trashed
                    ): void {

                        foreach ($rows as $row) {

                            $total++;

                            $isTrashed = $softDeletes
                                && $row->deleted_at !== null;

                            if ($isTrashed) {
                                $trashed++;
                            } else {
                                $active++;
                            }

                            $reference = [
                                'table' => $table,
                                'id' => $row->id,
                                'field' => $field,
                                'disk' => $definition['disk'],
                                'type' => $definition['type'],
                                'trashed' => $isTrashed,
                            ];

                            $resolution =
                                $this->resolveRegisteredReference(
                                    $table,
                                    $field,
                                    $row->{$field}
                                );

                            if (!$resolution['resolved']) {

                                $unresolved[] = $reference;

                                continue;
                            }

                            $object = $resolution['object'];

                            $identity = $object['identity'];

                            $resolved++;

                            if (!isset($objects[$identity])) {

                                $objects[$identity] = [
                                    'identity' => $identity,
                                    'reference_count' => 0,
                                    'active_references' => 0,
                                    'trashed_references' => 0,
                                    'references' => [],
                                    'physical_deletion_authorized'
                                        => false,
                                ];
                            }

                            $objects[$identity]
                                ['reference_count']++;

                            if ($isTrashed) {

                                $objects[$identity]
                                    ['trashed_references']++;

                            } else {

                                $objects[$identity]
                                    ['active_references']++;
                            }

                            $objects[$identity]
                                ['references'][] = $reference;
                        }
                    },
                    'id'
                );
            }
        }

        ksort($objects);

        return [
            'total_references' => $total,
            'resolved_references' => $resolved,
            'unresolved_references' => count($unresolved),
            'active_references' => $active,
            'trashed_references' => $trashed,
            'unique_objects' => count($objects),
            'objects' => array_values($objects),
            'unresolved' => $unresolved,
            'reference_coverage_complete' => false,
            'physical_deletion_authorized' => false,
        ];
    }

    public function canonicalSummary(): array
    {
        $inventory = $this->canonicalInventory();

        $shared = 0;

        foreach ($inventory['objects'] as $object) {

            if ($object['reference_count'] > 1) {
                $shared++;
            }
        }

        return [
            'total_references' =>
                $inventory['total_references'],

            'resolved_references' =>
                $inventory['resolved_references'],

            'unresolved_references' =>
                $inventory['unresolved_references'],

            'active_references' =>
                $inventory['active_references'],

            'trashed_references' =>
                $inventory['trashed_references'],

            'unique_objects' =>
                $inventory['unique_objects'],

            'objects_with_multiple_references' =>
                $shared,

            'canonical_identity_available' => true,

            'reference_coverage_complete' => false,

            'physical_deletion_authorized' => false,
        ];
    }

    public function summary(): array
    {
        $inventory = $this->inventory();

        return [
            'registered_tables' => count(
                self::REFERENCES
            ),

            'registered_fields' => count(
                $inventory
            ),

            'supported_disks' =>
                $this->supportedDisks(),

            'total_references' => array_sum(
                array_column($inventory, 'total')
            ),

            'active_references' => array_sum(
                array_column($inventory, 'active')
            ),

            'trashed_references' => array_sum(
                array_column($inventory, 'trashed')
            ),

            'canonical_identity_available' => true,

            'reference_coverage_complete' => false,

            'physical_deletion_authorized' => false,
        ];
    }
}