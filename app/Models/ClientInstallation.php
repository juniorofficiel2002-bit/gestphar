<?php

namespace App\Models;

use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClientInstallation extends Model
{
    // ============================================
    // ETATS DE FONCTIONNEMENT
    // ============================================

    public const STATUS_UNKNOWN = 'unknown';

    public const STATUS_HEALTHY = 'healthy';

    public const STATUS_DEGRADED = 'degraded';

    public const STATUS_CRITICAL = 'critical';

    public const STATUS_OFFLINE = 'offline';

    public const STATUS_DISABLED = 'disabled';

    // ============================================
    // PROTECTION DES DONNEES
    // ============================================

    protected $guarded = ['*'];

    protected $hidden = [
        'token_hash',
        'machine_hash',
    ];

    protected $casts = [

        'token_issued_at' => 'datetime',

        'token_expires_at' => 'datetime',

        'token_revoked_at' => 'datetime',

        'database_available' => 'boolean',

        'storage_available' => 'boolean',

        'network_available' => 'boolean',

        'backup_success' => 'boolean',

        'sync_success' => 'boolean',

        'registered_at' => 'datetime',

        'last_seen_at' => 'datetime',

        'last_health_report_at' => 'datetime',

        'last_error_at' => 'datetime',

        'last_backup_at' => 'datetime',

        'last_sync_at' => 'datetime',

        'is_enabled' => 'boolean',

        'monitoring_consent_at' => 'datetime',

        'monitoring_consent_revoked_at' => 'datetime',

        'disabled_at' => 'datetime',

        'metadata' => 'array',

    ];

    // ============================================
    // INITIALISATION
    // ============================================

    protected static function booted(): void
    {
        static::creating(function (
            ClientInstallation $installation
        ): void {

            if (blank($installation->reference)) {

                $installation->reference =
                    (string) Str::uuid();

            }

            $installation->registered_at ??= now();

            $installation->health_status ??=
                self::STATUS_UNKNOWN;

            $installation->is_enabled ??= true;

        });
    }

    // ============================================
    // CONFIGURATION CENTRALISEE
    // ============================================

    protected function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    // ============================================
    // RELATIONS
    // ============================================

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function disabledBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'disabled_by'
        );
    }

    public function errors(): HasMany
    {
        return $this->hasMany(
            ApplicationError::class,
            'installation_reference',
            'reference'
        );
    }

    // ============================================
    // AUTORISATIONS DE SUPERVISION
    // ============================================

    public function hasMonitoringConsent(): bool
    {
        return $this->monitoring_consent_at !== null
            && $this->monitoring_consent_revoked_at === null;
    }

    public function isMonitoringEnabled(): bool
    {
        return $this->settings()->boolean(
            'desktop_monitoring_enabled',
            false
        );
    }

    public function isEnabled(): bool
    {
        return (bool) $this->is_enabled;
    }

    public function isDisabled(): bool
    {
        return !$this->isEnabled();
    }

    // ============================================
    // VERIFICATION DE LA LICENCE
    // ============================================

    public function hasValidLicense(): bool
    {
        $license = $this->license;

        if (!$license) {
            return false;
        }

        if (
            !$license->isActive()
            || $license->isBlocked()
            || !$license->hasMachine()
            || $license->isMachineBlocked()
        ) {
            return false;
        }

        return hash_equals(
            (string) $this->machine_hash,
            hash(
                'sha256',
                (string) $license->machine_id
            )
        );
    }

    // ============================================
    // AUTHENTIFICATION
    // ============================================

    public function hasValidToken(): bool
    {
        if (
            blank($this->token_hash)
            || $this->token_issued_at === null
            || $this->token_revoked_at !== null
            || $this->token_expires_at === null
        ) {
            return false;
        }

        return $this->token_expires_at->isFuture();
    }

    public function matchesToken(
        string $token
    ): bool {

        if (
            blank($token)
            || !$this->hasValidToken()
        ) {
            return false;
        }

        return hash_equals(
            (string) $this->token_hash,
            hash('sha256', $token)
        );
    }

    public function canAuthenticate(): bool
    {
        return $this->isEnabled()
            && $this->isMonitoringEnabled()
            && $this->hasMonitoringConsent()
            && $this->hasValidToken()
            && $this->hasValidLicense();
    }

    public function canReportErrors(): bool
    {
        return $this->canAuthenticate()

            && $this->settings()->boolean(
                'error_logging_enabled',
                true
            )

            && $this->settings()->boolean(
                'error_logging_desktop_enabled',
                false
            );
    }

    public function canReportHealth(): bool
    {
        return $this->canAuthenticate()

            && $this->settings()->boolean(
                'desktop_health_reporting_enabled',
                false
            );
    }

    public function canReportDiagnostics(): bool
    {
        return $this->canAuthenticate()

            && $this->settings()->boolean(
                'desktop_diagnostics_enabled',
                false
            );
    }

    // ============================================
    // DISPONIBILITE DE L'INSTALLATION
    // ============================================

    public function isOnline(): bool
    {
        if (
            !$this->isEnabled()
            || $this->last_seen_at === null
        ) {
            return false;
        }

        $minutes = $this->settings()->integer(
            'desktop_offline_threshold_minutes',
            15
        );

        return $this->last_seen_at->greaterThanOrEqualTo(
            now()->subMinutes(
                max(1, $minutes)
            )
        );
    }

    public function isOffline(): bool
    {
        return !$this->isOnline();
    }

    public function effectiveHealthStatus(): string
    {
        if ($this->isDisabled()) {
            return self::STATUS_DISABLED;
        }

        if ($this->last_seen_at === null) {
            return self::STATUS_UNKNOWN;
        }

        if ($this->isOffline()) {
            return self::STATUS_OFFLINE;
        }

        return $this->health_status
            ?? self::STATUS_UNKNOWN;
    }

    // ============================================
    // FILTRES
    // ============================================

    public function scopeEnabled(
        Builder $query
    ): Builder {

        return $query->where(
            'is_enabled',
            true
        );
    }

    public function scopeDisabled(
        Builder $query
    ): Builder {

        return $query->where(
            'is_enabled',
            false
        );
    }

    public function scopeOnline(
        Builder $query
    ): Builder {

        $minutes = app(SettingsService::class)
            ->integer(
                'desktop_offline_threshold_minutes',
                15
            );

        return $query
            ->where('is_enabled', true)
            ->whereNotNull('last_seen_at')
            ->where(
                'last_seen_at',
                '>=',
                now()->subMinutes(
                    max(1, $minutes)
                )
            );
    }

    public function scopeOffline(
        Builder $query
    ): Builder {

        $minutes = app(SettingsService::class)
            ->integer(
                'desktop_offline_threshold_minutes',
                15
            );

        return $query

            ->where('is_enabled', true)

            ->where(function (Builder $query): void {

                $query
                    ->whereNotNull('last_seen_at')
                    ->where(
                        'last_seen_at',
                        '<',
                        now()->subMinutes(
                            max(
                                1,
                                app(SettingsService::class)
                                    ->integer(
                                        'desktop_offline_threshold_minutes',
                                        15
                                    )
                            )
                        )
                    );

            });
    }

    public function scopeHealthy(
        Builder $query
    ): Builder {

        return $query
            ->online()
            ->where(
                'health_status',
                self::STATUS_HEALTHY
            );
    }

    public function scopeDegraded(
        Builder $query
    ): Builder {

        return $query
            ->online()
            ->where(
                'health_status',
                self::STATUS_DEGRADED
            );
    }

    public function scopeCritical(
        Builder $query
    ): Builder {

        return $query
            ->online()
            ->where(
                'health_status',
                self::STATUS_CRITICAL
            );
    }

    // ============================================
    // AFFICHAGE BILINGUE
    // ============================================

    public static function statuses(): array
    {
        $fr = app()->getLocale() !== 'en';

        return [

            self::STATUS_UNKNOWN =>
                $fr ? 'Inconnu' : 'Unknown',

            self::STATUS_HEALTHY =>
                $fr ? 'Opérationnel' : 'Healthy',

            self::STATUS_DEGRADED =>
                $fr ? 'Dégradé' : 'Degraded',

            self::STATUS_CRITICAL =>
                $fr ? 'Critique' : 'Critical',

            self::STATUS_OFFLINE =>
                $fr ? 'Hors ligne' : 'Offline',

            self::STATUS_DISABLED =>
                $fr ? 'Désactivé' : 'Disabled',

        ];
    }

    public static function statusColors(): array
    {
        return [

            self::STATUS_UNKNOWN => 'gray',

            self::STATUS_HEALTHY => 'success',

            self::STATUS_DEGRADED => 'warning',

            self::STATUS_CRITICAL => 'danger',

            self::STATUS_OFFLINE => 'gray',

            self::STATUS_DISABLED => 'danger',

        ];
    }

    public function statusLabel(): string
    {
        $status = $this->effectiveHealthStatus();

        return self::statuses()[$status]
            ?? $status;
    }

    public function statusColor(): string
    {
        $status = $this->effectiveHealthStatus();

        return self::statusColors()[$status]
            ?? 'gray';
    }

    // ============================================
    // STATISTIQUES DES INCIDENTS
    // ============================================

    public function unresolvedErrorsCount(): int
    {
        return $this->errors()
            ->unresolved()
            ->count();
    }

    public function criticalErrorsCount(): int
    {
        return $this->errors()
            ->critical()
            ->unresolved()
            ->count();
    }

    public function totalErrorOccurrences(): int
    {
        return (int) $this->errors()
            ->sum('occurrences');
    }
}