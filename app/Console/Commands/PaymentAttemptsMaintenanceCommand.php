<?php

namespace App\Console\Commands;

use App\Services\PaymentAttemptRecoveryService;
use Illuminate\Console\Command;
use Throwable;

class PaymentAttemptsMaintenanceCommand extends Command
{
    protected $signature =
        'gestphar:payments-maintenance
        {--limit=50 : Nombre maximal de tentatives}
        {--execute : Autoriser la recuperation}';

    protected $description =
        'Superviser les tentatives de paiement GESTPHAR';

    // ============================================
    // EXECUTION
    // ============================================

    public function handle(
        PaymentAttemptRecoveryService $recovery
    ): int {

        $this->newLine();

        $this->info(
            'GESTPHAR - MAINTENANCE FINANCIERE'
        );

        $this->newLine();

        $rawLimit = (string) $this->option(
            'limit'
        );

        if (

            !ctype_digit($rawLimit)

            || (int) $rawLimit < 1

            || (int) $rawLimit >
                PaymentAttemptRecoveryService::MAXIMUM_BATCH_SIZE

        ) {

            $this->error(
                'La limite doit etre comprise entre 1 et 200.'
            );

            return self::FAILURE;
        }

        $limit = (int) $rawLimit;

        $execute = (bool) $this->option(
            'execute'
        );

        try {

            $this->table(

                ['Parametre', 'Valeur'],

                [

                    [

                        'Environnement',

                        app()->environment(),

                    ],

                    [

                        'Mode',

                        $execute

                            ? 'Execution'

                            : 'Simulation',

                    ],

                    [

                        'Infrastructure disponible',

                        $recovery->infrastructureAvailable()

                            ? 'Oui'

                            : 'Non',

                    ],

                    [

                        'Recuperation automatique',

                        $recovery->automaticRecoveryAllowed()

                            ? 'Autorisee'

                            : 'Desactivee',

                    ],

                    [

                        'Delai de traitement bloque',

                        $recovery->processingTimeout()
                            . ' secondes',

                    ],

                    [

                        'Limite',

                        $limit,

                    ],

                    [

                        'Nouveau prelevement',

                        'Interdit',

                    ],

                ]

            );

            if (!$recovery->infrastructureAvailable()) {

                $this->warn(
                    'Infrastructure financiere indisponible.'
                );

                $this->line(
                    'Aucune tentative modifiee.'
                );

                return $execute

                    ? self::FAILURE

                    : self::SUCCESS;
            }

            if (

                $execute

                && !$recovery->automaticRecoveryAllowed()

            ) {

                $this->error(
                    'Execution financiere non autorisee.'
                );

                return self::FAILURE;
            }

            // ====================================
            // STATISTIQUES INITIALES
            // ====================================

            $this->newLine();

            $this->info(
                'ETAT DES TENTATIVES'
            );

            $this->displayResults(
                $recovery->statistics()
            );

            // ====================================
            // SIMULATION OU RECUPERATION
            // ====================================

            $result = $execute

                ? $recovery->recover($limit)

                : $recovery->preview($limit);

            $this->newLine();

            $this->info(
                'RESULTATS DE LA MAINTENANCE'
            );

            $this->displayResults(
                $result
            );

            $this->newLine();

            if ($execute) {

                $this->info(
                    'Recuperation terminee.'
                );

            } else {

                $this->info(
                    'Simulation terminee.'
                );

                $this->line(
                    'Aucune tentative modifiee.'
                );

            }

            $this->line(
                'Aucun nouveau prelevement.'
            );

            $this->line(
                'Aucune confirmation de paiement.'
            );

            $this->line(
                'Aucun appel SimplyPaye.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {

            $this->error(
                'Maintenance financiere indisponible.'
            );

            $this->line(
                get_class($exception)
            );

            return self::FAILURE;
        }
    }

    // ============================================
    // AFFICHAGE DES RESULTATS
    // ============================================

    private function displayResults(
        array $results
    ): void {

        $rows = [];

        foreach ($results as $key => $value) {

            $rows[] = [

                $key,

                is_bool($value)

                    ? ($value ? 'Oui' : 'Non')

                    : (string) $value,

            ];
        }

        $this->table(

            ['Indicateur', 'Valeur'],

            $rows

        );
    }
}