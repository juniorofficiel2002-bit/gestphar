<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Récupérer un paramètre du site.
     */
    public static function get($key, $default = null)
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Enregistrer ou mettre à jour un paramètre.
     */
    public static function set(string $key, $value): void
    {
        if (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        }

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Récupérer un contenu selon la langue actuelle.
     */
    public static function localized(
        string $key,
        $default = null,
        ?string $locale = null
    ) {
        $locale = $locale ?? app()->getLocale();

        $locale = $locale === 'en' ? 'en' : 'fr';

        $value = static::get($key . '_' . $locale);

        if (filled($value)) {
            return $value;
        }

        // Compatibilité avec les anciens paramètres français.
        if ($locale === 'fr') {
            $legacyValue = static::get($key);

            if (filled($legacyValue)) {
                return $legacyValue;
            }
        }

        return $default;
    }

    /**
     * Récupérer un paramètre bilingue sous forme de liste.
     * Une fonctionnalité par ligne.
     */
    public static function localizedList(
        string $key,
        array $default = [],
        ?string $locale = null
    ): array {
        $value = static::localized($key, null, $locale);

        if (blank($value)) {
            return $default;
        }

        $items = preg_split('/\r\n|\r|\n/', $value);

        return array_values(
            array_filter(
                array_map('trim', $items),
                fn ($item) => $item !== ''
            )
        );
    }
}