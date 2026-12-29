<?php

namespace App\Services;

class TranslationPlaceholderService
{
    private const PATTERN = '/(?<!:):[a-zA-Z_][a-zA-Z0-9_]*/';

    /**
     * Protéger les variables avant la traduction.
     */
    public function protect(string $text): array
    {
        $placeholders = [];

        $prefix = 'GPH' . bin2hex(random_bytes(8)) . 'VAR';

        $index = 0;

        $protected = preg_replace_callback(
            self::PATTERN,
            function (array $matches) use (
                &$placeholders,
                &$index,
                $prefix
            ): string {

                $token = $prefix . $index++ . 'END';

                $placeholders[$token] = $matches[0];

                return $token;
            },
            $text
        );

        return [
            'text' => $protected ?? $text,
            'placeholders' => $placeholders,
        ];
    }

    /**
     * Restaurer les variables après la traduction.
     *
     * Une traduction ayant perdu ou modifié un
     * marqueur doit être rejetée.
     */
    public function restore(
        string $translated,
        array $placeholders
    ): ?string {

        foreach ($placeholders as $token => $original) {

            if (substr_count($translated, $token) !== 1) {
                return null;
            }
        }

        return strtr($translated, $placeholders);
    }

    /**
     * Extraire les variables d'un texte.
     */
    public function extract(string $text): array
    {
        preg_match_all(
            self::PATTERN,
            $text,
            $matches
        );

        $variables = $matches[0] ?? [];

        sort($variables);

        return $variables;
    }

    /**
     * Vérifier l'intégrité des variables.
     */
    public function validate(
        string $original,
        string $translated
    ): bool {

        return $this->extract($original)
            === $this->extract($translated);
    }
}