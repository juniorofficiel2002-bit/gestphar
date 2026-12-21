<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SettingsService
{
    private const SENSITIVE_PATTERN =
        '/password|secret|token|api_key|access_key|private_key|credential/i';

    /**
     * Récupérer un paramètre.
     */
    public function get(
        string $key,
        mixed $default = null
    ): mixed {
        return Setting::get($key, $default);
    }

    /**
     * Récupérer plusieurs paramètres.
     */
    public function all(array $keys = []): array
    {
        $query = Setting::query();

        if ($keys !== []) {
            $query->whereIn('key', $keys);
        }

        return $query->pluck('value', 'key')->all();
    }

    /**
     * Enregistrer un paramètre.
     */
    public function set(string $key, mixed $value): void
    {
        $this->setMany([
            $key => $value,
        ]);
    }

    /**
     * Enregistrer plusieurs paramètres avec audit.
     */
    public function setMany(array $settings): void
    {
        if ($settings === []) {
            return;
        }

        DB::transaction(function () use ($settings) {

            $changes = [];

            foreach ($settings as $key => $value) {

                if (
                    !is_string($key)
                    || $key === ''
                    || strlen($key) > 191
                ) {
                    throw new \InvalidArgumentException(
                        'Invalid setting key.'
                    );
                }

                $oldValue = Setting::get($key);

                $newValue = $this->normalize($value);

                $normalizedOld = $oldValue === null
                    ? null
                    : $this->normalize($oldValue);

                if ($normalizedOld === $newValue) {
                    continue;
                }

                Setting::set($key, $newValue);

                if (!preg_match(
                    self::SENSITIVE_PATTERN,
                    $key
                )) {
                    $changes[$key] = [
                        'old' => $normalizedOld,
                        'new' => $newValue,
                    ];
                }
            }

            if ($changes !== []) {
                $this->writeAudit($changes);
            }
        });
    }

    /**
     * Journaliser les modifications.
     */
    private function writeAudit(array $changes): void
    {
        AuditLog::query()->forceCreate([

            'user_id' => Auth::id(),

            'action' => 'settings.updated',

            'subject_type' => Setting::class,

            'subject_id' => null,

            'description' =>
                'Modification des paramètres GESTPHAR.',

            'metadata' => [
                'changes' => $changes,
                'changed_count' => count($changes),
                'source' => 'admin_settings',
            ],

            'ip_address' => request()->ip(),

        ]);
    }

    /**
     * Récupérer un booléen.
     */
    public function boolean(
        string $key,
        bool $default = false
    ): bool {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * Récupérer un entier.
     */
    public function integer(
        string $key,
        int $default = 0
    ): int {
        $value = $this->get($key);

        return is_numeric($value)
            ? (int) $value
            : $default;
    }

    /**
     * Récupérer un montant décimal.
     */
    public function decimal(
        string $key,
        float $default = 0
    ): float {
        $value = $this->get($key);

        return is_numeric($value)
            ? (float) $value
            : $default;
    }

    /**
     * Récupérer une valeur bilingue.
     */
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

    /**
     * Vérifier l'existence d'un paramètre.
     */
    public function exists(string $key): bool
    {
        return Setting::where('key', $key)->exists();
    }

    /**
     * Vérifier plusieurs paramètres.
     */
    public function configured(array $keys): bool
    {
        foreach ($keys as $key) {
            if (blank($this->get($key))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Normaliser les valeurs.
     */
    private function normalize(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value) || is_object($value)) {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
        }

        return (string) ($value ?? '');
    }

    /**
     * Valider les paramètres.
     */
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
