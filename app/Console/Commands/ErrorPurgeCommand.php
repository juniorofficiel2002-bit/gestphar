<?php

namespace App\Console\Commands;

use App\Services\ErrorRetentionService;
use Illuminate\Console\Command;
use Throwable;

class ErrorPurgeCommand extends Command
{
    protected $signature =
        'gestphar:errors-purge
        {--execute : Exécuter réellement la purge autorisée}';

    protected $description =
        'Simuler ou exécuter la conservation des journaux techniques';

    public function handle(
        ErrorRetentionService $retention
    ): int {

        $this->newLine();

        $this->info(
            'GESTPHAR - CONSERVATION DES JOURNAUX'
        );

        try {

            // ========================================
            // VERIFICATION DU SERVICE
            // ========================================

            if (!$retention->isAvailable()) {

                $this->error(
                    'Les tables nécessaires sont indisponibles.'
                );

                return self::FAILURE;
            }

            // ========================================
            // SIMULATION
            // ========================================

            $preview = $retention->preview();

            $this->table(
                ['Paramètre', 'Valeur'],
                [

                    [
                        'Purge automatique',
                        $preview['enabled']
                            ? 'Activée'
                            : 'Désactivée',
                    ],

                    [
                        'Durée de conservation',
                        $preview['retention_days']
                            . ' jours',
                    ],

                    [
                        'Date limite',
                        $preview['cutoff'],
                    ],

                    [
                        'Incidents éligibles',
                        $preview['eligible_errors'],
                    ],

                    [
                        'Occurrences concernées',
                        $preview['eligible_occurrences'],
                    ],

                ]
            );

            // ========================================
            // MODE SIMULATION PAR DEFAUT
            // ========================================

            if (!$this->option('execute')) {

                $this->newLine();

                $this->info(
                    'Simulation terminée.'
                );

                $this->warn(
                    'Aucune donnée n’a été supprimée.'
                );

                return self::SUCCESS;
            }

            // ========================================
            // AUTORISATION DE PURGE
            // ========================================

            if (!$retention->isEnabled()) {

                $this->warn(
                    'La purge est désactivée dans les paramètres.'
                );

                return self::SUCCESS;
            }

            if ($preview['eligible_errors'] === 0) {

                $this->info(
                    'Aucun incident éligible à la purge.'
                );

                return self::SUCCESS;
            }

            // ========================================
            // EXECUTION
            // ========================================

            $result = $retention->purge();

            $this->newLine();

            $this->table(
                ['Résultat', 'Valeur'],
                [

                    [
                        'Exécution',
                        $result['executed']
                            ? 'Oui'
                            : 'Non',
                    ],

                    [
                        'Incidents supprimés',
                        $result['deleted_errors'],
                    ],

                    [
                        'Occurrences supprimées',
                        $result['deleted_occurrences'],
                    ],

                    [
                        'Conservation',
                        $result['retention_days']
                            ?? 'Non applicable',
                    ],

                ]
            );

            if (!$result['success']) {

                $this->error(
                    'La purge a rencontré une erreur.'
                );

                $this->warn(
                    'Certains lots peuvent avoir été traités.'
                );

                return self::FAILURE;
            }

            $this->info(
                'Opération de conservation terminée.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {

            $this->error(
                'Impossible de traiter la conservation des journaux.'
            );

            $this->warn(
                get_class($exception)
            );

            return self::FAILURE;
        }
    }
}