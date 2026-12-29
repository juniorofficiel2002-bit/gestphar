<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommercialDelivery extends Model
{
    // ============================================
    // STATUTS GENERAUX
    // ============================================

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_RETRYING = 'retrying';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REQUIRES_REVIEW = 'requires_review';

    // ============================================
    // STATUTS DES OPERATIONS
    // ============================================

    public const STEP_PENDING = 'pending';

    public const STEP_COMPLETED = 'completed';

    public const STEP_SKIPPED = 'skipped';

    public const STEP_FAILED = 'failed';

    public const STEP_REQUIRES_REVIEW = 'requires_review';

    // ============================================
    // PROTECTION DES ATTRIBUTS
    // ============================================

    protected $guarded = ['*'];

    protected $hidden = [

        'processing_token',

        'last_error_code',

    ];

    protected function casts(): array
    {
        return [

            'attempts' => 'integer',

            'max_attempts' => 'integer',

            'requires_review' => 'boolean',

            'license_completed_at' => 'datetime',

            'loyalty_completed_at' => 'datetime',

            'notification_registered_at' => 'datetime',

            'last_attempt_at' => 'datetime',

            'next_attempt_at' => 'datetime',

            'processing_started_at' => 'datetime',

            'completed_at' => 'datetime',

        ];
    }

    // ============================================
    // RELATIONS
    // ============================================

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // ============================================
    // STATUTS DISPONIBLES
    // ============================================

    public static function statuses(): array
    {
        return [

            self::STATUS_PENDING,

            self::STATUS_PROCESSING,

            self::STATUS_PARTIAL,

            self::STATUS_COMPLETED,

            self::STATUS_RETRYING,

            self::STATUS_FAILED,

            self::STATUS_REQUIRES_REVIEW,

        ];
    }

    public static function stepStatuses(): array
    {
        return [

            self::STEP_PENDING,

            self::STEP_COMPLETED,

            self::STEP_SKIPPED,

            self::STEP_FAILED,

            self::STEP_REQUIRES_REVIEW,

        ];
    }

    // ============================================
    // ETAT DE LA LIVRAISON
    // ============================================

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED

            && $this->completed_at !== null

            && !$this->needsReview()

            && $this->allStepsCompleted();
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function needsReview(): bool
    {
        return $this->requires_review

            || $this->status === self::STATUS_REQUIRES_REVIEW

            || in_array(

                self::STEP_REQUIRES_REVIEW,

                [

                    $this->license_status,

                    $this->loyalty_status,

                    $this->notification_status,

                ],

                true

            );
    }

    // ============================================
    // ETAT DES OPERATIONS COMMERCIALES
    // ============================================

    public function licenseCompleted(): bool
    {
        return $this->license_status
            === self::STEP_COMPLETED;
    }

    public function loyaltyCompleted(): bool
    {
        return in_array(

            $this->loyalty_status,

            [

                self::STEP_COMPLETED,

                self::STEP_SKIPPED,

            ],

            true

        );
    }

    public function notificationCompleted(): bool
    {
        return in_array(

            $this->notification_status,

            [

                self::STEP_COMPLETED,

                self::STEP_SKIPPED,

            ],

            true

        );
    }

    public function allStepsCompleted(): bool
    {
        return $this->licenseCompleted()

            && $this->loyaltyCompleted()

            && $this->notificationCompleted();
    }

    // ============================================
    // TENTATIVES DE RECUPERATION
    // ============================================

    public function attemptsExhausted(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    public function canRetry(): bool
    {
        return !$this->needsReview()

            && !$this->attemptsExhausted()

            && !$this->isCompleted()

            && in_array(

                $this->status,

                [

                    self::STATUS_PENDING,

                    self::STATUS_PARTIAL,

                    self::STATUS_RETRYING,

                ],

                true

            )

            && (

                $this->next_attempt_at === null

                || $this->next_attempt_at->lte(now())

            );
    }

    // ============================================
    // SCOPES ELOQUENT
    // ============================================

    public function scopePending(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            self::STATUS_PENDING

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

    public function scopeCompleted(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            self::STATUS_COMPLETED

        );
    }

    public function scopeAwaitingReview(
        Builder $query
    ): Builder {

        return $query->where(function (
            Builder $builder
        ): void {

            $builder->where(

                'status',

                self::STATUS_REQUIRES_REVIEW

            )->orWhere(

                'requires_review',

                true

            )->orWhere(

                'license_status',

                self::STEP_REQUIRES_REVIEW

            )->orWhere(

                'loyalty_status',

                self::STEP_REQUIRES_REVIEW

            )->orWhere(

                'notification_status',

                self::STEP_REQUIRES_REVIEW

            );

        });
    }

    public function scopeRetryCandidates(
        Builder $query
    ): Builder {

        return $query

            ->whereIn('status', [

                self::STATUS_PENDING,

                self::STATUS_PARTIAL,

                self::STATUS_RETRYING,

            ])

            ->where('requires_review', false)

            ->where(
                'license_status',
                '<>',
                self::STEP_REQUIRES_REVIEW
            )

            ->where(
                'loyalty_status',
                '<>',
                self::STEP_REQUIRES_REVIEW
            )

            ->where(
                'notification_status',
                '<>',
                self::STEP_REQUIRES_REVIEW
            )

            ->whereColumn(

                'attempts',

                '<',

                'max_attempts'

            )

            ->where(function (
                Builder $builder
            ): void {

                $builder

                    ->whereNull('next_attempt_at')

                    ->orWhere(

                        'next_attempt_at',

                        '<=',

                        now()

                    );

            });
    }
}