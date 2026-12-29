<?php

namespace App\Services;

use App\Jobs\TranslateTextJob;
use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class TranslationService
{
    public function __construct(
        private readonly TranslationPlaceholderService $placeholders,
        private readonly TranslationQuotaService $quota
    ) {
    }

    // ============================================
    // CONFIGURATION
    // ============================================

    private function sourceLocale(): string
    {
        return config(
            'translation.source_locale',
            'fr'
        );
    }

    private function supported(string $locale): bool
    {
        return array_key_exists(
            $locale,
            config('translation.supported_locales', [])
        );
    }

    private function eligible(
        string $text,
        string $locale
    ): bool {

        return trim($text) !== ''

            && $locale !== $this->sourceLocale()

            && $this->supported($locale)

            && mb_strlen($text) <=
                config('translation.max_text_length', 5000);
    }

    private function cacheKey(
        string $text,
        string $locale
    ): string {

        return implode(':', [

            'gestphar',

            'translation',

            $this->sourceLocale(),

            $locale,

            hash('sha256', $text),

        ]);
    }

    private function providerAvailable(): bool
    {
        return config('translation.enabled', false)

            && config('translation.provider') === 'google'

            && filled(
                config('translation.google.api_key')
            );
    }

    // ============================================
    // RECHERCHE DES TRADUCTIONS EXISTANTES
    // ============================================

    private function existing(
        string $text,
        string $locale
    ): ?string {

        $key = $this->cacheKey($text, $locale);

        $cached = Cache::get($key);

        if (
            is_string($cached)
            && trim($cached) !== ''
            && $this->placeholders->validate($text, $cached)
        ) {
            return $cached;
        }

        $translation = Translation::query()

            ->where(
                'source_hash',
                hash('sha256', $text)
            )

            ->where(
                'source_locale',
                $this->sourceLocale()
            )

            ->where('target_locale', $locale)

            ->first();

        if (
            $translation === null

            || trim($translation->translated_text) === ''

            || !$this->placeholders->validate(
                $text,
                $translation->translated_text
            )
        ) {
            return null;
        }

        Cache::put(

            $key,

            $translation->translated_text,

            config('translation.cache_ttl', 86400)

        );

        return $translation->translated_text;
    }

    // ============================================
    // TRADUCTION UTILISEE PAR L'INTERFACE
    // ============================================

    public function translate(
        string $text,
        ?string $locale = null
    ): string {

        $locale ??= app()->getLocale();

        if (!$this->eligible($text, $locale)) {
            return $text;
        }

        try {

            if (!Schema::hasTable('translations')) {
                return $text;
            }

            $existing = $this->existing(
                $text,
                $locale
            );

            if ($existing !== null) {
                return $existing;
            }

            if (!$this->providerAvailable()) {
                return $text;
            }

            $key = $this->cacheKey(
                $text,
                $locale
            );

            if (Cache::has($key . ':failure')) {
                return $text;
            }

            if (config('translation.async', true)) {

                // Ne pas exécuter une traduction distante
                // pendant l'affichage si la queue est synchrone.

                if (config('queue.default') === 'sync') {
                    return $text;
                }

                TranslateTextJob::dispatch(
                    $text,
                    $locale
                );

                return $text;
            }

            return $this->translateNow(
                $text,
                $locale
            );

        } catch (Throwable) {

            return $text;
        }
    }

    // ============================================
    // TRADUCTION EFFECTIVE
    // ============================================

    public function translateNow(
        string $text,
        string $locale
    ): string {

        if (!$this->eligible($text, $locale)) {
            return $text;
        }

        try {

            if (!Schema::hasTable('translations')) {
                return $text;
            }

            $existing = $this->existing(
                $text,
                $locale
            );

            if ($existing !== null) {
                return $existing;
            }

            if (!$this->providerAvailable()) {
                return $text;
            }

            $key = $this->cacheKey(
                $text,
                $locale
            );

            return Cache::lock(

                $key . ':lock',

                config('translation.lock_seconds', 60)

            )->get(function () use (
                $text,
                $locale,
                $key
            ): string {

                $existing = $this->existing(
                    $text,
                    $locale
                );

                if ($existing !== null) {
                    return $existing;
                }

                if (Cache::has($key . ':failure')) {
                    return $text;
                }

                // Protéger les variables.

                $protected = $this->placeholders
                    ->protect($text);

                // Réserver le quota avant l'appel API.

                if (!$this->quota->reserve(
                    mb_strlen($protected['text'])
                )) {

                    $this->markFailure(
                        $key,
                        'QUOTA_UNAVAILABLE'
                    );

                    return $text;
                }

                // Traduire le texte protégé.

                $translated = $this->translateWithGoogle(

                    $protected['text'],

                    $locale

                );

                if (
                    $translated === null
                    || trim($translated) === ''
                ) {

                    $this->markFailure(
                        $key,
                        'PROVIDER_FAILURE'
                    );

                    return $text;
                }

                // Restaurer les variables originales.

                $translated = $this->placeholders
                    ->restore(
                        $translated,
                        $protected['placeholders']
                    );

                if (
                    $translated === null

                    || !$this->placeholders->validate(
                        $text,
                        $translated
                    )
                ) {

                    $this->markFailure(
                        $key,
                        'INVALID_PLACEHOLDERS'
                    );

                    return $text;
                }

                // Ne jamais écraser une traduction existante.

                $translation = Translation::query()
                    ->firstOrCreate([

                        'source_hash' =>
                            hash('sha256', $text),

                        'source_locale' =>
                            $this->sourceLocale(),

                        'target_locale' => $locale,

                    ], [

                        'source_text' => $text,

                        'translated_text' => $translated,

                        'provider' => 'google',

                        'is_manual' => false,

                        'translated_at' => now(),

                    ]);

                if (!$this->placeholders->validate(
                    $text,
                    $translation->translated_text
                )) {
                    return $text;
                }

                Cache::put(

                    $key,

                    $translation->translated_text,

                    config('translation.cache_ttl', 86400)

                );

                Cache::forget($key . ':failure');

                return $translation->translated_text;

            }) ?: $text;

        } catch (Throwable) {

            return $text;
        }
    }

    // ============================================
    // FOURNISSEUR GOOGLE
    // ============================================

    private function translateWithGoogle(
        string $text,
        string $locale
    ): ?string {

        try {

            $response = Http::acceptJson()

                ->asJson()

                ->withHeaders([

                    'X-Goog-Api-Key' =>
                        config('translation.google.api_key'),

                ])

                ->connectTimeout(
                    config('translation.connect_timeout', 3)
                )

                ->timeout(
                    config('translation.timeout', 10)
                )

                ->post(

                    config('translation.google.endpoint'),

                    [

                        'q' => $text,

                        'source' => $this->sourceLocale(),

                        'target' => $locale,

                        'format' => 'text',

                    ]

                );

            if (!$response->successful()) {
                return null;
            }

            $translated = $response->json(
                'data.translations.0.translatedText'
            );

            if (!is_string($translated)) {
                return null;
            }

            return html_entity_decode(

                $translated,

                ENT_QUOTES | ENT_HTML5,

                'UTF-8'

            );

        } catch (Throwable) {

            return null;
        }
    }

    // ============================================
    // GESTION DES ECHECS
    // ============================================

    private function markFailure(
        string $key,
        string $reason
    ): void {

        Cache::put(

            $key . ':failure',

            true,

            config(
                'translation.failure_cache_ttl',
                300
            )

        );

        if (config('translation.log_failures', true)) {

            Log::warning(
                'GESTPHAR : traduction indisponible.',
                [
                    'reason' => $reason,
                ]
            );
        }
    }
}