<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentAttempt extends Model
{
    use SoftDeletes;

    // ============================================
    // FOURNISSEURS ET MODES DE PAIEMENT
    // ============================================

    public const PROVIDER_SIMPLYPAYE = 'simplypaye';

    public const METHOD_MOBILE_MONEY = 'mobile_money';

    public const MODE_SANDBOX = 'sandbox';

    public const MODE_PRODUCTION = 'production';

    public const CURRENCY_CDF = 'CDF';

    public const CURRENCY_USD = 'USD';

    // ============================================
    // STATUTS DES TENTATIVES
    // ============================================

    public const STATUS_CREATED = 'created';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_UNKNOWN = 'unknown';

    public const STATUS_REQUIRES_REVIEW = 'requires_review';

    // ============================================
    // PROTECTION CONTRE L'ASSIGNATION DE MASSE
    // ============================================

    protected $guarded = ['*'];

    // ============================================
    // PROTECTION DES DONNEES SENSIBLES
    // ============================================

    protected $hidden = [

        'phone',

        'idempotency_key',

        'provider_order_number',

        'provider_status',

        'failure_reason',

        'failure_code',

        'last_http_status',

        'is_simulation',

    ];

    // ============================================
    // CONVERSION DES TYPES
    // ============================================

    protected function casts(): array
    {
        return [

            'attempt_number' => 'integer',

            'amount' => 'decimal:2',

            'is_simulation' => 'boolean',

            'requires_review' => 'boolean',

            'verification_count' => 'integer',

            'last_http_status' => 'integer',

            'initiated_at' => 'datetime',

            'submitted_at' => 'datetime',

            'confirmed_at' => 'datetime',

            'failed_at' => 'datetime',

            'cancelled_at' => 'datetime',

            'expired_at' => 'datetime',

            'last_checked_at' => 'datetime',

            'next_check_at' => 'datetime',

            'closed_at' => 'datetime',

            'created_at' => 'datetime',

            'updated_at' => 'datetime',

            'deleted_at' => 'datetime',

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
    // DEVISES AUTORISEES
    // ============================================

    public static function supportedCurrencies(): array
    {
        return [

            self::CURRENCY_CDF,

            self::CURRENCY_USD,

        ];
    }

    // ============================================
    // MODES AUTORISES
    // ============================================

    public static function supportedModes(): array
    {
        return [

            self::MODE_SANDBOX,

            self::MODE_PRODUCTION,

        ];
    }

    // ============================================
    // STATUTS DISPONIBLES
    // ============================================

    public static function statuses(): array
    {
        return [

            self::STATUS_CREATED,

            self::STATUS_PROCESSING,

            self::STATUS_SUBMITTED,

            self::STATUS_PENDING,

            self::STATUS_PAID,

            self::STATUS_FAILED,

            self::STATUS_CANCELLED,

            self::STATUS_EXPIRED,

            self::STATUS_UNKNOWN,

            self::STATUS_REQUIRES_REVIEW,

        ];
    }

    // ============================================
    // LIBELLES FRANCAIS
    // ============================================

    public static function statusLabels(): array
    {
        return [

            self::STATUS_CREATED =>
                'Créée',

            self::STATUS_PROCESSING =>
                'En cours de transmission',

            self::STATUS_SUBMITTED =>
                'Transmise à SimplyPaye',

            self::STATUS_PENDING =>
                'En attente de paiement',

            self::STATUS_PAID =>
                'Payée',

            self::STATUS_FAILED =>
                'Échouée',

            self::STATUS_CANCELLED =>
                'Annulée',

            self::STATUS_EXPIRED =>
                'Expirée',

            self::STATUS_UNKNOWN =>
                'Statut inconnu',

            self::STATUS_REQUIRES_REVIEW =>
                'Vérification nécessaire',

        ];
    }

    public function statusLabel(): string
    {
        $label = self::statusLabels()[$this->status]
            ?? 'Statut inconnu';

        return function_exists('tr')
            ? tr($label)
            : $label;
    }

    // ============================================
    // COULEURS DES STATUTS
    // ============================================

    public function statusColor(): string
    {
        return match ($this->status) {

            self::STATUS_PAID =>
                'success',

            self::STATUS_FAILED =>
                'danger',

            self::STATUS_PENDING,
            self::STATUS_UNKNOWN,
            self::STATUS_REQUIRES_REVIEW =>
                'warning',

            self::STATUS_PROCESSING,
            self::STATUS_SUBMITTED =>
                'info',

            default =>
                'gray',

        };
    }

    // ============================================
    // STATUTS ACTIFS
    // ============================================

    public static function activeStatuses(): array
    {
        return [

            self::STATUS_CREATED,

            self::STATUS_PROCESSING,

            self::STATUS_SUBMITTED,

            self::STATUS_PENDING,

            self::STATUS_UNKNOWN,

            self::STATUS_REQUIRES_REVIEW,

        ];
    }

    // ============================================
    // STATUTS TERMINAUX
    // ============================================

    public static function terminalStatuses(): array
    {
        return [

            self::STATUS_PAID,

            self::STATUS_FAILED,

            self::STATUS_CANCELLED,

            self::STATUS_EXPIRED,

        ];
    }

    // ============================================
    // STATUTS POTENTIELLEMENT RELANCABLES
    // ============================================

    public static function retryableStatuses(): array
    {
        return [

            self::STATUS_FAILED,

            self::STATUS_CANCELLED,

            self::STATUS_EXPIRED,

        ];
    }

    // ============================================
    // VERIFICATION DES ETATS
    // ============================================

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function isActive(): bool
    {
        return in_array(

            $this->status,

            self::activeStatuses(),

            true

        );
    }

    public function isTerminal(): bool
    {
        return in_array(

            $this->status,

            self::terminalStatuses(),

            true

        );
    }

    public function isClosed(): bool
    {
        return $this->isTerminal()
            && $this->closed_at !== null;
    }

    // ============================================
    // MODE DE PAIEMENT
    // ============================================

    public function isProduction(): bool
    {
        return $this->mode === self::MODE_PRODUCTION;
    }

    public function isSandbox(): bool
    {
        return $this->mode === self::MODE_SANDBOX;
    }

    public function isSimulated(): bool
    {
        return $this->isSandbox()
            || $this->is_simulation === true;
    }

    // ============================================
    // DEVISE
    // ============================================

    public function hasSupportedCurrency(): bool
    {
        return in_array(

            $this->currency,

            self::supportedCurrencies(),

            true

        );
    }

    // ============================================
    // VERIFICATION DE LA TRANSACTION
    // ============================================

    public function hasProviderOrderNumber(): bool
    {
        return is_string($this->provider_order_number)

            && trim($this->provider_order_number) !== '';
    }

    public function needsReview(): bool
    {
        return $this->requires_review

            || in_array(

                $this->status,

                [
                    self::STATUS_UNKNOWN,
                    self::STATUS_REQUIRES_REVIEW,
                ],

                true

            );
    }

    // ============================================
    // ADMISSIBILITE A UNE VERIFICATION
    // ============================================

    public function canBeChecked(): bool
    {
        return $this->hasProviderOrderNumber();
    }

    // ============================================
    // ADMISSIBILITE PRELIMINAIRE A UNE RELANCE
    // ============================================

    public function isRetryCandidate(): bool
    {
        return !$this->trashed()

            && !$this->isPaid()

            && !$this->needsReview()

            && $this->isClosed()

            && in_array(

                $this->status,

                self::retryableStatuses(),

                true

            );
    }

    // ============================================
    // MASQUAGE DU NUMERO MOBILE MONEY
    // ============================================

    public function maskedPhone(): string
    {
        $phone = (string) $this->phone;

        if ($phone === '') {

            return 'Non renseigné';
        }

        if (strlen($phone) <= 4) {

            return str_repeat('*', strlen($phone));
        }

        return str_repeat(

            '*',

            strlen($phone) - 4

        ) . substr($phone, -4);
    }

    // ============================================
    // FORMATAGE DU MONTANT
    // ============================================

    public function formattedAmount(): string
    {
        return number_format(

            (float) $this->amount,

            2,

            ',',

            ' '

        ) . ' ' . $this->currency;
    }

    // ============================================
    // SCOPES : FOURNISSEUR
    // ============================================

    public function scopeSimplyPaye(
        Builder $query
    ): Builder {

        return $query->where(

            'provider',

            self::PROVIDER_SIMPLYPAYE

        );
    }

    // ============================================
    // SCOPES : STATUTS
    // ============================================

    public function scopePaid(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            self::STATUS_PAID

        );
    }

    public function scopePending(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            self::STATUS_PENDING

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

    public function scopeActive(
        Builder $query
    ): Builder {

        return $query->whereIn(

            'status',

            self::activeStatuses()

        );
    }

    public function scopeTerminal(
        Builder $query
    ): Builder {

        return $query->whereIn(

            'status',

            self::terminalStatuses()

        );
    }

    public function scopeClosed(
        Builder $query
    ): Builder {

        return $query

            ->whereIn(

                'status',

                self::terminalStatuses()

            )

            ->whereNotNull('closed_at');
    }

    // ============================================
    // SCOPES : DEVISES
    // ============================================

    public function scopeCdf(
        Builder $query
    ): Builder {

        return $query->where(

            'currency',

            self::CURRENCY_CDF

        );
    }

    public function scopeUsd(
        Builder $query
    ): Builder {

        return $query->where(

            'currency',

            self::CURRENCY_USD

        );
    }

    // ============================================
    // SCOPES : MODES
    // ============================================

    public function scopeProduction(
        Builder $query
    ): Builder {

        return $query->where(

            'mode',

            self::MODE_PRODUCTION

        );
    }

    public function scopeSandbox(
        Builder $query
    ): Builder {

        return $query->where(

            'mode',

            self::MODE_SANDBOX

        );
    }

    // ============================================
    // SCOPES : TRANSACTIONS SUSPECTES
    // ============================================

    public function scopeRequiresReview(
        Builder $query
    ): Builder {

        return $query->where(

            function (Builder $query): void {

                $query

                    ->where('requires_review', true)

                    ->orWhereIn(

                        'status',

                        [

                            self::STATUS_UNKNOWN,

                            self::STATUS_REQUIRES_REVIEW,

                        ]

                    );

            }

        );
    }

    // ============================================
    // SCOPES : RECONCILIATION
    // ============================================

    public function scopeDueForVerification(
        Builder $query
    ): Builder {

        return $query

            ->whereNotNull('provider_order_number')

            ->where('provider_order_number', '<>', '')

            ->whereIn(

                'status',

                self::activeStatuses()

            )

            ->where(

                function (Builder $query): void {

                    $query

                        ->whereNull('next_check_at')

                        ->orWhere(

                            'next_check_at',

                            '<=',

                            now()

                        );

                }

            );
    }

    // ============================================
    // SCOPES : CANDIDATS A UNE RELANCE
    // ============================================

    public function scopeRetryCandidates(
        Builder $query
    ): Builder {

        return $query

            ->whereIn(

                'status',

                self::retryableStatuses()

            )

            ->where('requires_review', false)

            ->whereNotNull('closed_at');
    }

    // ============================================
    // SCOPES : ANCIENNES TENTATIVES IMPAYEES
    // ============================================

    public function scopeOldUnpaid(
        Builder $query,
        int $days = 7
    ): Builder {

        $days = max(1, $days);

        return $query

            ->whereIn(

                'status',

                self::retryableStatuses()

            )

            ->where('requires_review', false)

            ->whereNotNull('closed_at')

            ->where(

                'closed_at',

                '<=',

                now()->subDays($days)

            );
    }
}