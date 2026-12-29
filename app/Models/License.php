<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'order_id',
        'license_key',
        'machine_id',
        'reset_count',
        'max_resets',
        'last_reset_at',
        'activated_at',
        'expires_at',
    ];

    protected $casts = [
        'reset_count' => 'integer',
        'max_resets' => 'integer',
        'last_reset_at' => 'datetime',
        'activated_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    // ============================================
    // COMMANDE
    // ============================================

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // ============================================
    // REINITIALISATIONS
    // ============================================

    public function resetLogs(): HasMany
    {
        return $this->hasMany(ResetLog::class);
    }

    // ============================================
    // STATIONS BLOQUEES
    // ============================================

    public function blockedMachines(): HasMany
    {
        return $this->hasMany(BlockedMachine::class);
    }

    public function activeBlockedMachines(): HasMany
    {
        return $this->blockedMachines()
            ->whereNull('unlocked_at');
    }

    public function unlockedMachines(): HasMany
    {
        return $this->blockedMachines()
            ->whereNotNull('unlocked_at');
    }

    // ============================================
    // INSTALLATIONS CLIENTES
    // ============================================

    public function installations(): HasMany
    {
        return $this->hasMany(
            ClientInstallation::class
        );
    }

    public function enabledInstallations(): HasMany
    {
        return $this->installations()
            ->enabled();
    }

    public function disabledInstallations(): HasMany
    {
        return $this->installations()
            ->disabled();
    }

    public function onlineInstallations(): HasMany
    {
        return $this->installations()
            ->online();
    }

    public function offlineInstallations(): HasMany
    {
        return $this->installations()
            ->offline();
    }

    // ============================================
    // INCIDENTS TECHNIQUES
    // ============================================

    public function applicationErrors(): HasMany
    {
        return $this->hasMany(
            ApplicationError::class
        );
    }

    public function unresolvedApplicationErrors(): HasMany
    {
        return $this->applicationErrors()
            ->unresolved();
    }

    // ============================================
    // AUTORISATION DE LA LICENCE
    // ============================================

    public function isActive(): bool
    {
        return ($this->order?->isPaid() ?? false) && !$this->isExpired();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now());
    }

    public function isBlocked(): bool
    {
        return $this->order?->status === 'blocked';
    }

    public function hasMachine(): bool
    {
        return filled($this->machine_id);
    }

    public function isActivated(): bool
    {
        return $this->activated_at !== null;
    }

    // ============================================
    // BLOCAGE DES STATIONS
    // ============================================

    public function isMachineBlocked(
        ?string $machineId = null
    ): bool {

        $machineId = $machineId ?? $this->machine_id;

        if (blank($machineId)) {
            return false;
        }

        return $this->blockedMachines()
            ->where('machine_id', $machineId)
            ->whereNull('unlocked_at')
            ->exists();
    }

    // ============================================
    // REINITIALISATION DE LICENCE
    // ============================================

    public function remainingResets(): int
    {
        return max(
            0,
            $this->max_resets - $this->reset_count
        );
    }

    public function canReset(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        if (!$this->hasMachine()) {
            return false;
        }

        if ($this->isMachineBlocked()) {
            return false;
        }

        if ($this->remainingResets() <= 0) {
            return false;
        }

        if (
            $this->last_reset_at &&
            $this->last_reset_at
                ->copy()
                ->addHours(24)
                ->isFuture()
        ) {
            return false;
        }

        return true;
    }
}