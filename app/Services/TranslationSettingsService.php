<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Throwable;

class TranslationSettingsService
{
    // ============================================
    // VALEURS PAR DEFAUT
    // ============================================

    public static function defaults(): array
    {
        $limits = self::limits();

        return [

            'translation_enabled' => false,

            'translation_async' => (bool) config(
                'translation.async',
                true
            ),

            'translation_daily_character_limit' =>
                $limits['characters'],

            'translation_daily_request_limit' =>
                $limits['requests'],

            'translation_max_text_length' =>
                $limits['text_length'],

            'translation_log_failures' => (bool) config(
                'translation.log_failures',
                true
            ),

        ];
    }

    // ============================================
    // PLAFONDS AUTORISES PAR LE SERVEUR
    // ============================================

    public static function limits(): array
    {
        return [

            'characters' => max(
                0,
                (int) config(
                    'translation.daily_character_limit',
                    20000
                )
            ),

            'requests' => max(
                0,
                (int) config(
                    'translation.daily_request_limit',
                    200
                )
            ),

            'text_length' => max(
                1,
                min(
                    5000,
                    (int) config(
                        'translation.max_text_length',
                        5000
                    )
                )
            ),

        ];
    }

    // ============================================
    // DISPONIBILITE DU STOCKAGE
    // ============================================

    public function storageAvailable(): bool
    {
        try {

            return Schema::hasTable('settings');

        } catch (Throwable) {

            return false;

        }
    }

    // ============================================
    // LECTURE SECURISEE DES PARAMETRES
    // ============================================

    private function read(
        string $key,
        mixed $default
    ): mixed {

        try {

            if (!$this->storageAvailable()) {
                return $default;
            }

            return Setting::get(
                $key,
                $default
            );

        } catch (Throwable) {

            return $default;

        }
    }

    // ============================================
    // NORMALISATION DES BOOLEENS
    // ============================================

    private function boolean(
        string $key,
        bool $default
    ): bool {

        return filter_var(

            $this->read($key, $default),

            FILTER_VALIDATE_BOOLEAN,

            FILTER_NULL_ON_FAILURE

        ) ?? $default;
    }

    // ============================================
    // NORMALISATION DES ENTIERS
    // ============================================

    private function integer(
        string $key,
        int $default,
        int $minimum,
        int $maximum
    ): int {

        $value = filter_var(

            $this->read($key, $default),

            FILTER_VALIDATE_INT

        );

        if ($value === false) {

            $value = $default;

        }

        return max(

            $minimum,

            min($maximum, $value)

        );
    }

    // ============================================
    // AUTORISATION GLOBALE DU SERVEUR
    // ============================================

    public function serverEnabled(): bool
    {
        return (bool) config(
            'translation.enabled',
            false
        );
    }

    // ============================================
    // AUTORISATION ADMINISTRATIVE
    // ============================================

    public function adminEnabled(): bool
    {
        return $this->boolean(

            'translation_enabled',

            false

        );
    }

    // ============================================
    // ACTIVATION EFFECTIVE DU MOTEUR
    // ============================================

    public function enabled(): bool
    {
        return $this->serverEnabled()

            && $this->storageAvailable()

            && $this->adminEnabled();
    }

    // ============================================
    // LANGUE SOURCE
    // ============================================

    public function sourceLocale(): string
    {
        return 'fr';
    }

    // ============================================
    // LANGUES AUTORISEES
    // ============================================

    public function supportedLocales(): array
    {
        return config(

            'translation.supported_locales',

            [

                'fr' => 'Français',

                'en' => 'English',

            ]

        );
    }

    public function targetLocales(): array
    {
        $locales = $this->supportedLocales();

        unset(
            $locales[$this->sourceLocale()]
        );

        return $locales;
    }

    public function supportsLocale(
        string $locale
    ): bool {

        return array_key_exists(

            $locale,

            $this->supportedLocales()

        );
    }

    public function supportsTargetLocale(
        string $locale
    ): bool {

        return array_key_exists(

            $locale,

            $this->targetLocales()

        );
    }

    // ============================================
    // FOURNISSEUR DE TRADUCTION
    // ============================================

    public function provider(): string
    {
        return (string) config(

            'translation.provider',

            'google'

        );
    }

    // ============================================
    // VERIFICATION DE LA CLE API
    // ============================================

    public function apiKeyConfigured(): bool
    {
        return filled(

            config('translation.google.api_key')

        );
    }

    // ============================================
    // DISPONIBILITE DU FOURNISSEUR
    // ============================================

    public function providerAvailable(): bool
    {
        return $this->enabled()

            && $this->provider() === 'google'

            && $this->apiKeyConfigured();
    }

    // ============================================
    // TRADUCTION ASYNCHRONE
    // ============================================

    public function async(): bool
    {
        return $this->boolean(

            'translation_async',

            (bool) config(
                'translation.async',
                true
            )

        );
    }

    // ============================================
    // FILE D'ATTENTE
    // ============================================

    public function queue(): string
    {
        $queue = trim(

            (string) config(
                'translation.queue',
                'translations'
            )

        );

        return $queue !== ''

            ? $queue

            : 'translations';
    }

    // ============================================
    // DISPONIBILITE DE LA FILE ASYNCHRONE
    // ============================================

    public function asyncQueueAvailable(): bool
    {
        $connection = config('queue.default');

        if (

            !is_string($connection)

            || trim($connection) === ''

            || in_array(
                $connection,
                ['sync', 'null'],
                true
            )

        ) {

            return false;

        }

        $driver = config(
            "queue.connections.{$connection}.driver"
        );

        if (

            !is_string($driver)

            || in_array(
                $driver,
                ['sync', 'null'],
                true
            )

        ) {

            return false;

        }

        if ($driver === 'database') {

            try {

                $table = config(

                    "queue.connections.{$connection}.table",

                    'jobs'

                );

                $databaseConnection = config(

                    "queue.connections.{$connection}.connection"

                );

                return Schema::connection(

                    $databaseConnection
                        ?: config('database.default')

                )->hasTable($table);

            } catch (Throwable) {

                return false;

            }
        }

        return true;
    }

    // ============================================
    // LIMITE QUOTIDIENNE DE CARACTERES
    // ============================================

    public function dailyCharacterLimit(): int
    {
        $maximum = self::limits()['characters'];

        return $this->integer(

            'translation_daily_character_limit',

            $maximum,

            0,

            $maximum

        );
    }

    // ============================================
    // LIMITE QUOTIDIENNE DE REQUETES
    // ============================================

    public function dailyRequestLimit(): int
    {
        $maximum = self::limits()['requests'];

        return $this->integer(

            'translation_daily_request_limit',

            $maximum,

            0,

            $maximum

        );
    }

    // ============================================
    // LONGUEUR MAXIMALE DES TEXTES
    // ============================================

    public function maxTextLength(): int
    {
        $maximum = self::limits()['text_length'];

        return $this->integer(

            'translation_max_text_length',

            $maximum,

            1,

            $maximum

        );
    }

    // ============================================
    // JOURNALISATION DES ECHECS
    // ============================================

    public function logFailures(): bool
    {
        return $this->boolean(

            'translation_log_failures',

            (bool) config(
                'translation.log_failures',
                true
            )

        );
    }

    // ============================================
    // DISPONIBILITE DES QUOTAS
    // ============================================

    public function quotasEnabled(): bool
    {
        return $this->dailyCharacterLimit() > 0

            && $this->dailyRequestLimit() > 0;
    }

    // ============================================
    // AUTORISATION DES NOUVELLES TRADUCTIONS
    // ============================================

    public function canTranslate(): bool
    {
        return $this->providerAvailable()

            && $this->quotasEnabled();
    }

    // ============================================
    // AUTORISATION DU PRECHARGEMENT ASYNCHRONE
    // ============================================

    public function canDispatchTranslations(): bool
    {
        return $this->canTranslate()

            && $this->asyncQueueAvailable();
    }

    // ============================================
    // VALEURS DU FORMULAIRE ADMINISTRATIF
    // ============================================

    public function values(): array
    {
        return [

            'translation_enabled' =>
                $this->adminEnabled(),

            'translation_async' =>
                $this->async(),

            'translation_daily_character_limit' =>
                $this->dailyCharacterLimit(),

            'translation_daily_request_limit' =>
                $this->dailyRequestLimit(),

            'translation_max_text_length' =>
                $this->maxTextLength(),

            'translation_log_failures' =>
                $this->logFailures(),

        ];
    }

    // ============================================
    // REGLES DE VALIDATION
    // ============================================

    public static function rules(): array
    {
        $limits = self::limits();

        return [

            'translation_enabled' => [

                'required',

                'boolean',

            ],

            'translation_async' => [

                'required',

                'boolean',

            ],

            'translation_daily_character_limit' => [

                'required',

                'integer',

                'min:0',

                'max:' . $limits['characters'],

            ],

            'translation_daily_request_limit' => [

                'required',

                'integer',

                'min:0',

                'max:' . $limits['requests'],

            ],

            'translation_max_text_length' => [

                'required',

                'integer',

                'min:1',

                'max:' . $limits['text_length'],

            ],

            'translation_log_failures' => [

                'required',

                'boolean',

            ],

        ];
    }

    // ============================================
    // VALIDATION DES PARAMETRES
    // ============================================

    public function validate(array $data): array
    {
        $validated = Validator::make(

            $data,

            self::rules()

        )->validate();

        return [

            'translation_enabled' =>
                (bool) $validated['translation_enabled'],

            'translation_async' =>
                (bool) $validated['translation_async'],

            'translation_daily_character_limit' =>
                (int) $validated['translation_daily_character_limit'],

            'translation_daily_request_limit' =>
                (int) $validated['translation_daily_request_limit'],

            'translation_max_text_length' =>
                (int) $validated['translation_max_text_length'],

            'translation_log_failures' =>
                (bool) $validated['translation_log_failures'],

        ];
    }

    // ============================================
    // ENREGISTREMENT ADMINISTRATIF
    // ============================================

    public function save(array $data): void
    {
        abort_unless(

            auth()->check()

            && (bool) auth()->user()->is_admin,

            403

        );

        abort_unless(

            $this->storageAvailable(),

            503

        );

        $validated = $this->validate($data);

        app(SettingsService::class)

            ->setMany($validated);
    }

    // ============================================
    // ETAT GENERAL DU MOTEUR
    // ============================================

    public function status(): array
    {
        return [

            'storage_available' =>
                $this->storageAvailable(),

            'server_enabled' =>
                $this->serverEnabled(),

            'admin_enabled' =>
                $this->adminEnabled(),

            'enabled' =>
                $this->enabled(),

            'source_locale' =>
                $this->sourceLocale(),

            'supported_locales' =>
                $this->supportedLocales(),

            'target_locales' =>
                $this->targetLocales(),

            'provider' =>
                $this->provider(),

            'provider_available' =>
                $this->providerAvailable(),

            'api_key_configured' =>
                $this->apiKeyConfigured(),

            'async' =>
                $this->async(),

            'queue' =>
                $this->queue(),

            'queue_connection' =>
                config('queue.default'),

            'async_queue_available' =>
                $this->asyncQueueAvailable(),

            'daily_character_limit' =>
                $this->dailyCharacterLimit(),

            'daily_request_limit' =>
                $this->dailyRequestLimit(),

            'max_text_length' =>
                $this->maxTextLength(),

            'quotas_enabled' =>
                $this->quotasEnabled(),

            'can_translate' =>
                $this->canTranslate(),

            'can_dispatch_translations' =>
                $this->canDispatchTranslations(),

            'log_failures' =>
                $this->logFailures(),

        ];
    }
}