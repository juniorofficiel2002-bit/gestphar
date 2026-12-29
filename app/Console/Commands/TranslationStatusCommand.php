<?php

namespace App\Console\Commands;

use App\Models\Translation;
use App\Services\TranslationQuotaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class TranslationStatusCommand extends Command
{
    protected $signature = 'gestphar:translations-status';

    protected $description =
        'Afficher l’état du moteur de traduction GESTPHAR';

    public function handle(
        TranslationQuotaService $quota
    ): int {

        $this->newLine();

        $this->info(
            'GESTPHAR - CENTRE DE TRADUCTION AUTOMATIQUE'
        );

        $this->newLine();

        // ============================================
        // CONFIGURATION
        // ============================================

        $this->info('CONFIGURATION');

        $this->table(
            ['Paramètre', 'Valeur'],
            [
                [
                    'Traduction automatique',
                    config('translation.enabled')
                        ? 'Activée'
                        : 'Désactivée',
                ],
                [
                    'Langue source',
                    config('translation.source_locale'),
                ],
                [
                    'Langue active',
                    app()->getLocale(),
                ],
                [
                    'Langues disponibles',
                    implode(
                        ', ',
                        array_keys(
                            config(
                                'translation.supported_locales',
                                []
                            )
                        )
                    ),
                ],
                [
                    'Fournisseur',
                    config('translation.provider'),
                ],
                [
                    'Clé API',
                    filled(config('translation.google.api_key'))
                        ? 'Configurée'
                        : 'Non configurée',
                ],
                [
                    'Traduction asynchrone',
                    config('translation.async')
                        ? 'Activée'
                        : 'Désactivée',
                ],
                [
                    'File d’attente',
                    config('translation.queue'),
                ],
                [
                    'Pilote de file d’attente',
                    config('queue.default'),
                ],
                [
                    'Pilote de cache',
                    config('cache.default'),
                ],
            ]
        );

        // ============================================
        // QUOTAS
        // ============================================

        $this->info('CONSOMMATION QUOTIDIENNE');

        $usage = $quota->statistics();

        $this->table(
            ['Indicateur', 'Valeur'],
            [
                [
                    'Date UTC',
                    $usage['date'],
                ],
                [
                    'Caractères utilisés',
                    $usage['characters_used'],
                ],
                [
                    'Limite de caractères',
                    $usage['characters_limit'],
                ],
                [
                    'Caractères disponibles',
                    $usage['characters_remaining'],
                ],
                [
                    'Requêtes utilisées',
                    $usage['requests_used'],
                ],
                [
                    'Limite de requêtes',
                    $usage['requests_limit'],
                ],
                [
                    'Requêtes disponibles',
                    $usage['requests_remaining'],
                ],
            ]
        );

        // ============================================
        // INFRASTRUCTURE
        // ============================================

        $this->info('INFRASTRUCTURE');

        $hasTranslations = Schema::hasTable(
            'translations'
        );

        $this->table(
            ['Composant', 'État'],
            [
                [
                    'Table translations',
                    $hasTranslations
                        ? 'Disponible'
                        : 'En attente de migration',
                ],
                [
                    'Table jobs',
                    Schema::hasTable('jobs')
                        ? 'Disponible'
                        : 'Absente',
                ],
                [
                    'Table failed_jobs',
                    Schema::hasTable('failed_jobs')
                        ? 'Disponible'
                        : 'Absente',
                ],
                [
                    'Helper tr()',
                    function_exists('tr')
                        ? 'Disponible'
                        : 'Absent',
                ],
            ]
        );

        if (!$hasTranslations) {

            $this->warn(
                'La migration des traductions n’a pas encore été exécutée.'
            );

            return self::SUCCESS;
        }

        // ============================================
        // STATISTIQUES
        // ============================================

        $this->info('STATISTIQUES DES TRADUCTIONS');

        $this->table(
            ['Indicateur', 'Total'],
            [
                [
                    'Traductions enregistrées',
                    Translation::query()->count(),
                ],
                [
                    'Traductions automatiques',
                    Translation::query()
                        ->automatic()
                        ->count(),
                ],
                [
                    'Traductions manuelles',
                    Translation::query()
                        ->manual()
                        ->count(),
                ],
            ]
        );

        // ============================================
        // TRADUCTIONS PAR LANGUE
        // ============================================

        $rows = Translation::query()
            ->select('target_locale')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('target_locale')
            ->orderBy('target_locale')
            ->get()
            ->map(fn ($row) => [
                $row->target_locale,
                $row->total,
            ])
            ->all();

        $this->info('TRADUCTIONS PAR LANGUE');

        $this->table(
            ['Langue', 'Total'],
            $rows
        );

        $this->newLine();

        return self::SUCCESS;
    }
}