<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    private const CACHE_PREFIX = 'gestphar.setting.';

    /**
     * Invalider le cache lorsqu'un paramètre change.
     */
    protected static function booted(): void
    {
        static::saved(function (Setting $setting): void {
            Cache::forget(
                self::CACHE_PREFIX . $setting->key
            );
        });

        static::deleted(function (Setting $setting): void {
            Cache::forget(
                self::CACHE_PREFIX . $setting->key
            );
        });
    }

    /**
     * Récupérer un paramètre.
     */
    public static function get(
        string $key,
        mixed $default = null
    ): mixed {

        $value = Cache::rememberForever(
            self::CACHE_PREFIX . $key,
            fn () => static::query()
                ->where('key', $key)
                ->value('value')
        );

        return $value ?? $default;
    }

    /**
     * Enregistrer ou mettre à jour un paramètre.
     */
    public static function set(
        string $key,
        mixed $value
    ): void {

        if (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        } elseif (is_array($value) || is_object($value)) {
            $value = json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
        } elseif ($value !== null) {
            $value = (string) $value;
        }

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget(
            self::CACHE_PREFIX . $key
        );
    }

    /**
     * Récupérer un contenu selon la langue.
     */
    public static function localized(
        string $key,
        mixed $default = null,
        ?string $locale = null
    ): mixed {

        $locale = $locale ?? app()->getLocale();

        $locale = $locale === 'en' ? 'en' : 'fr';

        $value = static::get(
            $key . '_' . $locale
        );

        if (filled($value)) {
            return $value;
        }

        // Compatibilité avec les anciennes clés françaises.
        if ($locale === 'fr') {
            $legacyValue = static::get($key);

            if (filled($legacyValue)) {
                return $legacyValue;
            }
        }

        return $default;
    }

    /**
     * Récupérer une liste bilingue.
     */
    public static function localizedList(
        string $key,
        array $default = [],
        ?string $locale = null
    ): array {

        $value = static::localized(
            $key,
            null,
            $locale
        );

        if (blank($value)) {
            return $default;
        }

        $items = preg_split(
            '/\r\n|\r|\n/',
            $value
        );

        return array_values(
            array_filter(
                array_map('trim', $items),
                fn ($item) => $item !== ''
            )
        );
    }

    /**
     * Récupérer un paramètre booléen.
     */
    public static function boolean(
        string $key,
        bool $default = false
    ): bool {

        $value = static::get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * Vérifier l'existence d'un paramètre.
     */
    public static function has(string $key): bool
    {
        return static::get($key) !== null;
    }

    /**
     * Supprimer un paramètre.
     */
    public static function forget(string $key): void
    {
        static::query()
            ->where('key', $key)
            ->delete();

        Cache::forget(
            self::CACHE_PREFIX . $key
        );
    }

    /**
     * Vider le cache des paramètres connus.
     *
     * À utiliser après une opération administrative
     * qui modifie directement plusieurs paramètres.
     */
    public static function clearCache(): void
    {
        static::query()
            ->pluck('key')
            ->each(function ($key): void {
                Cache::forget(
                    self::CACHE_PREFIX . $key
                );
            });
    }
}