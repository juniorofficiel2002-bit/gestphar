<?php

namespace App\Console\Commands;

use App\Models\ApplicationError;
use App\Services\ErrorAlertService;
use App\Services\ErrorRetentionService;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ErrorStatusCommand extends Command
{
    protected $signature = 'gestphar:errors-status';

    protected $description =
        'Afficher l’état du centre de logs GESTPHAR';

    public function handle(
        SettingsService $settings,
        ErrorAlertService $alerts,
        ErrorRetentionService $retention
    ): int {

        $this->newLine();

        $this->info(
            'GESTPHAR - CENTRE DE SUPERVISION TECHNIQUE'
        );

        $this->newLine();

        try {

            if (!Schema::hasTable('application_errors')) {

                $this->error(
                    'La table application_errors est indisponible.'
                );

                return self::FAILURE;
            }

            // ========================================
            // CONFIGURATION
            // ========================================

            $this->info('CONFIGURATION');

            $this->table(
                ['Paramètre', 'État'],
                [

                    [
                        'Collecte générale',
                        $this->state(
                            $settings->boolean(
                                'error_logging_enabled',
                                true
                            )
                        ),
                    ],

                    [
                        'Collecte site client',
                        $this->state(
                            $settings->boolean(
                                'error_logging_client_enabled',
                                true
                            )
                        ),
                    ],

                    [
                        'Collecte administration',
                        $this->state(
                            $settings->boolean(
                                'error_logging_admin_enabled',
                                true
                            )
                        ),
                    ],

                    [
                        'Collecte logiciels installés',
                        $this->state(
                            $settings->boolean(
                                'error_logging_desktop_enabled',
                                false
                            )
                        ),
                    ],

                    [
                        'Collecte API',
                        $this->state(
                            $settings->boolean(
                                'error_logging_api_enabled',
                                true
                            )
                        ),
                    ],

                    [
                        'Collecte système',
                        $this->state(
                            $settings->boolean(
                                'error_logging_system_enabled',
                                true
                            )
                        ),
                    ],

                    [
                        'Gravité minimale',
                        $settings->get(
                            'error_logging_minimum_level',
                            ApplicationError::LEVEL_ERROR
                        ),
                    ],

                    [
                        'Alertes techniques',
                        $this->state(
                            $alerts->isEnabled()
                        ),
                    ],

                    [
                        'Seuil d’alerte',
                        $alerts->threshold()
                            . ' occurrences',
                    ],

                    [
                        'Intervalle entre alertes',
                        $alerts->cooldownMinutes()
                            . ' minutes',
                    ],

                    [
                        'Purge automatique',
                        $this->state(
                            $retention->isEnabled()
                        ),
                    ],

                    [
                        'Conservation',
                        $retention->retentionDays()
                            . ' jours',
                    ],

                ]
            );

            // ========================================
            // STATISTIQUES
            // ========================================

            $this->newLine();

            $this->info('STATISTIQUES DES INCIDENTS');

            $this->table(
                ['Indicateur', 'Total'],
                [

                    [
                        'Incidents enregistrés',
                        ApplicationError::query()->count(),
                    ],

                    [
                        'Occurrences cumulées',
                        ApplicationError::query()
                            ->sum('occurrences'),
                    ],

                    [
                        'Nouveaux incidents',
                        ApplicationError::query()
                            ->open()
                            ->count(),
                    ],

                    [
                        'Incidents non résolus',
                        ApplicationError::query()
                            ->unresolved()
                            ->count(),
                    ],

                    [
                        'Incidents critiques non résolus',
                        ApplicationError::query()
                            ->critical()
                            ->unresolved()
                            ->count(),
                    ],

                    [
                        'Incidents résolus',
                        ApplicationError::query()
                            ->resolved()
                            ->count(),
                    ],

                    [
                        'Incidents ignorés',
                        ApplicationError::query()
                            ->where(
                                'status',
                                ApplicationError::STATUS_IGNORED
                            )
                            ->count(),
                    ],

                ]
            );

            // ========================================
            // STATISTIQUES PAR ORIGINE
            // ========================================

            $this->newLine();

            $this->info('INCIDENTS PAR ORIGINE');

            $sources = ApplicationError::query()
                ->selectRaw('source, COUNT(*) as total')
                ->groupBy('source')
                ->pluck('total', 'source');

            $rows = [];

            foreach (
                ApplicationError::sources()
                as $source => $label
            ) {

                $rows[] = [

                    $label,

                    (int) $sources->get(
                        $source,
                        0
                    ),

                ];
            }

            $this->table(
                ['Origine', 'Incidents'],
                $rows
            );

            // ========================================
            // DISPONIBILITE DES SERVICES
            // ========================================

            $this->newLine();

            $this->info('INFRASTRUCTURE');

            $tables = [

                'application_errors',

                'client_installations',

                'client_error_reports',

                'notifications',

                'audit_logs',

            ];

            $rows = [];

            foreach ($tables as $table) {

                $rows[] = [

                    $table,

                    Schema::hasTable($table)
                        ? 'Disponible'
                        : 'Indisponible',

                ];
            }

            $this->table(
                ['Table', 'Disponibilité'],
                $rows
            );

            $this->newLine();

            return self::SUCCESS;

        } catch (Throwable $exception) {

            $this->error(
                'Impossible de consulter le centre de logs.'
            );

            $this->warn(
                get_class($exception)
            );

            return self::FAILURE;
        }
    }

    private function state(bool $enabled): string
    {
        return $enabled
            ? 'Activé'
            : 'Désactivé';
    }
}