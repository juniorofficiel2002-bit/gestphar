<?php

namespace App\Console\Commands;

use App\Jobs\TranslateTextJob;
use App\Models\Translation;
use App\Services\TranslationPlaceholderService;
use App\Services\TranslationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class TranslationWarmupCommand extends Command
{
    protected $signature =
        'gestphar:translations-warmup
        {--locale=en : Langue cible}
        {--limit=100 : Nombre maximal de textes}
        {--execute : Autoriser les traductions}
        {--sync : Traduire immédiatement}';

    protected $description =
        'Précharger les traductions du catalogue GESTPHAR';

    public function handle(
        TranslationService $service,
        TranslationPlaceholderService $placeholders
    ): int {

        $locale = (string) $this->option('locale');

        $limit = max(
            1,
            min(
                1000,
                (int) $this->option('limit')
            )
        );

        $execute = (bool) $this->option('execute');

        $sync = (bool) $this->option('sync');

        $source = config(
            'translation.source_locale',
            'fr'
        );

        $supported = config(
            'translation.supported_locales',
            []
        );

        // ============================================
        // VALIDATION
        // ============================================

        if (
            !array_key_exists($locale, $supported)
            || $locale === $source
        ) {

            $this->error(
                'La langue cible est invalide.'
            );

            return self::FAILURE;
        }

        // ============================================
        // CATALOGUE
        // ============================================

        $texts = collect(
            config('translation_catalog', [])
        )
            ->filter(fn ($text) =>
                is_string($text)
                && trim($text) !== ''
                && mb_strlen($text) <=
                    config(
                        'translation.max_text_length',
                        5000
                    )
            )
            ->unique()
            ->values();

        $hasTable = Schema::hasTable(
            'translations'
        );

        $existing = collect();

        if ($hasTable) {

            $existing = Translation::query()
                ->where('source_locale', $source)
                ->where('target_locale', $locale)
                ->get([
                    'source_hash',
                    'source_text',
                    'translated_text',
                ])
                ->filter(fn (Translation $translation) =>
                    trim($translation->translated_text) !== ''
                    && $placeholders->validate(
                        $translation->source_text,
                        $translation->translated_text
                    )
                )
                ->pluck('source_hash')
                ->flip();
        }

        $missing = $texts
            ->reject(fn (string $text) =>
                $existing->has(
                    hash('sha256', $text)
                )
            )
            ->values();

        $selected = $missing
            ->take($limit)
            ->values();

        // ============================================
        // RAPPORT
        // ============================================

        $this->info(
            'GESTPHAR - PRECHARGEMENT DES TRADUCTIONS'
        );

        $this->table(
            ['Paramètre', 'Valeur'],
            [
                ['Langue source', $source],
                ['Langue cible', $locale],
                ['Textes du catalogue', $texts->count()],
                [
                    'Traductions disponibles',
                    $texts->count() - $missing->count(),
                ],
                [
                    'Traductions manquantes',
                    $missing->count(),
                ],
                [
                    'Textes sélectionnés',
                    $selected->count(),
                ],
                [
                    'Caractères sources sélectionnés',
                    $selected->sum(
                        fn ($text) => mb_strlen($text)
                    ),
                ],
                [
                    'Mode',
                    !$execute
                        ? 'Simulation'
                        : ($sync
                            ? 'Synchrone'
                            : 'Asynchrone'),
                ],
            ]
        );

        // ============================================
        // SIMULATION PAR DEFAUT
        // ============================================

        if (!$execute) {

            $this->info(
                'Simulation terminée.'
            );

            $this->info(
                'Aucun appel API et aucune traduction enregistrée.'
            );

            return self::SUCCESS;
        }

        // ============================================
        // VERIFICATIONS AVANT EXECUTION
        // ============================================

        if (!$hasTable) {

            $this->error(
                'La table translations est indisponible.'
            );

            return self::FAILURE;
        }

        if (!config('translation.enabled')) {

            $this->error(
                'La traduction automatique est désactivée.'
            );

            return self::FAILURE;
        }

        if (
            config('translation.provider') !== 'google'
            || blank(config('translation.google.api_key'))
        ) {

            $this->error(
                'Le fournisseur de traduction n’est pas configuré.'
            );

            return self::FAILURE;
        }

        if (
            !$sync
            && config('queue.default') === 'sync'
        ) {

            $this->error(
                'Une file d’attente asynchrone est nécessaire.'
            );

            return self::FAILURE;
        }

        // ============================================
        // EXECUTION
        // ============================================

        $processed = 0;

        $available = 0;

        $unavailable = 0;

        $progress = $this->output
            ->createProgressBar(
                $selected->count()
            );

        $progress->start();

        foreach ($selected as $text) {

            if ($sync) {

                $service->translateNow(
                    $text,
                    $locale
                );

                $translation = Translation::query()
                    ->where(
                        'source_hash',
                        hash('sha256', $text)
                    )
                    ->where(
                        'source_locale',
                        $source
                    )
                    ->where(
                        'target_locale',
                        $locale
                    )
                    ->first();

                if (
                    $translation !== null
                    && trim($translation->translated_text) !== ''
                    && $placeholders->validate(
                        $text,
                        $translation->translated_text
                    )
                ) {

                    $available++;

                } else {

                    $unavailable++;

                }

            } else {

                TranslateTextJob::dispatch(
                    $text,
                    $locale
                );

            }

            $processed++;

            $progress->advance();
        }

        $progress->finish();

        $this->newLine(2);

        $this->table(
            ['Résultat', 'Total'],
            [
                ['Textes traités', $processed],
                [
                    'Demandes de mise en file',
                    $sync ? 0 : $processed,
                ],
                [
                    'Traductions disponibles après traitement',
                    $available,
                ],
                [
                    'Traductions non disponibles',
                    $unavailable,
                ],
            ]
        );

        $this->info(
            'Préchargement terminé.'
        );

        return self::SUCCESS;
    }
}