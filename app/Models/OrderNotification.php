<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class OrderNotification extends Model
{
    use SoftDeletes;

    // ============================================
    // TYPES DE NOTIFICATIONS
    // ============================================

    public const TYPE_ORDER_CONFIRMATION =
        'order_confirmation';

    public const TYPE_LICENSE_DELIVERY =
        'license_delivery';

    public const TYPE_LICENSE_RESET =
        'license_reset';

    public const TYPE_PAYMENT_REMINDER =
        'payment_reminder';

    public const TYPE_CUSTOMER_SUPPORT =
        'customer_support';

    // ============================================
    // CANAUX
    // ============================================

    public const CHANNEL_EMAIL = 'email';

    // ============================================
    // STATUTS
    // ============================================

    public const STATUS_PENDING = 'pending';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SENT = 'sent';

    public const STATUS_RETRYING = 'retrying';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REQUIRES_REVIEW =
        'requires_review';

    // ============================================
    // CONFIGURATION
    // ============================================

    public const DEFAULT_MAX_ATTEMPTS = 5;

    public const MAX_ALLOWED_ATTEMPTS = 10;

    public const SUPPORTED_LOCALES = [
        'fr',
        'en',
    ];

    // ============================================
    // PROTECTION CONTRE L'ASSIGNATION DE MASSE
    // ============================================

    protected $guarded = ['*'];

    // ============================================
    // ATTRIBUTS CONFIDENTIELS
    // ============================================

    protected $hidden = [

        'recipient_hash',

        'idempotency_key',

        'processing_token',

        'last_error_code',

        'requested_by',

        'resend_reason',

    ];

    // ============================================
    // CONVERSION DES TYPES
    // ============================================

    protected $casts = [

        'attempts' => 'integer',

        'max_attempts' => 'integer',

        'is_manual_resend' => 'boolean',

        'next_attempt_at' => 'datetime',

        'last_attempt_at' => 'datetime',

        'processing_started_at' => 'datetime',

        'sent_at' => 'datetime',

        'failed_at' => 'datetime',

        'cancelled_at' => 'datetime',

        'deleted_at' => 'datetime',

    ];

    // ============================================
    // GENERATION AUTOMATIQUE DE LA REFERENCE
    // ============================================

    protected static function booted(): void
    {
        static::creating(function (
            OrderNotification $notification
        ): void {

            if (blank($notification->reference)) {

                $notification->reference =
                    (string) Str::uuid();
            }

        });
    }

    // ============================================
    // RELATION : COMMANDE
    // ============================================

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // ============================================
    // RELATION : ADMINISTRATEUR RESPONSABLE
    // ============================================

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'requested_by'
        );
    }

    // ============================================
    // TYPES DISPONIBLES
    // ============================================

    public static function types(): array
    {
        return [

            self::TYPE_ORDER_CONFIRMATION,

            self::TYPE_LICENSE_DELIVERY,

            self::TYPE_LICENSE_RESET,

            self::TYPE_PAYMENT_REMINDER,

            self::TYPE_CUSTOMER_SUPPORT,

        ];
    }

    // ============================================
    // CANAUX DISPONIBLES
    // ============================================

    public static function channels(): array
    {
        return [

            self::CHANNEL_EMAIL,

        ];
    }

    // ============================================
    // STATUTS DISPONIBLES
    // ============================================

    public static function statuses(): array
    {
        return [

            self::STATUS_PENDING,

            self::STATUS_QUEUED,

            self::STATUS_PROCESSING,

            self::STATUS_SENT,

            self::STATUS_RETRYING,

            self::STATUS_FAILED,

            self::STATUS_CANCELLED,

            self::STATUS_REQUIRES_REVIEW,

        ];
    }

    // ============================================
    // LIBELLES FRANCAIS
    // ============================================

    public static function statusLabels(): array
    {
        return [

            self::STATUS_PENDING =>
                'En attente',

            self::STATUS_QUEUED =>
                'Dans la file d’attente',

            self::STATUS_PROCESSING =>
                'En cours de traitement',

            self::STATUS_SENT =>
                'Envoyée',

            self::STATUS_RETRYING =>
                'Nouvelle tentative',

            self::STATUS_FAILED =>
                'Échec définitif',

            self::STATUS_CANCELLED =>
                'Annulée',

            self::STATUS_REQUIRES_REVIEW =>
                'Vérification nécessaire',

        ];
    }

    public function statusLabel(): string
    {
        $label = self::statusLabels()[
            $this->status
        ] ?? 'Statut inconnu';

        return function_exists('tr')
            ? tr($label)
            : $label;
    }

    // ============================================
    // COULEURS FILAMENT
    // ============================================

    public function statusColor(): string
    {
        return match ($this->status) {

            self::STATUS_SENT =>
                'success',

            self::STATUS_PENDING,
            self::STATUS_QUEUED,
            self::STATUS_RETRYING =>
                'warning',

            self::STATUS_PROCESSING =>
                'info',

            self::STATUS_FAILED,
            self::STATUS_REQUIRES_REVIEW =>
                'danger',

            default =>
                'gray',

        };
    }

    // ============================================
    // VERIFICATION DU STATUT
    // ============================================

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isQueued(): bool
    {
        return $this->status === self::STATUS_QUEUED;
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    public function isRetrying(): bool
    {
        return $this->status === self::STATUS_RETRYING;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function requiresReview(): bool
    {
        return $this->status ===
            self::STATUS_REQUIRES_REVIEW;
    }

    // ============================================
    // VALIDATION DU TYPE
    // ============================================

    public function hasValidType(): bool
    {
        return in_array(
            $this->type,
            self::types(),
            true
        );
    }

    // ============================================
    // VALIDATION DU CANAL
    // ============================================

    public function hasValidChannel(): bool
    {
        return in_array(
            $this->channel,
            self::channels(),
            true
        );
    }

    // ============================================
    // VALIDATION DE LA LANGUE
    // ============================================

    public function hasValidLocale(): bool
    {
        return in_array(
            $this->locale,
            self::SUPPORTED_LOCALES,
            true
        );
    }

    // ============================================
    // VALIDATION DU NOMBRE DE TENTATIVES
    // ============================================

    public function hasValidAttemptLimits(): bool
    {
        return $this->attempts >= 0

            && $this->max_attempts >= 1

            && $this->max_attempts <=
                self::MAX_ALLOWED_ATTEMPTS

            && $this->attempts <=
                $this->max_attempts;
    }

    // ============================================
    // POSSIBILITE DE NOUVELLE TENTATIVE
    // ============================================

    public function canRetry(): bool
    {
        if (!$this->exists || $this->trashed()) {

            return false;
        }

        if (

            $this->isSent()

            || $this->isCancelled()

            || $this->requiresReview()

        ) {

            return false;
        }

        if ($this->isProcessing()) {

            return false;
        }

        if (
            $this->attempts >= $this->max_attempts
        ) {

            return false;
        }

        if (
            $this->next_attempt_at !== null

            && $this->next_attempt_at->isFuture()
        ) {

            return false;
        }

        return in_array(

            $this->status,

            [

                self::STATUS_PENDING,

                self::STATUS_QUEUED,

                self::STATUS_RETRYING,

                self::STATUS_FAILED,

            ],

            true

        );
    }

    // ============================================
    // VERIFICATION DU RENVOI ADMINISTRATIF
    // ============================================

    public function isManualResend(): bool
    {
        return $this->is_manual_resend === true;
    }

    public function hasManualResendReason(): bool
    {
        return $this->isManualResend()

            && filled($this->resend_reason)

            && $this->requested_by !== null;
    }

    // ============================================
    // VERIFICATION DU TRAITEMENT ACTIF
    // ============================================

    public function hasActiveProcessingLock(): bool
    {
        return $this->isProcessing()

            && $this->processing_token !== null

            && $this->processing_started_at !== null;
    }

    // ============================================
    // VERIFICATION DE L'ENVOI
    // ============================================

    public function hasBeenSent(): bool
    {
        return $this->isSent()

            && $this->sent_at !== null;
    }

    // ============================================
    // VERIFICATION DE L'ECHEC
    // ============================================

    public function hasFailedPermanently(): bool
    {
        return $this->isFailed()

            && $this->failed_at !== null;
    }

    // ============================================
    // VERIFICATION DE L'EXPIRATION
    // ============================================

    public function isDue(): bool
    {
        return $this->next_attempt_at === null

            || $this->next_attempt_at
                ->lessThanOrEqualTo(now());
    }

    // ============================================
    // MASQUAGE DE LA REFERENCE
    // ============================================

    public function maskedReference(): string
    {
        if (!is_string($this->reference)) {

            return 'NOTIF-********';
        }

        return 'NOTIF-'
            . substr(
                hash('sha256', $this->reference),
                0,
                8
            );
    }

    // ============================================
    // SCOPES : STATUTS
    // ============================================

    public function scopePending(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_PENDING
        );
    }

    public function scopeQueued(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_QUEUED
        );
    }

    public function scopeProcessing(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_PROCESSING
        );
    }

    public function scopeSent(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_SENT
        );
    }

    public function scopeFailed(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_FAILED
        );
    }

    public function scopeRetrying(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_RETRYING
        );
    }

    public function scopeCancelled(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_CANCELLED
        );
    }

    public function scopeRequiresReview(
        Builder $query
    ): Builder {

        return $query->where(
            'status',
            self::STATUS_REQUIRES_REVIEW
        );
    }

    // ============================================
    // SCOPES : TRAITEMENTS A EFFECTUER
    // ============================================

    public function scopeDue(
        Builder $query
    ): Builder {

        return $query

            ->whereIn(

                'status',

                [

                    self::STATUS_PENDING,

                    self::STATUS_QUEUED,

                    self::STATUS_RETRYING,

                ]

            )

            ->where(function (Builder $query) {

                $query

                    ->whereNull('next_attempt_at')

                    ->orWhere(
                        'next_attempt_at',
                        '<=',
                        now()
                    );

            })

            ->whereColumn(
                'attempts',
                '<',
                'max_attempts'
            );
    }

    // ============================================
    // SCOPES : RENVOIS MANUELS
    // ============================================

    public function scopeManualResends(
        Builder $query
    ): Builder {

        return $query->where(
            'is_manual_resend',
            true
        );
    }

    // ============================================
    // SCOPES : HISTORIQUE DES COMMANDES
    // ============================================

    public function scopeForOrder(
        Builder $query,
        int $orderId
    ): Builder {

        return $query->where(
            'order_id',
            $orderId
        );
    }

    // ============================================
    // SCOPES : NOTIFICATIONS ANCIENNES
    // ============================================

    public function scopeStaleProcessing(
        Builder $query,
        int $minutes = 10
    ): Builder {

        $minutes = max(1, min(1440, $minutes));

        return $query

            ->processing()

            ->where(
                'processing_started_at',
                '<=',
                now()->subMinutes($minutes)
            );
    }
}