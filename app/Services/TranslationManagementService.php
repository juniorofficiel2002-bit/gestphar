<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TranslationManagementService
{
    public function __construct(
        private readonly TranslationPlaceholderService $placeholders,
        private readonly TranslationQuotaService $quota
    ) {
    }

    // ============================================
    // SECURITE ADMINISTRATIVE
    // ============================================

    private function authorize(): void
    {
        abort_unless(
            auth()->check()
            && (bool) auth()->user()->is_admin,
            403
        );
    }

    // ============================================
    // DISPONIBILITE
    // ============================================

    public function isAvailable(): bool
    {
        return Schema::hasTable('translations');
    }

    // ============================================
    // CLE DE CACHE
    // ============================================

    private function cacheKey(
        Translation $translation
    ): string {

        return implode(':', [
            'gestphar',
            'translation',
            $translation->source_locale,
            $translation->target_locale,
            $translation->source_hash,
        ]);
    }

    private function invalidateCache(
        Translation $translation
    ): void {

        $key = $this->cacheKey($translation);

        Cache::forget($key);

        Cache::forget($key . ':failure');
    }

    // ============================================
    // CATALOGUE FRANCAIS
    // ============================================

    public function catalog(): array
    {
        $this->authorize();

        return collect(
            config('translation_catalog', [])
        )
            ->filter(fn ($text) =>
                is_string($text)
                && trim($text) !== ''
            )
            ->unique()
            ->values()
            ->all();
    }

    // ============================================
    // STATISTIQUES GENERALES
    // ============================================

    public function statistics(): array
    {
        $this->authorize();

        $catalog = $this->catalog();

        $statistics = [

            'available' => $this->isAvailable(),

            'enabled' => (bool) config(
                'translation.enabled',
                false
            ),

            'provider' => config(
                'translation.provider',
                'google'
            ),

            'api_key_configured' => filled(
                config('translation.google.api_key')
            ),

            'source_locale' => config(
                'translation.source_locale',
                'fr'
            ),

            'supported_locales' => config(
                'translation.supported_locales',
                []
            ),

            'catalog_total' => count($catalog),

            'total_translations' => 0,

            'automatic_translations' => 0,

            'manual_translations' => 0,

            'quota' => $this->quota->statistics(),

            'languages' => [],

        ];

        $source = $statistics['source_locale'];

        foreach (
            $statistics['supported_locales']
            as $locale => $label
        ) {

            if ($locale === $source) {
                continue;
            }

            $statistics['languages'][$locale] = [

                'label' => $label,

                'available' => 0,

                'missing' => count($catalog),

                'coverage' => 0,

            ];
        }

        if (!$statistics['available']) {
            return $statistics;
        }

        $statistics['total_translations'] =
            Translation::query()->count();

        $statistics['automatic_translations'] =
            Translation::query()
                ->automatic()
                ->count();

        $statistics['manual_translations'] =
            Translation::query()
                ->manual()
                ->count();

        foreach (
            $statistics['languages']
            as $locale => $language
        ) {

            $missing = $this->missingTexts($locale);

            $total = count($catalog);

            $available = $total - count($missing);

            $statistics['languages'][$locale] = [

                'label' => $language['label'],

                'available' => $available,

                'missing' => count($missing),

                'coverage' => $total > 0
                    ? round(
                        ($available / $total) * 100,
                        2
                    )
                    : 0,

            ];
        }

        return $statistics;
    }

    // ============================================
    // TRADUCTIONS MANQUANTES
    // ============================================

    public function missingTexts(
        string $locale
    ): array {

        $this->authorize();

        $this->validateLocale($locale);

        $catalog = $this->catalog();

        if (!$this->isAvailable()) {
            return $catalog;
        }

        $existing = Translation::query()

            ->where(
                'source_locale',
                config('translation.source_locale', 'fr')
            )

            ->where('target_locale', $locale)

            ->get([
                'source_hash',
                'source_text',
                'translated_text',
            ])

            ->filter(fn (Translation $translation) =>

                trim($translation->translated_text) !== ''

                && $this->placeholders->validate(
                    $translation->source_text,
                    $translation->translated_text
                )

            )

            ->pluck('source_hash')

            ->flip();

        return collect($catalog)

            ->reject(fn (string $text) =>
                $existing->has(
                    hash('sha256', $text)
                )
            )

            ->values()

            ->all();
    }

    // ============================================
    // VALIDATION DE LA LANGUE
    // ============================================

    private function validateLocale(
        string $locale
    ): void {

        $supported = config(
            'translation.supported_locales',
            []
        );

        $source = config(
            'translation.source_locale',
            'fr'
        );

        if (
            $locale === $source
            || !array_key_exists($locale, $supported)
        ) {

            throw ValidationException::withMessages([

                'target_locale' =>
                    'La langue cible est invalide.',

            ]);
        }
    }

    // ============================================
    // VALIDATION DU TEXTE TRADUIT
    // ============================================

    private function validateTranslation(
        string $source,
        string $translated
    ): void {

        if (trim($translated) === '') {

            throw ValidationException::withMessages([

                'translated_text' =>
                    'La traduction ne peut pas être vide.',

            ]);
        }

        if (
            mb_strlen($translated) >
            config('translation.max_text_length', 5000) * 3
        ) {

            throw ValidationException::withMessages([

                'translated_text' =>
                    'La traduction est trop longue.',

            ]);
        }

        if (!$this->placeholders->validate(
            $source,
            $translated
        )) {

            throw ValidationException::withMessages([

                'translated_text' =>
                    'Les variables du texte original doivent être conservées.',

            ]);
        }
    }

    // ============================================
    // CORRECTION MANUELLE
    // ============================================

    public function updateManual(
        Translation $translation,
        string $translatedText
    ): Translation {

        $this->authorize();

        abort_unless(
            $this->isAvailable(),
            503
        );

        $translatedText = trim($translatedText);

        $updated = DB::transaction(function () use (
            $translation,
            $translatedText
        ): Translation {

            $record = Translation::query()

                ->lockForUpdate()

                ->findOrFail(
                    $translation->getKey()
                );

            $this->validateLocale(
                $record->target_locale
            );

            $this->validateTranslation(
                $record->source_text,
                $translatedText
            );

            $record->update([

                'translated_text' => $translatedText,

                'provider' => 'manual',

                'is_manual' => true,

                'translated_at' => now(),

            ]);

            $this->audit(
                'translation.updated_manually',
                $record,
                'Correction manuelle d’une traduction.'
            );

            return $record;

        }, 3);

        $this->invalidateCache($updated);

        return $updated;
    }

    // ============================================
    // CREATION D'UNE TRADUCTION MANUELLE
    // ============================================

    public function createManual(
        string $sourceText,
        string $targetLocale,
        string $translatedText
    ): Translation {

        $this->authorize();

        abort_unless(
            $this->isAvailable(),
            503
        );

        $this->validateLocale($targetLocale);

        if (!in_array(
            $sourceText,
            $this->catalog(),
            true
        )) {

            throw ValidationException::withMessages([

                'source_text' =>
                    'Le texte doit appartenir au catalogue autorisé.',

            ]);
        }

        $translatedText = trim($translatedText);

        $this->validateTranslation(
            $sourceText,
            $translatedText
        );

        $translation = DB::transaction(function () use (
            $sourceText,
            $targetLocale,
            $translatedText
        ): Translation {

            $record = Translation::query()
                ->updateOrCreate([

                    'source_hash' =>
                        hash('sha256', $sourceText),

                    'source_locale' =>
                        config('translation.source_locale', 'fr'),

                    'target_locale' => $targetLocale,

                ], [

                    'source_text' => $sourceText,

                    'translated_text' => $translatedText,

                    'provider' => 'manual',

                    'is_manual' => true,

                    'translated_at' => now(),

                ]);

            $this->audit(
                'translation.saved_manually',
                $record,
                'Enregistrement manuel d’une traduction.'
            );

            return $record;

        }, 3);

        $this->invalidateCache($translation);

        return $translation;
    }

    // ============================================
    // JOURNAL D'AUDIT
    // ============================================

    private function audit(
        string $action,
        Translation $translation,
        string $description
    ): void {

        AuditLog::query()->forceCreate([

            'user_id' => auth()->id(),

            'action' => $action,

            'subject_type' => 'Translation',

            'subject_id' => $translation->id,

            'description' => $description,

            'metadata' => [

                'source_hash' =>
                    $translation->source_hash,

                'source_locale' =>
                    $translation->source_locale,

                'target_locale' =>
                    $translation->target_locale,

                'is_manual' =>
                    $translation->is_manual,

            ],

            'ip_address' => request()->ip(),

        ]);
    }
}