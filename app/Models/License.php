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
    ];

    protected $casts = [
        'reset_count' => 'integer',
        'max_resets' => 'integer',
        'last_reset_at' => 'datetime',
        'activated_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function resetLogs(): HasMany
    {
        return $this->hasMany(ResetLog::class);
    }

    public function blockedMachines(): HasMany
    {
        return $this->hasMany(BlockedMachine::class);
    }

    /**
     * Vérifier si la licence est autorisée.
     */
    public function isActive(): bool
    {
        return $this->order?->isPaid() ?? false;
    }

    /**
     * Vérifier si la licence est bloquée.
     */
    public function isBlocked(): bool
    {
        return $this->order?->status === 'blocked';
    }

    /**
     * Vérifier si une station est associée.
     */
    public function hasMachine(): bool
    {
        return filled($this->machine_id);
    }

    /**
     * Vérifier le blocage d'une station.
     */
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

    /**
     * Nombre de réinitialisations restantes.
     */
    public function remainingResets(): int
    {
        return max(
            0,
            $this->max_resets - $this->reset_count
        );
    }

    /**
     * Vérifier si le client peut réinitialiser sa licence.
     */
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