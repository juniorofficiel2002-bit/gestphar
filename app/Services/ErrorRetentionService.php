<?php

namespace App\Services;

use App\Models\ApplicationError;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ErrorRetentionService
{
    public function __construct(
        private readonly SettingsService $settings
    ) {
    }

    // ============================================
    // CONFIGURATION
    // ============================================

    public function retentionDays(): int
    {
        return max(
            1,
            min(
                3650,
                $this->settings->integer(
                    'error_retention_days',
                    90
                )
            )
        );
    }

    public function isEnabled(): bool
    {
        return $this->settings->boolean(
            'error_retention_enabled',
            false
        );
    }

    // ============================================
    // DISPONIBILITE DU SERVICE
    // ============================================

    public function isAvailable(): bool
    {
        return Schema::hasTable('application_errors')
            && Schema::hasTable('audit_logs');
    }

    // ============================================
    // INCIDENTS ELIGIBLES
    // ============================================

    private function eligibleErrors(): Builder
    {
        $cutoff = now()->subDays(
            $this->retentionDays()
        );

        return ApplicationError::query()

            ->whereIn('status', [

                ApplicationError::STATUS_RESOLVED,

                ApplicationError::STATUS_IGNORED,

            ])

            ->whereNotNull('resolved_at')

            ->where('resolved_at', '<=', $cutoff)

            ->where('last_seen_at', '<=', $cutoff);
    }

    // ============================================
    // SIMULATION DE LA PURGE
    // ============================================

    public function preview(): array
    {
        if (!$this->isAvailable()) {

            return [

                'available' => false,

                'enabled' => false,

                'eligible_errors' => 0,

                'eligible_occurrences' => 0,

            ];
        }

        $query = $this->eligibleErrors();

        return [

            'available' => true,

            'enabled' => $this->isEnabled(),

            'retention_days' => $this->retentionDays(),

            'eligible_errors' => (clone $query)->count(),

            'eligible_occurrences' =>
                (int) (clone $query)->sum('occurrences'),

            'cutoff' => now()
                ->subDays($this->retentionDays())
                ->toIso8601String(),

        ];
    }

    // ============================================
    // CONSERVATION AUTOMATIQUE
    // ============================================

    public function purge(): array
    {
        $result = [

            'success' => true,

            'executed' => false,

            'deleted_errors' => 0,

            'deleted_occurrences' => 0,

            'retention_days' => null,

        ];

        try {

            if (!$this->isAvailable()) {

                $result['success'] = false;

                $result['reason'] =
                    'REQUIRED_TABLES_MISSING';

                return $result;
            }

            if (!$this->isEnabled()) {

                $result['reason'] =
                    'RETENTION_DISABLED';

                return $result;
            }

            $result['retention_days'] =
                $this->retentionDays();

            $result['executed'] = true;

            // Traiter les incidents par lots afin
            // de limiter la charge sur la base.

            $this->eligibleErrors()

                ->select('id')

                ->chunkById(100, function ($errors) use (
                    &$result
                ): void {

                    $ids = $errors->pluck('id')->all();

                    $batch = DB::transaction(
                        function () use ($ids): array {

                            // Verifier de nouveau les conditions
                            // avant toute suppression.

                            $records = $this->eligibleErrors()

                                ->whereIn('id', $ids)

                                ->lockForUpdate()

                                ->get([
                                    'id',
                                    'occurrences',
                                ]);

                            if ($records->isEmpty()) {

                                return [

                                    'deleted_errors' => 0,

                                    'deleted_occurrences' => 0,

                                ];
                            }

                            $occurrences = (int) $records
                                ->sum('occurrences');

                            $deleted = ApplicationError::query()

                                ->whereIn(
                                    'id',
                                    $records->pluck('id')->all()
                                )

                                ->delete();

                            // L'audit et la suppression
                            // appartiennent a la meme transaction.

                            $this->writeAudit(
                                $deleted,
                                $occurrences
                            );

                            return [

                                'deleted_errors' => $deleted,

                                'deleted_occurrences' =>
                                    $occurrences,

                            ];

                        },
                        3
                    );

                    $result['deleted_errors'] +=
                        $batch['deleted_errors'];

                    $result['deleted_occurrences'] +=
                        $batch['deleted_occurrences'];

                });

            return $result;

        } catch (Throwable $exception) {

            error_log(
                '[GESTPHAR] Error retention failed: '
                . get_class($exception)
            );

            $result['success'] = false;

            $result['reason'] = 'RETENTION_FAILED';

            return $result;
        }
    }

    // ============================================
    // JOURNAL D'AUDIT
    // ============================================

    private function writeAudit(
        int $deletedErrors,
        int $deletedOccurrences
    ): void {

        if ($deletedErrors <= 0) {
            return;
        }

        AuditLog::query()->forceCreate([

            'user_id' => null,

            'action' => 'application_errors.purged',

            'subject_type' => 'ApplicationError',

            'subject_id' => null,

            'description' =>
                'Purge automatique des anciens incidents techniques.',

            'metadata' => [

                'deleted_errors' => $deletedErrors,

                'deleted_occurrences' =>
                    $deletedOccurrences,

                'retention_days' =>
                    $this->retentionDays(),

                'source' => 'scheduled_maintenance',

            ],

            'ip_address' => null,

        ]);
    }
}