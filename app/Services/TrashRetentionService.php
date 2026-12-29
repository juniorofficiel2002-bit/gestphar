<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Media;
use App\Models\Review;
use App\Models\Testimonial;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class TrashRetentionService
{
    // ============================================
    // RESSOURCES STRICTEMENT AUTORISEES
    // ============================================

    private const ALLOWED_MODELS = [

        'reviews' => Review::class,

        'testimonials' => Testimonial::class,

        'media' => Media::class,
        'releases' => \App\Models\Release::class,

    ];

    // ============================================
    // ACTIVATION DE LA CORBEILLE
    // ============================================

    public function enabled(): bool
    {
        return config('trash.enabled', false) === true;
    }

    // ============================================
    // ACTIVATION DU NETTOYAGE AUTOMATIQUE
    // ============================================

    public function automaticCleanupEnabled(): bool
    {
        return $this->enabled()

            && config(
                'trash.retention.automatic_cleanup',
                false
            ) === true;
    }

    // ============================================
    // DUREE MINIMALE DE CONSERVATION
    // ============================================

    public function minimumDays(): int
    {
        return max(

            1,

            (int) config(
                'trash.retention.minimum_days',
                7
            )

        );
    }

    // ============================================
    // DUREE MAXIMALE DE CONSERVATION
    // ============================================

    public function maximumDays(): int
    {
        return max(

            $this->minimumDays(),

            (int) config(
                'trash.retention.maximum_days',
                365
            )

        );
    }

    // ============================================
    // DUREE EFFECTIVE DE CONSERVATION
    // ============================================

    public function retentionDays(): int
    {
        return max(

            $this->minimumDays(),

            min(

                $this->maximumDays(),

                (int) config(
                    'trash.retention.days',
                    90
                )

            )

        );
    }

    // ============================================
    // DELAI D'AVERTISSEMENT
    // ============================================

    public function warningDays(): int
    {
        return max(

            1,

            min(

                $this->retentionDays(),

                (int) config(
                    'trash.retention.warning_days',
                    7
                )

            )

        );
    }

    // ============================================
    // TAILLE DES LOTS DE NETTOYAGE
    // ============================================

    public function batchSize(): int
    {
        return max(

            1,

            min(

                500,

                (int) config(
                    'trash.retention.batch_size',
                    100
                )

            )

        );
    }

    // ============================================
    // HEURE DU NETTOYAGE
    // ============================================

    public function cleanupTime(): string
    {
        $time = (string) config(
            'trash.retention.cleanup_time',
            '03:00'
        );

        if (!preg_match(
            '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',
            $time
        )) {

            return '03:00';
        }

        return $time;
    }

    // ============================================
    // RESSOURCES DISPONIBLES
    // ============================================

    public function resources(): array
    {
        if (!$this->enabled()) {

            return [];
        }

        $configured = config(
            'trash.resources',
            []
        );

        $resources = [];

        foreach (self::ALLOWED_MODELS as $key => $class) {

            $configuration = $configured[$key] ?? null;

            if (!is_array($configuration)) {

                continue;
            }

            if (
                ($configuration['enabled'] ?? false)
                !== true
            ) {

                continue;
            }

            if (
                ($configuration['model'] ?? null)
                !== $class
            ) {

                continue;
            }

            if (!class_exists($class)) {

                throw new RuntimeException(

                    "Trash model unavailable: {$key}"

                );
            }

            if (!in_array(

                SoftDeletes::class,

                class_uses_recursive($class),

                true

            )) {

                throw new RuntimeException(

                    "SoftDeletes unavailable: {$key}"

                );
            }

            $model = new $class();

            $schema = Schema::connection(
                $model->getConnectionName()
                    ?? config('database.default')
            );

            if (!$schema->hasTable(
                $model->getTable()
            )) {

                throw new RuntimeException(

                    "Trash table unavailable: {$key}"

                );
            }

            if (!$schema->hasColumn(

                $model->getTable(),

                $model->getDeletedAtColumn()

            )) {

                throw new RuntimeException(

                    "Deletion date unavailable: {$key}"

                );
            }

            $resources[$key] = $configuration;
        }

        return $resources;
    }

    // ============================================
    // VALIDATION D'UNE RESSOURCE
    // ============================================

    private function resource(string $key): array
    {
        $resources = $this->resources();

        if (!isset($resources[$key])) {

            throw new RuntimeException(

                'GESTPHAR_TRASH_RESOURCE_NOT_ALLOWED'

            );
        }

        return $resources[$key];
    }

    // ============================================
    // DATE DE REFERENCE
    // ============================================

    private function referenceDate(

        ?CarbonImmutable $reference = null

    ): CarbonImmutable {

        return $reference ?? CarbonImmutable::now();
    }

    // ============================================
    // DATE LIMITE D'EXPIRATION
    // ============================================

    public function expirationCutoff(

        ?CarbonImmutable $reference = null

    ): CarbonImmutable {

        return $this->referenceDate($reference)

            ->subDays(

                $this->retentionDays()

            );
    }

    // ============================================
    // DATE LIMITE D'AVERTISSEMENT
    // ============================================

    public function warningCutoff(

        ?CarbonImmutable $reference = null

    ): CarbonImmutable {

        return $this->referenceDate($reference)

            ->addDays(

                $this->warningDays()

            )

            ->subDays(

                $this->retentionDays()

            );
    }

    // ============================================
    // DATE D'EXPIRATION D'UN ELEMENT
    // ============================================

    public function expirationDate(

        Model $record

    ): ?CarbonImmutable {

        if (!in_array(

            get_class($record),

            self::ALLOWED_MODELS,

            true

        )) {

            throw new RuntimeException(

                'GESTPHAR_TRASH_MODEL_NOT_ALLOWED'

            );
        }

        $deletedAt = $record->getAttribute(

            $record->getDeletedAtColumn()

        );

        if ($deletedAt === null) {

            return null;
        }

        return CarbonImmutable::parse($deletedAt)

            ->addDays(

                $this->retentionDays()

            );
    }

    // ============================================
    // VERIFICATION DE L'EXPIRATION
    // ============================================

    public function isExpired(

        Model $record,

        ?CarbonImmutable $reference = null

    ): bool {

        $expiration = $this->expirationDate(
            $record
        );

        if ($expiration === null) {

            return false;
        }

        return $expiration->lessThanOrEqualTo(

            $this->referenceDate($reference)

        );
    }

    // ============================================
    // NOMBRE DE JOURS RESTANTS
    // ============================================

    public function remainingDays(

        Model $record,

        ?CarbonImmutable $reference = null

    ): ?int {

        $expiration = $this->expirationDate(
            $record
        );

        if ($expiration === null) {

            return null;
        }

        $seconds = $expiration->getTimestamp()

            - $this->referenceDate($reference)
                ->getTimestamp();

        return max(

            0,

            (int) ceil($seconds / 86400)

        );
    }

    // ============================================
    // EXPIRATION PROCHE
    // ============================================

    public function isExpiringSoon(

        Model $record,

        ?CarbonImmutable $reference = null

    ): bool {

        $reference = $this->referenceDate(
            $reference
        );

        $expiration = $this->expirationDate(
            $record
        );

        if ($expiration === null) {

            return false;
        }

        return $expiration->greaterThan($reference)

            && $expiration->lessThanOrEqualTo(

                $reference->addDays(

                    $this->warningDays()

                )

            );
    }

    // ============================================
    // ETAT DE CONSERVATION
    // ============================================

    public function expirationStatus(

        Model $record,

        ?CarbonImmutable $reference = null

    ): string {

        $reference = $this->referenceDate(
            $reference
        );

        $remaining = $this->remainingDays(

            $record,

            $reference

        );

        if ($remaining === null) {

            return 'active';
        }

        return match (true) {

            $this->isExpired(
                $record,
                $reference
            ) => 'expired',

            $remaining >= 31 => 'safe',

            $remaining >= 15 => 'normal',

            $remaining >= 7 => 'warning',

            default => 'urgent',

        };
    }

    // ============================================
    // COULEUR D'EXPIRATION
    // ============================================

    public function expirationColor(

        Model $record,

        ?CarbonImmutable $reference = null

    ): string {

        $status = $this->expirationStatus(

            $record,

            $reference

        );

        return (string) config(

            "trash.expiration_colors.{$status}.color",

            'gray'

        );
    }

    // ============================================
    // STATISTIQUES D'UNE RESSOURCE
    // ============================================

    public function resourceStatistics(

        string $key,

        ?CarbonImmutable $reference = null

    ): array {

        $configuration = $this->resource($key);

        $class = $configuration['model'];

        $reference = $this->referenceDate(
            $reference
        );

        $model = new $class();

        $column = $model->getDeletedAtColumn();

        $expirationCutoff = $this->expirationCutoff(
            $reference
        );

        $warningCutoff = $this->warningCutoff(
            $reference
        );

        $total = $class::onlyTrashed()

            ->count();

        $expired = $class::onlyTrashed()

            ->where(
                $column,
                '<=',
                $expirationCutoff
            )

            ->count();

        $expiringSoon = $class::onlyTrashed()

            ->where(
                $column,
                '>',
                $expirationCutoff
            )

            ->where(
                $column,
                '<=',
                $warningCutoff
            )

            ->count();

        return [

            'resource' => $key,

            'total' => $total,

            'expired' => $expired,

            'expiring_soon' => $expiringSoon,

            'protected' => max(
                0,
                $total - $expired
            ),

        ];
    }

    // ============================================
    // STATISTIQUES GENERALES
    // ============================================

    public function statistics(

        ?CarbonImmutable $reference = null

    ): array {

        $reference = $this->referenceDate(
            $reference
        );

        $resources = [];

        $total = 0;

        $expired = 0;

        $expiringSoon = 0;

        foreach ($this->resources() as $key => $configuration) {

            $statistics = $this->resourceStatistics(

                $key,

                $reference

            );

            $resources[$key] = $statistics;

            $total += $statistics['total'];

            $expired += $statistics['expired'];

            $expiringSoon += $statistics['expiring_soon'];
        }

        return [

            'enabled' => $this->enabled(),

            'automatic_cleanup' =>

                $this->automaticCleanupEnabled(),

            'retention_days' => $this->retentionDays(),

            'warning_days' => $this->warningDays(),

            'cleanup_time' => $this->cleanupTime(),

            'batch_size' => $this->batchSize(),

            'total' => $total,

            'expired' => $expired,

            'expiring_soon' => $expiringSoon,

            'protected' => max(
                0,
                $total - $expired
            ),

            'resources' => $resources,

            'reference_date' =>

                $reference->toIso8601String(),

        ];
    }

    // ============================================
    // IDENTIFICATION DES ELEMENTS EXPIRES
    // ============================================
    //
    // Lecture seule.
    // Aucune suppression de donnees.
    // ============================================

    public function expiredItems(

        ?CarbonImmutable $reference = null,

        ?int $limit = null

    ): array {

        $reference = $this->referenceDate(
            $reference
        );

        $cutoff = $this->expirationCutoff(
            $reference
        );

        $limit = max(

            1,

            min(

                500,

                $limit ?? $this->batchSize()

            )

        );

        $items = [];

        foreach ($this->resources() as $key => $configuration) {

            $class = $configuration['model'];

            $model = new $class();

            $column = $model->getDeletedAtColumn();

            $primaryKey = $model->getKeyName();

            $records = $class::onlyTrashed()

                ->where(
                    $column,
                    '<=',
                    $cutoff
                )

                ->orderBy($column)

                ->orderBy($primaryKey)

                ->limit($limit)

                ->get();

            foreach ($records as $record) {

                $expiration = $this->expirationDate(
                    $record
                );

                $items[] = [

                    'resource' => $key,

                    'id' => $record->getKey(),

                    'deleted_at' =>

                        CarbonImmutable::parse(

                            $record->getAttribute($column)

                        )->toIso8601String(),

                    'expires_at' =>

                        $expiration?->toIso8601String(),

                    'expired' => true,

                ];
            }
        }

        usort(

            $items,

            static function (
                array $first,
                array $second
            ): int {

                $dateComparison =

                    CarbonImmutable::parse(
                        $first['deleted_at']
                    )->getTimestamp()

                    <=>

                    CarbonImmutable::parse(
                        $second['deleted_at']
                    )->getTimestamp();

                if ($dateComparison !== 0) {

                    return $dateComparison;
                }

                $resourceComparison = strcmp(

                    $first['resource'],

                    $second['resource']

                );

                if ($resourceComparison !== 0) {

                    return $resourceComparison;
                }

                return $first['id'] <=> $second['id'];
            }

        );

        return array_slice(

            $items,

            0,

            $limit

        );
    }

    // ============================================
    // SIMULATION DU NETTOYAGE
    // ============================================

    public function simulate(

        ?CarbonImmutable $reference = null

    ): array {

        $reference = $this->referenceDate(
            $reference
        );

        $statistics = $this->statistics(
            $reference
        );

        $items = $this->expiredItems(

            $reference,

            $this->batchSize()

        );

        return [

            'simulation' => true,

            'automatic_cleanup' =>

                $this->automaticCleanupEnabled(),

            'retention_days' =>

                $this->retentionDays(),

            'total_trashed' =>

                $statistics['total'],

            'total_expired' =>

                $statistics['expired'],

            'expiring_soon' =>

                $statistics['expiring_soon'],

            'eligible_in_batch' => count($items),

            'remaining_after_batch' => max(

                0,

                $statistics['expired'] - count($items)

            ),

            'items' => $items,

            'deleted_records' => 0,

            'deleted_files' => 0,

            'database_modified' => false,

            'r2_modified' => false,

            'reference_date' =>

                $reference->toIso8601String(),

        ];
    }
}