<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderRecoveryToken extends Model
{
    protected $fillable = [
        'email',
        'token_hash',
        'locale',
        'expires_at',
        'used_at',
        'ip_address',
    ];

    /**
     * Empêcher l'exposition des informations sensibles
     * lors de la sérialisation du modèle.
     */
    protected $hidden = [
        'token_hash',
        'ip_address',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    /**
     * Vérifier si le jeton a expiré.
     */
    public function isExpired(): bool
    {
        return $this->expires_at === null
            || $this->expires_at->lessThanOrEqualTo(now());
    }

    /**
     * Vérifier si le jeton a déjà été utilisé.
     */
    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    /**
     * Vérifier si le jeton est encore utilisable.
     */
    public function isValid(): bool
    {
        return !$this->isUsed()
            && !$this->isExpired();
    }

    /**
     * Rechercher uniquement les jetons actifs.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('used_at')
            ->where('expires_at', '>', now());
    }

    /**
     * Rechercher les jetons expirés.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query
            ->where('expires_at', '<=', now());
    }

    /**
     * Consommer le jeton de manière atomique.
     *
     * Une seule requête concurrente peut réussir.
     */
    public function consume(): bool
    {
        $now = now();

        $updated = static::query()
            ->whereKey($this->getKey())
            ->whereNull('used_at')
            ->where('expires_at', '>', $now)
            ->update([
                'used_at' => $now,
            ]);

        if ($updated === 1) {
            $this->refresh();

            return true;
        }

        return false;
    }

    /**
     * Générer l'empreinte SHA-256 d'un jeton.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}