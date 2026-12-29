<?php

use App\Services\TranslationService;

if (!function_exists('tr')) {

    /**
     * Traduire un texte générique rédigé en français.
     *
     * Les variables sont insérées localement après
     * la traduction du texte original.
     */
    function tr(
        string $text,
        array|string|null $replace = [],
        ?string $locale = null
    ): string {

        // Compatibilité avec les anciens appels :
        // tr('Bienvenue', 'en')

        if (is_string($replace)) {

            $locale = $replace;

            $replace = [];

        }

        $replace ??= [];

        // Traduire uniquement le texte générique.

        $translated = app(
            TranslationService::class
        )->translate(
            $text,
            $locale
        );

        // Insérer les variables localement.

        $replacements = [];

        foreach ($replace as $key => $value) {

            if (
                !is_scalar($value)
                && !$value instanceof \Stringable
                && $value !== null
            ) {
                continue;
            }

            $key = ltrim(
                (string) $key,
                ':'
            );

            if ($key === '') {
                continue;
            }

            $replacements[':' . $key] =
                (string) $value;

        }

        return strtr(
            $translated,
            $replacements
        );
    }
}