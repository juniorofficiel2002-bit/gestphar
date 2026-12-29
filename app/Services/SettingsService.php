<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class SettingsService
{
    // ============================================
    // PARAMETRES SENSIBLES
    // ============================================

    private const SENSITIVE_PATTERN =
        '/password|secret|token|api[_-]?key|access[_-]?key|private[_-]?key|credential|authorization|signature|hmac/i';

    // ============================================
    // LECTURE DES PARAMETRES
    // ============================================

    public function get(
        string $key,
        mixed $default = null
    ): mixed {

        return Setting::get(

            $key,

            $default

        );
    }

    public function all(
        array $keys = []
    ): array {

        $query = Setting::query();

        if ($keys !== []) {

            $query->whereIn(

                'key',

                $keys

            );
        }

        return $query

            ->pluck('value', 'key')

            ->all();
    }

    // ============================================
    // ENREGISTREMENT INDIVIDUEL
    // ============================================

    public function set(
        string $key,
        mixed $value
    ): void {

        $this->setMany([

            $key => $value,

        ]);
    }

    // ============================================
    // ENREGISTREMENT TRANSACTIONNEL
    // ============================================

    public function setMany(
        array $settings
    ): void {

        if ($settings === []) {

            return;
        }

        $normalized = [];

        foreach ($settings as $key => $value) {

            $this->validateKey($key);

            $normalized[$key] =
                Setting::normalizeValue($value);
        }

        // Ordre stable des verrouillages SQL.

        ksort($normalized);

        $connection = (new Setting())
            ->getConnection();

        $connection->transaction(

            function () use ($normalized): void {

                $changes = [];

                foreach (
                    $normalized as $key => $newValue
                ) {

                    $record = Setting::query()

                        ->where('key', $key)

                        ->lockForUpdate()

                        ->first();

                    $oldValue =
                        Setting::normalizeValue(
                            $record?->value
                        );

                    // Ne pas reecrire les valeurs
                    // qui n'ont pas change.

                    if (
                        $record !== null

                        && $oldValue === $newValue
                    ) {

                        continue;
                    }

                    Setting::set(

                        $key,

                        $newValue

                    );

                    // Les valeurs sensibles ne
                    // doivent pas apparaitre dans
                    // les journaux administratifs.

                    if ($this->isSensitive($key)) {

                        $changes[$key] = [

                            'sensitive' => true,

                            'changed' => true,

                        ];

                        continue;
                    }

                    $changes[$key] = [

                        'old' => $oldValue,

                        'new' => $newValue,

                    ];
                }

                if ($changes !== []) {

                    $this->writeAudit(
                        $changes
                    );
                }

                // Le modele Setting invalide
                // les cles concernees apres
                // validation de la transaction.

            },

            3

        );
    }

    // ============================================
    // VALIDATION DES CLES
    // ============================================

    private function validateKey(
        mixed $key
    ): void {

        if (

            !is_string($key)

            || $key === ''

            || strlen($key) > 191

            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $key
            )

        ) {

            throw new InvalidArgumentException(
                'Invalid setting key.'
            );
        }
    }

    // ============================================
    // PROTECTION DES VALEURS SENSIBLES
    // ============================================

    private function isSensitive(
        string $key
    ): bool {

        return preg_match(

            self::SENSITIVE_PATTERN,

            $key

        ) === 1;
    }

    // ============================================
    // JOURNALISATION ADMINISTRATIVE
    // ============================================

    private function writeAudit(
        array $changes
    ): void {

        AuditLog::query()->forceCreate([

            'user_id' => Auth::id(),

            'action' => 'settings.updated',

            'subject_type' => Setting::class,

            'subject_id' => null,

            'description' =>
                'Modification des paramètres GESTPHAR.',

            'metadata' => [

                'changes' => $changes,

                'changed_count' => count(
                    $changes
                ),

                'source' => 'admin_settings',

            ],

            'ip_address' => app()->runningInConsole()

                ? null

                : request()->ip(),

        ]);
    }

    // ============================================
    // PARAMETRES BOOLEENS
    // ============================================

    public function boolean(
        string $key,
        bool $default = false
    ): bool {

        return Setting::boolean(

            $key,

            $default

        );
    }

    // ============================================
    // PARAMETRES ENTIERS
    // ============================================

    public function integer(
        string $key,
        int $default = 0
    ): int {

        return Setting::integer(

            $key,

            $default

        );
    }

    // ============================================
    // PARAMETRES DECIMAUX
    // ============================================

    public function decimal(
        string $key,
        float $default = 0
    ): float {

        return Setting::decimal(

            $key,

            $default

        );
    }

    // ============================================
    // PARAMETRES MULTILINGUES
    // ============================================

    public function localized(
        string $key,
        mixed $default = null,
        ?string $locale = null
    ): mixed {

        return Setting::localized(

            $key,

            $default,

            $locale

        );
    }

    // ============================================
    // LISTES MULTILINGUES
    // ============================================

    public function localizedList(
        string $key,
        array $default = [],
        ?string $locale = null
    ): array {

        return Setting::localizedList(

            $key,

            $default,

            $locale

        );
    }

    // ============================================
    // EXISTENCE DES PARAMETRES
    // ============================================

    public function exists(
        string $key
    ): bool {

        return Setting::query()

            ->where('key', $key)

            ->exists();
    }

    // ============================================
    // VERIFICATION DE LA CONFIGURATION
    // ============================================

    public function configured(
        array $keys
    ): bool {

        foreach ($keys as $key) {

            if (blank($this->get($key))) {

                return false;
            }
        }

        return true;
    }

    // ============================================
    // VALIDATION DES PARAMETRES
    // ============================================

    public function validate(
        array $data,
        array $rules,
        array $messages = []
    ): array {

        return Validator::make(

            $data,

            $rules,

            $messages

        )->validate();
    }
}