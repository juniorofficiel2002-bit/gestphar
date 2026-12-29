<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApplicationError extends Model
{
    // Origines des erreurs.

    public const SOURCE_CLIENT = 'client';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_DESKTOP = 'desktop';

    public const SOURCE_API = 'api';

    public const SOURCE_SYSTEM = 'system';

    // Niveaux de gravité.

    public const LEVEL_DEBUG = 'debug';

    public const LEVEL_INFO = 'info';

    public const LEVEL_NOTICE = 'notice';

    public const LEVEL_WARNING = 'warning';

    public const LEVEL_ERROR = 'error';

    public const LEVEL_CRITICAL = 'critical';

    public const LEVEL_ALERT = 'alert';

    public const LEVEL_EMERGENCY = 'emergency';

    // États de résolution.

    public const STATUS_OPEN = 'open';

    public const STATUS_INVESTIGATING = 'investigating';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_IGNORED = 'ignored';

    protected $fillable = [
        'reference',
        'fingerprint',
        'source',
        'level',
        'category',
        'error_code',
        'title',
        'message',
        'exception_class',
        'file',
        'line',
        'route',
        'http_method',
        'http_status',
        'environment',
        'application_version',
        'user_id',
        'license_id',
        'installation_reference',
        'metadata',
        'occurrences',
        'first_seen_at',
        'last_seen_at',
        'status',
        'assigned_to',
        'resolved_by',
        'resolved_at',
        'resolution_notes',
    ];

    protected $casts = [
        'metadata' => 'array',
        'line' => 'integer',
        'http_status' => 'integer',
        'occurrences' => 'integer',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ApplicationError $error): void {

            if (blank($error->reference)) {
                $error->reference = (string) Str::uuid();
            }

            $error->first_seen_at ??= now();

            $error->last_seen_at ??= now();

            $error->occurrences ??= 1;

            $error->status ??= self::STATUS_OPEN;

        });
    }

    // ============================================
    // RELATIONS
    // ============================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function assignedAdministrator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_to'
        );
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'resolved_by'
        );
    }

    // ============================================
    // ORIGINES
    // ============================================

    public static function sources(): array
    {
        $fr = app()->getLocale() !== 'en';

        return [
            self::SOURCE_CLIENT =>
                $fr ? 'Site client' : 'Client website',

            self::SOURCE_ADMIN =>
                $fr ? 'Administration' : 'Administration',

            self::SOURCE_DESKTOP =>
                $fr ? 'Logiciel installé' : 'Desktop application',

            self::SOURCE_API => 'API',

            self::SOURCE_SYSTEM =>
                $fr ? 'Système' : 'System',
        ];
    }

    // ============================================
    // NIVEAUX DE GRAVITÉ
    // ============================================

    public static function levels(): array
    {
        $fr = app()->getLocale() !== 'en';

        return [
            self::LEVEL_DEBUG =>
                $fr ? 'Débogage' : 'Debug',

            self::LEVEL_INFO =>
                'Information',

            self::LEVEL_NOTICE =>
                $fr ? 'Observation' : 'Notice',

            self::LEVEL_WARNING =>
                $fr ? 'Avertissement' : 'Warning',

            self::LEVEL_ERROR =>
                $fr ? 'Erreur' : 'Error',

            self::LEVEL_CRITICAL =>
                $fr ? 'Critique' : 'Critical',

            self::LEVEL_ALERT =>
                $fr ? 'Alerte' : 'Alert',

            self::LEVEL_EMERGENCY =>
                $fr ? 'Urgence' : 'Emergency',
        ];
    }

    public static function levelColors(): array
    {
        return [
            self::LEVEL_DEBUG => 'gray',
            self::LEVEL_INFO => 'info',
            self::LEVEL_NOTICE => 'info',
            self::LEVEL_WARNING => 'warning',
            self::LEVEL_ERROR => 'danger',
            self::LEVEL_CRITICAL => 'danger',
            self::LEVEL_ALERT => 'danger',
            self::LEVEL_EMERGENCY => 'danger',
        ];
    }

    // ============================================
    // STATUTS
    // ============================================

    public static function statuses(): array
    {
        $fr = app()->getLocale() !== 'en';

        return [
            self::STATUS_OPEN =>
                $fr ? 'Nouvelle' : 'Open',

            self::STATUS_INVESTIGATING =>
                $fr ? 'En cours de traitement' : 'Investigating',

            self::STATUS_RESOLVED =>
                $fr ? 'Résolue' : 'Resolved',

            self::STATUS_IGNORED =>
                $fr ? 'Ignorée' : 'Ignored',
        ];
    }

    public static function statusColors(): array
    {
        return [
            self::STATUS_OPEN => 'danger',
            self::STATUS_INVESTIGATING => 'warning',
            self::STATUS_RESOLVED => 'success',
            self::STATUS_IGNORED => 'gray',
        ];
    }

    // ============================================
    // FILTRES
    // ============================================

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_OPEN
        );
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_OPEN,
            self::STATUS_INVESTIGATING,
        ]);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_RESOLVED
        );
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->whereIn('level', [
            self::LEVEL_CRITICAL,
            self::LEVEL_ALERT,
            self::LEVEL_EMERGENCY,
        ]);
    }

    public function scopeFromClient(Builder $query): Builder
    {
        return $query->where(
            'source',
            self::SOURCE_CLIENT
        );
    }

    public function scopeFromAdmin(Builder $query): Builder
    {
        return $query->where(
            'source',
            self::SOURCE_ADMIN
        );
    }

    public function scopeFromDesktop(Builder $query): Builder
    {
        return $query->where(
            'source',
            self::SOURCE_DESKTOP
        );
    }

    public function scopeRecent(
        Builder $query,
        int $hours
    ): Builder {

        return $query->where(
            'last_seen_at',
            '>=',
            now()->subHours(max(1, $hours))
        );
    }

    // ============================================
    // VÉRIFICATIONS
    // ============================================

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function isInvestigating(): bool
    {
        return $this->status === self::STATUS_INVESTIGATING;
    }

    public function isIgnored(): bool
    {
        return $this->status === self::STATUS_IGNORED;
    }

    public function isCritical(): bool
    {
        return in_array($this->level, [
            self::LEVEL_CRITICAL,
            self::LEVEL_ALERT,
            self::LEVEL_EMERGENCY,
        ], true);
    }

    // ============================================
    // AFFICHAGE
    // ============================================

    public function sourceLabel(): string
    {
        return self::sources()[$this->source]
            ?? $this->source;
    }

    public function levelLabel(): string
    {
        return self::levels()[$this->level]
            ?? $this->level;
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status]
            ?? $this->status;
    }

    public function levelColor(): string
    {
        return self::levelColors()[$this->level]
            ?? 'gray';
    }

    public function statusColor(): string
    {
        return self::statusColors()[$this->status]
            ?? 'gray';
    }
}