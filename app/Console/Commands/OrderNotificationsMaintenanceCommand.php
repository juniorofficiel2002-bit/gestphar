<?php

namespace App\Console\Commands;

use App\Models\OrderNotification;
use App\Services\OrderNotificationRecoveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderNotificationsMaintenanceCommand extends Command
{
    // ============================================
    // CONFIGURATION DE LA COMMANDE
    // ============================================

    protected $signature = 'gestphar:notifications-maintenance
        {--limit=50 : Nombre maximal de notifications par operation}
        {--execute : Autoriser les modifications en base}
        {--dispatch : Autoriser la programmation des envois}';

    protected $description =
        'Superviser et entretenir les notifications commerciales GESTPHAR';

    // ============================================
    // CONFIGURATION DE SECURITE
    // ============================================

    public const LOCK_KEY =
        'gestphar:notifications:maintenance';

    public const LOCK_DURATION_SECONDS = 900;

    // ============================================
    // EXECUTION PRINCIPALE
    // ============================================

    public function handle(
        OrderNotificationRecoveryService $recovery
    ): int {
        if (config('gestphar-mail.enabled', false) !== true) { $this->warn('GESTPHAR: email service disabled.'); return self::SUCCESS; }


        $this->newLine();

        $this->info(
            'GESTPHAR - MAINTENANCE DES NOTIFICATIONS'
        );

        $this->newLine();

        // ========================================
        // 1. VALIDATION DES OPTIONS
        // ========================================

        $requestedLimit = filter_var(

            $this->option('limit'),

            FILTER_VALIDATE_INT

        );

        if (
            $requestedLimit === false

            || $requestedLimit < 1

            || $requestedLimit >
                OrderNotificationRecoveryService::MAX_BATCH_SIZE
        ) {

            $this->error(
                'La limite doit etre comprise entre 1 et 200.'
            );

            return self::INVALID;
        }

        $limit = $recovery->normalizeBatchSize(
            $requestedLimit
        );

        $execute = (bool) $this->option(
            'execute'
        );

        $dispatch = (bool) $this->option(
            'dispatch'
        );

        // Interdire une programmation sans
        // autorisation explicite de modification.

        if ($dispatch && !$execute) {

            $this->error(
                'L option --dispatch exige egalement --execute.'
            );

            return self::INVALID;
        }

        // ========================================
        // 2. CONFIGURATION ACTIVE
        // ========================================

        $configuration =
            $recovery->configurationStatus();

        $this->table(

            [
                'Parametre',
                'Valeur',
            ],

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
                    $configuration[
                        'infrastructure_available'
                    ] ? 'Oui' : 'Non',
                ],

                [
                    'Programmation demandee',
                    $dispatch ? 'Oui' : 'Non',
                ],

                [
                    'Programmation activee',
                    $configuration[
                        'dispatch_enabled'
                    ] ? 'Oui' : 'Non',
                ],

                [
                    'File d attente',
                    $configuration['queue'],
                ],

                [
                    'Limite par operation',
                    $limit,
                ],

                [
                    'Delai traitement bloque',
                    $configuration[
                        'processing_timeout_seconds'
                    ] . ' secondes',
                ],

                [
                    'Delai file bloquee',
                    $configuration[
                        'queued_timeout_seconds'
                    ] . ' secondes',
                ],

            ]

        );

        // ========================================
        // 3. VERIFICATION DE L'INFRASTRUCTURE
        // ========================================

        if (!$recovery->infrastructureAvailable()) {

            $this->warn(
                'Infrastructure des notifications indisponible.'
            );

            $this->line(
                'Les migrations necessaires doivent etre executees.'
            );

            $this->line(
                'Aucune notification n a ete modifiee.'
            );

            return $execute
                ? self::FAILURE
                : self::SUCCESS;
        }

        // ========================================
        // 4. MODE SIMULATION
        // ========================================

        if (!$execute) {

            return $this->simulate(
                $recovery,
                $limit
            );
        }

        // ========================================
        // 5. VERIFICATION DE L'ENVIRONNEMENT
        // ========================================

        if (!app()->environment('production')) {

            $this->error(
                'La maintenance effective est reservee a la production.'
            );

            return self::FAILURE;
        }

        // ========================================
        // 6. VERIFICATION DE LA PROGRAMMATION
        // ========================================

        if (
            $dispatch

            && config(
                'order-notifications.dispatch_enabled',
                false
            ) !== true
        ) {

            $this->error(
                'La programmation des notifications est desactivee.'
            );

            return self::FAILURE;
        }

        // ========================================
        // 7. VERROUILLAGE GLOBAL
        // ========================================

        $lock = null;

        $acquired = false;

        try {

            $lock = Cache::lock(

                self::LOCK_KEY,

                self::LOCK_DURATION_SECONDS

            );

            $acquired = $lock->get();

            if (!$acquired) {

                $this->warn(
                    'Une maintenance est deja en cours.'
                );

                return self::SUCCESS;
            }

            // ====================================
            // 8. EXECUTION DE LA MAINTENANCE
            // ====================================

            $results = $recovery->runMaintenance(

                $limit,

                $dispatch

            );

            $this->newLine();

            $this->info(
                'RESULTATS DE LA MAINTENANCE'
            );

            $this->table(

                [
                    'Operation',
                    'Total',
                ],

                [

                    [
                        'Traitements interrompus recuperes',
                        $results['recovered_processing'],
                    ],

                    [
                        'Files bloquees recuperees',
                        $results['recovered_queued'],
                    ],

                    [
                        'Tentatives epuisees',
                        $results['exhausted'],
                    ],

                    [
                        'Notifications programmees',
                        $results['dispatched'],
                    ],

                ]

            );

            // ====================================
            // 9. JOURNALISATION SECURISEE
            // ====================================

            Log::info(

                'GESTPHAR : maintenance des notifications terminee.',

                [

                    'recovered_processing' =>
                        $results['recovered_processing'],

                    'recovered_queued' =>
                        $results['recovered_queued'],

                    'exhausted' =>
                        $results['exhausted'],

                    'dispatched' =>
                        $results['dispatched'],

                ]

            );

            $this->info(
                'Maintenance terminee.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {

            Log::error(

                'GESTPHAR : echec de maintenance des notifications.',

                [

                    'exception' =>
                        get_class($exception),

                ]

            );

            $this->error(
                'La maintenance a rencontre une erreur.'
            );

            return self::FAILURE;

        } finally {

            if ($acquired && $lock !== null) {

                $lock->release();
            }
        }
    }

    // ============================================
    // SIMULATION SANS MODIFICATION
    // ============================================

    private function simulate(

        OrderNotificationRecoveryService $recovery,

        int $limit

    ): int {

        $processingExpiration = now()->subSeconds(

            OrderNotificationRecoveryService::PROCESSING_TIMEOUT_SECONDS

        );

        $queuedExpiration = now()->subSeconds(

            OrderNotificationRecoveryService::QUEUED_TIMEOUT_SECONDS

        );

        // ========================================
        // TRAITEMENTS INTERROMPUS
        // ========================================

        $staleProcessing = OrderNotification::query()

            ->processing()

            ->where(function ($query) use (
                $processingExpiration
            ) {

                $query->whereNull(
                    'processing_started_at'
                )

                ->orWhere(

                    'processing_started_at',

                    '<=',

                    $processingExpiration

                );

            })

            ->count();

        // ========================================
        // FILES D'ATTENTE BLOQUEES
        // ========================================

        $staleQueued = OrderNotification::query()

            ->queued()

            ->where(

                'updated_at',

                '<=',

                $queuedExpiration

            )

            ->count();

        // ========================================
        // TENTATIVES EPUISEES
        // ========================================

        $exhausted = OrderNotification::query()

            ->whereIn(

                'status',

                [

                    OrderNotification::STATUS_PENDING,

                    OrderNotification::STATUS_RETRYING,

                ]

            )

            ->whereColumn(

                'attempts',

                '>=',

                'max_attempts'

            )

            ->count();

        // ========================================
        // NOTIFICATIONS DISPONIBLES
        // ========================================

        $due = count(

            $recovery->dueNotificationIds(
                $limit
            )

        );

        // ========================================
        // RESULTATS DE LA SIMULATION
        // ========================================

        $this->newLine();

        $this->info(
            'RESULTATS DE LA SIMULATION'
        );

        $this->table(

            [
                'Indicateur',
                'Total',
            ],

            [

                [
                    'Notifications en attente',
                    OrderNotification::pending()->count(),
                ],

                [
                    'Notifications dans la file',
                    OrderNotification::queued()->count(),
                ],

                [
                    'Notifications en traitement',
                    OrderNotification::processing()->count(),
                ],

                [
                    'Notifications envoyees',
                    OrderNotification::sent()->count(),
                ],

                [
                    'Notifications echouees',
                    OrderNotification::failed()->count(),
                ],

                [
                    'Notifications a verifier',
                    OrderNotification::query()->where('status', OrderNotification::STATUS_REQUIRES_REVIEW)->count(),
                ],

                [
                    'Traitements interrompus',
                    $staleProcessing,
                ],

                [
                    'Files bloquees',
                    $staleQueued,
                ],

                [
                    'Tentatives epuisees',
                    $exhausted,
                ],

                [
                    'Notifications disponibles dans le prochain lot',
                    $due,
                ],

            ]

        );

        $this->newLine();

        $this->info(
            'Simulation terminee.'
        );

        $this->line(
            'Aucune notification modifiee.'
        );

        $this->line(
            'Aucun job programme.'
        );

        $this->line(
            'Aucun e-mail envoye.'
        );

        return self::SUCCESS;
    }
}