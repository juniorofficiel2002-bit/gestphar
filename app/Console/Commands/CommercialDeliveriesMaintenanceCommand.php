<?php

namespace App\Console\Commands;

use App\Services\CommercialDeliveryRecoveryService;
use Illuminate\Console\Command;
use Throwable;

class CommercialDeliveriesMaintenanceCommand extends Command
{
    protected $signature =
        'gestphar:commercial-maintenance
        {--limit=50 : Nombre maximal de livraisons}
        {--execute : Autoriser la recuperation commerciale}';

    protected $description =
        'Superviser et recuperer les livraisons commerciales GESTPHAR';

    // ============================================
    // EXECUTION
    // ============================================

    public function handle(
        CommercialDeliveryRecoveryService $recovery
    ): int {

        $this->newLine();

        $this->info(
            'GESTPHAR - MAINTENANCE COMMERCIALE'
        );

        $this->newLine();

        $rawLimit = (string) $this->option(
            'limit'
        );

        if (

            !ctype_digit($rawLimit)

            || (int) $rawLimit < 1

            || (int) $rawLimit >
                CommercialDeliveryRecoveryService::MAXIMUM_BATCH_SIZE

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

            $this->displayResults([

                'Environnement' =>
                    app()->environment(),

                'Mode' =>
                    $execute
                        ? 'Execution'
                        : 'Simulation',

                'Infrastructure disponible' =>
                    $recovery->infrastructureAvailable(),

                'Recuperation autorisee' =>
                    $recovery->enabled(),

                'Limite' => $limit,

                'Delai traitement bloque' =>
                    $recovery->processingTimeout()
                        . ' secondes',

                'Nouveau paiement autorise' => false,

                'Envoi SMTP direct autorise' => false,

            ]);

            // ====================================
            // INFRASTRUCTURE
            // ====================================

            if (!$recovery->infrastructureAvailable()) {

                $this->warn(
                    'Infrastructure commerciale indisponible.'
                );

                $this->line(
                    'Aucune livraison modifiee.'
                );

                return $execute

                    ? self::FAILURE

                    : self::SUCCESS;
            }

            // ====================================
            // AUTORISATION
            // ====================================

            if (
                $execute
                && !$recovery->enabled()
            ) {

                $this->error(
                    'Recuperation commerciale non autorisee.'
                );

                return self::FAILURE;
            }

            // ====================================
            // STATISTIQUES INITIALES
            // ====================================

            $this->newLine();

            $this->info(
                'ETAT INITIAL DES LIVRAISONS'
            );

            $this->displayResults(
                $recovery->statistics()
            );

            // ====================================
            // MAINTENANCE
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

            // ====================================
            // STATISTIQUES FINALES
            // ====================================

            if ($execute) {

                $this->newLine();

                $this->info(
                    'ETAT FINAL DES LIVRAISONS'
                );

                $this->displayResults(
                    $recovery->statistics()
                );
            }

            $this->newLine();

            if (($result['errors'] ?? 0) > 0) {

                $this->warn(
                    'Maintenance terminee avec des incidents.'
                );

                return self::FAILURE;
            }

            $this->info(

                $execute

                    ? 'Maintenance commerciale terminee.'

                    : 'Simulation commerciale terminee.'

            );

            $this->line(
                'Aucun nouveau prelevement.'
            );

            $this->line(
                'Aucune confirmation financiere automatique.'
            );

            $this->line(
                'Aucun envoi SMTP direct.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {

            $this->error(
                'Maintenance commerciale indisponible.'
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