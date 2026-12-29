<?php

namespace App\Console\Commands;

use App\Services\ErrorAlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ErrorAlertsCommand extends Command
{
    protected $signature = 'gestphar:errors-alerts';

    protected $description =
        'Analyser les incidents et envoyer les alertes techniques';

    public function handle(
        ErrorAlertService $alerts
    ): int {

        $this->info(
            'GESTPHAR - Analyse des alertes techniques'
        );

        try {

            if (!$alerts->isEnabled()) {

                $this->warn(
                    'Les alertes techniques sont désactivées.'
                );

                return self::SUCCESS;
            }

            if (
                !Schema::hasTable('application_errors')
                || !Schema::hasTable('notifications')
            ) {

                $this->error(
                    'Les tables nécessaires sont indisponibles.'
                );

                return self::FAILURE;
            }

            $this->line(
                'Seuil : '
                . $alerts->threshold()
                . ' occurrences'
            );

            $this->line(
                'Intervalle entre alertes : '
                . $alerts->cooldownMinutes()
                . ' minutes'
            );

            $sent = $alerts->scan();

            $this->newLine();

            $this->info(
                'Analyse terminée.'
            );

            $this->line(
                'Incidents ayant déclenché une alerte : '
                . $sent
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {

            $this->error(
                'Échec de l’analyse des alertes techniques.'
            );

            $this->warn(
                get_class($exception)
            );

            return self::FAILURE;
        }
    }
}