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

    // ============================================
    // EVENEMENTS DU MODELE
    // ============================================

    protected static function booted(): void
    {
        static::saved(function (Setting $setting): void {

            static::invalidateAfterCommit(
                $setting->key,
                $setting
            );

        });

        static::deleted(function (Setting $setting): void {

            static::invalidateAfterCommit(
                $setting->key,
                $setting
            );

        });
    }

    // ============================================
    // CLE DU CACHE
    // ============================================

    private static function cacheKey(
        string $key
    ): string {

        return self::CACHE_PREFIX . $key;
    }

    // ============================================
    // INVALIDATION DU CACHE
    // ============================================

    public static function invalidateCache(
        string $key
    ): void {

        Cache::forget(
            static::cacheKey($key)
        );
    }

    public static function invalidateMany(
        array $keys
    ): void {

        foreach (array_unique($keys) as $key) {

            if (is_string($key) && $key !== '') {

                static::invalidateCache($key);

            }
        }
    }

    // ============================================
    // INVALIDATION APRES TRANSACTION
    // ============================================

    private static function invalidateAfterCommit(
        string $key,
        ?self $model = null
    ): void {

        $connection = (
            $model ?? new static()
        )->getConnection();

        if ($connection->transactionLevel() > 0) {

            $connection->afterCommit(
                static function () use ($key): void {

                    static::invalidateCache($key);

                }
            );

            return;
        }

        static::invalidateCache($key);
    }

    // ============================================
    // LECTURE DES PARAMETRES
    // ============================================

    public static function get(
        string $key,
        mixed $default = null
    ): mixed {

        $model = new static();

        // Ne pas alimenter le cache avec des valeurs
        // provenant d'une transaction non validee.

        if (
            $model->getConnection()
                ->transactionLevel() > 0
        ) {

            return static::query()

                ->where('key', $key)

                ->value('value')

                ?? $default;
        }

        $value = Cache::rememberForever(

            static::cacheKey($key),

            fn () => static::query()

                ->where('key', $key)

                ->value('value')

        );

        return $value ?? $default;
    }

    // ============================================
    // NORMALISATION DES VALEURS
    // ============================================

    public static function normalizeValue(
        mixed $value
    ): ?string {

        if ($value === null) {

            return null;
        }

        if (is_bool($value)) {

            return $value
                ? 'true'
                : 'false';
        }

        if (
            is_array($value)

            || is_object($value)
        ) {

            return json_encode(

                $value,

                JSON_THROW_ON_ERROR

                | JSON_UNESCAPED_UNICODE

            );
        }

        return (string) $value;
    }

    // ============================================
    // ENREGISTREMENT DES PARAMETRES
    // ============================================

    public static function set(
        string $key,
        mixed $value
    ): void {

        $record = static::updateOrCreate(

            ['key' => $key],

            [
                'value' =>
                    static::normalizeValue($value),
            ]

        );

        // Les evenements du modele assurent
        // l'invalidation du cache.

        if (!$record->wasRecentlyCreated
            && !$record->wasChanged()) {

            static::invalidateAfterCommit(
                $key,
                $record
            );
        }
    }

    // ============================================
    // LECTURE MULTILINGUE
    // ============================================

    public static function localized(
        string $key,
        mixed $default = null,
        ?string $locale = null
    ): mixed {

        $locale = $locale ?? app()->getLocale();

        $locale = $locale === 'en'
            ? 'en'
            : 'fr';

        $value = static::get(
            $key . '_' . $locale
        );

        if (filled($value)) {

            return $value;
        }

        // Compatibilite historique francaise.

        if ($locale === 'fr') {

            $legacyValue = static::get($key);

            if (filled($legacyValue)) {

                return $legacyValue;
            }
        }

        return $default;
    }

    // ============================================
    // LISTES MULTILINGUES
    // ============================================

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

        if (
            !is_string($value)

            || blank($value)
        ) {

            return $default;
        }

        $items = preg_split(

            '/\r\n|\r|\n/',

            $value

        );

        if ($items === false) {

            return $default;
        }

        return array_values(

            array_filter(

                array_map(
                    'trim',
                    $items
                ),

                fn ($item) => $item !== ''

            )

        );
    }

    // ============================================
    // PARAMETRES BOOLEENS
    // ============================================

    public static function boolean(
        string $key,
        bool $default = false
    ): bool {

        $value = static::get($key);

        if ($value === null) {

            return $default;
        }

        // Une valeur invalide reste desactivee.

        return filter_var(

            $value,

            FILTER_VALIDATE_BOOLEAN

        );
    }

    // ============================================
    // PARAMETRES ENTIERS
    // ============================================

    public static function integer(
        string $key,
        int $default = 0
    ): int {

        $value = static::get($key);

        if ($value === null) {

            return $default;
        }

        $integer = filter_var(

            $value,

            FILTER_VALIDATE_INT

        );

        return $integer === false

            ? $default

            : $integer;
    }

    // ============================================
    // PARAMETRES DECIMAUX
    // ============================================

    public static function decimal(
        string $key,
        float $default = 0
    ): float {

        $value = static::get($key);

        if (!is_numeric($value)) {

            return $default;
        }

        $number = (float) $value;

        return is_finite($number)

            ? $number

            : $default;
    }

    // ============================================
    // EXISTENCE D'UN PARAMETRE
    // ============================================

    public static function has(
        string $key
    ): bool {

        return static::get($key) !== null;
    }

    // ============================================
    // SUPPRESSION D'UN PARAMETRE
    // ============================================

    public static function forget(
        string $key
    ): void {

        static::query()

            ->where('key', $key)

            ->delete();

        static::invalidateAfterCommit($key);
    }

    // ============================================
    // NETTOYAGE DU CACHE DES PARAMETRES
    // ============================================

    public static function clearCache(): void
    {
        static::query()

            ->pluck('key')

            ->each(function ($key): void {

                static::invalidateAfterCommit(
                    $key
                );

            });
    }
    public static function portalImage(string $key): string
    {
        $value = static::get($key);
        if (in_array($key, ['site_logo_url', 'site_favicon_url'], true) && is_string($value)
            && preg_match('/^gp-brand:([a-f0-9]{32}\.(?:png|jpg|webp))$/D', $value, $match)) {
            return route('gp.brand.image', ['name' => $match[1]]);
        }

        if (is_string($value) && filter_var($value, FILTER_VALIDATE_URL)
            && strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https') {
            return $value;
        }
        return asset('images/logo.png');
    }
}