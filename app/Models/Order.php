<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    // ============================================
    // STATUTS DES COMMANDES
    // ============================================

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_BLOCKED = 'blocked';

    public const STATUS_REQUIRES_REVIEW = 'requires_review';

    // ============================================
    // DEVISES AUTORISEES
    // ============================================

    public const CURRENCY_CDF = 'CDF';

    public const CURRENCY_USD = 'USD';

    // ============================================
    // SOURCES DE CONFIRMATION
    // ============================================

    public const CONFIRMATION_SIMPLYPAYE = 'simplypaye';

    public const CONFIRMATION_MANUAL = 'manual';

    // ============================================
    // ATTRIBUTS AUTORISES
    // ============================================

    protected $fillable = [

        'reference',

        'user_id',

        'email',

        'phone',

        'amount',
        'license_plan',
        'license_days',

        'currency',

        'status',

        'simplypaye_order_number',

        'updates_expires_at',

        // Promotions.

        'promotion_code_id',

        'promotion_code',

        'original_amount',

        'discount_amount',

    ];

    // Les informations de confirmation financiere
    // sont volontairement exclues de $fillable.

    // ============================================
    // ATTRIBUTS CONFIDENTIELS
    // ============================================

    protected $hidden = [

        'simplypaye_order_number',

        'confirmed_by',

        'confirmation_reason',

    ];

    // ============================================
    // CONVERSION DES TYPES
    // ============================================

    protected $casts = [

        'updates_expires_at' => 'datetime',

        'amount' => 'decimal:2',

        'original_amount' => 'decimal:2',

        'discount_amount' => 'decimal:2',

        'confirmed_by' => 'integer',

        'confirmed_at' => 'datetime',

        'provider_verified' => 'boolean',

        'provider_verified_at' => 'datetime',

        'loyalty_rewarded_at' => 'datetime',

        'confirmation_email_sent_at' => 'datetime',

    ];

    // ============================================
    // RELATION : UTILISATEUR
    // ============================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class
        );
    }

    // ============================================
    // RELATION : ADMINISTRATEUR RESPONSABLE
    // ============================================

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(

            User::class,

            'confirmed_by'

        );
    }

    // ============================================
    // RELATION : LICENCE
    // ============================================

    public function license(): HasOne
    {
        return $this->hasOne(
            License::class
        );
    }

    // ============================================
    // RELATIONS : PROMOTIONS
    // ============================================

    public function promotionCode(): BelongsTo
    {
        return $this->belongsTo(

            PromotionCode::class,

            'promotion_code_id'

        );
    }

    public function promotionRedemption(): HasOne
    {
        return $this->hasOne(
            PromotionRedemption::class
        );
    }

    // ============================================
    // RELATIONS : FIDELISATION
    // ============================================

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(
            LoyaltyTransaction::class
        );
    }

    public function purchaseLoyaltyTransaction(): HasOne
    {
        return $this->hasOne(
            LoyaltyTransaction::class
        )->where(
            'type',
            'purchase'
        );
    }

    // ============================================
    // RELATIONS : NOTIFICATIONS COMMERCIALES
    // ============================================

    public function notifications(): HasMany
    {
        return $this->hasMany(
            OrderNotification::class
        );
    }

    /**
     * Historique interne des notifications,
     * y compris celles placees dans la corbeille.
     */
    public function allNotifications(): HasMany
    {
        return $this->hasMany(
            OrderNotification::class
        )->withTrashed();
    }

    public function latestNotification(): HasOne
    {
        return $this->hasOne(
            OrderNotification::class
        )->latestOfMany();
    }

    public function confirmationNotifications(): HasMany
    {
        return $this->notifications()

            ->where(

                'type',

                OrderNotification::TYPE_ORDER_CONFIRMATION

            );
    }

    public function sentNotifications(): HasMany
    {
        return $this->notifications()

            ->where(

                'status',

                OrderNotification::STATUS_SENT

            );
    }

    public function failedNotifications(): HasMany
    {
        return $this->notifications()

            ->where(

                'status',

                OrderNotification::STATUS_FAILED

            );
    }

    public function pendingNotifications(): HasMany
    {
        return $this->notifications()

            ->whereIn(

                'status',

                [

                    OrderNotification::STATUS_PENDING,

                    OrderNotification::STATUS_QUEUED,

                    OrderNotification::STATUS_RETRYING,

                ]

            );
    }

    // ============================================
    // RELATIONS : TENTATIVES DE PAIEMENT
    // ============================================

    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(
            PaymentAttempt::class
        );
    }

    /**
     * Historique interne complet des tentatives.
     */
    public function allPaymentAttempts(): HasMany
    {
        return $this->hasMany(
            PaymentAttempt::class
        )->withTrashed();
    }

    public function latestPaymentAttempt(): HasOne
    {
        return $this->hasOne(
            PaymentAttempt::class
        )->ofMany(
            'attempt_number',
            'max'
        );
    }

    public function activePaymentAttempts(): HasMany
    {
        return $this->allPaymentAttempts()

            ->whereIn(

                'status',

                PaymentAttempt::activeStatuses()

            );
    }

    public function paidPaymentAttempts(): HasMany
    {
        return $this->allPaymentAttempts()

            ->where(

                'status',

                PaymentAttempt::STATUS_PAID

            );
    }

    public function failedPaymentAttempts(): HasMany
    {
        return $this->allPaymentAttempts()

            ->where(

                'status',

                PaymentAttempt::STATUS_FAILED

            );
    }

    // ============================================
    // DEVISES DISPONIBLES
    // ============================================

    public static function supportedCurrencies(): array
    {
        return [

            self::CURRENCY_CDF,

            self::CURRENCY_USD,

        ];
    }

    public function hasSupportedCurrency(): bool
    {
        return in_array(

            $this->currency,

            self::supportedCurrencies(),

            true

        );
    }

    // ============================================
    // STATUTS DISPONIBLES
    // ============================================

    public static function statuses(): array
    {
        return [

            self::STATUS_PENDING,

            self::STATUS_PAID,

            self::STATUS_FAILED,

            self::STATUS_CANCELLED,

            self::STATUS_EXPIRED,

            self::STATUS_BLOCKED,

            self::STATUS_REQUIRES_REVIEW,

        ];
    }

    // ============================================
    // LIBELLES DES STATUTS
    // ============================================

    public static function statusLabels(): array
    {
        return [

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

            self::STATUS_BLOCKED =>
                'Bloquée',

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
    // COULEURS DES STATUTS
    // ============================================

    public function statusColor(): string
    {
        return match ($this->status) {

            self::STATUS_PAID =>
                'success',

            self::STATUS_PENDING,
            self::STATUS_REQUIRES_REVIEW =>
                'warning',

            self::STATUS_FAILED,
            self::STATUS_BLOCKED =>
                'danger',

            default =>
                'gray',

        };
    }

    // ============================================
    // VERIFICATION DES STATUTS
    // ============================================

    public function isPaid(): bool
    {
        return $this->status ===
            self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return $this->status ===
            self::STATUS_PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status ===
            self::STATUS_FAILED;
    }

    public function isCancelled(): bool
    {
        return $this->status ===
            self::STATUS_CANCELLED;
    }

    public function isExpired(): bool
    {
        return $this->status ===
            self::STATUS_EXPIRED;
    }

    public function isBlocked(): bool
    {
        return $this->status ===
            self::STATUS_BLOCKED;
    }

    public function requiresReview(): bool
    {
        return $this->status ===
            self::STATUS_REQUIRES_REVIEW;
    }

    // ============================================
    // SOURCES DE CONFIRMATION
    // ============================================

    public static function confirmationSources(): array
    {
        return [

            self::CONFIRMATION_SIMPLYPAYE,

            self::CONFIRMATION_MANUAL,

        ];
    }

    public static function confirmationSourceLabels(): array
    {
        return [

            self::CONFIRMATION_SIMPLYPAYE =>
                'Confirmation automatique SimplyPaye',

            self::CONFIRMATION_MANUAL =>
                'Confirmation manuelle administrative',

        ];
    }

    public function confirmationSourceLabel(): string
    {
        $label = self::confirmationSourceLabels()[
            $this->confirmation_source
        ] ?? 'Non renseignée';

        return function_exists('tr')

            ? tr($label)

            : $label;
    }

    // ============================================
    // CONFIRMATION MANUELLE
    // ============================================

    public function isManuallyConfirmed(): bool
    {
        return $this->isPaid()

            && $this->confirmation_source ===
                self::CONFIRMATION_MANUAL

            && $this->confirmed_at !== null;
    }

    // ============================================
    // CONFIRMATION AUTOMATIQUE SIMPLYPAYE
    // ============================================

    public function isAutomaticallyConfirmed(): bool
    {
        return $this->isPaid()

            && $this->confirmation_source ===
                self::CONFIRMATION_SIMPLYPAYE

            && $this->confirmed_at !== null;
    }

    // ============================================
    // VERIFICATION FINANCIERE SIMPLYPAYE
    // ============================================

    public function isProviderVerified(): bool
    {
        return $this->provider_verified === true

            && $this->provider_verified_at !== null;
    }

    public function hasVerifiedProviderPayment(): bool
    {
        return $this->isPaid()

            && $this->isProviderVerified();
    }

    // ============================================
    // CONFIRMATION ENREGISTREE
    // ============================================

    public function hasRecordedConfirmation(): bool
    {
        return $this->isManuallyConfirmed()

            || (

                $this->isAutomaticallyConfirmed()

                && $this->isProviderVerified()

            );
    }

    // ============================================
    // ANCIENNES COMMANDES PAYEES
    // ============================================

    public function isLegacyPaidOrder(): bool
    {
        return $this->isPaid()

            && blank(
                $this->confirmation_source
            )

            && $this->confirmed_at === null

            && !$this->isProviderVerified();
    }

    // ============================================
    // FIDELISATION
    // ============================================

    public function hasRecordedLoyaltyReward(): bool
    {
        return $this->loyalty_rewarded_at !== null;
    }

    public function hasLoyaltyReward(): bool
    {
        return $this->exists

            && $this->purchaseLoyaltyTransaction()

                ->exists();
    }

    public function isLoyaltyRewardCandidate(): bool
    {
        return $this->exists

            && $this->hasRecordedConfirmation()

            && $this->user_id !== null

            && $this->hasLicense()

            && !$this->hasLoyaltyReward();
    }

    // ============================================
    // NOTIFICATIONS : VERIFICATION DE L'ENVOI
    // ============================================

    public function hasConfirmationEmailBeenSent(): bool
    {
        return $this->confirmation_email_sent_at
            !== null;
    }

    /**
     * Verifier si la commande peut recevoir
     * son e-mail de confirmation initial.
     */
    public function isConfirmationEmailCandidate(): bool
    {
        return $this->exists

            && $this->hasRecordedConfirmation()

            && $this->hasLicense()

            && !$this->hasConfirmationEmailBeenSent()

            && filter_var(

                $this->email,

                FILTER_VALIDATE_EMAIL

            ) !== false;
    }

    // ============================================
    // NOTIFICATIONS : ENVOIS ACTIFS
    // ============================================

    public function hasPendingConfirmationNotification(): bool
    {
        if (!$this->exists) {

            return false;
        }

        return $this->allNotifications()

            ->where(

                'type',

                OrderNotification::TYPE_ORDER_CONFIRMATION

            )

            ->whereIn(

                'status',

                [

                    OrderNotification::STATUS_PENDING,

                    OrderNotification::STATUS_QUEUED,

                    OrderNotification::STATUS_PROCESSING,

                    OrderNotification::STATUS_RETRYING,

                ]

            )

            ->exists();
    }

    // ============================================
    // NOTIFICATIONS : ENVOIS CONFIRMES
    // ============================================

    public function hasSentConfirmationNotification(): bool
    {
        if (!$this->exists) {

            return false;
        }

        return $this->allNotifications()

            ->where(

                'type',

                OrderNotification::TYPE_ORDER_CONFIRMATION

            )

            ->where(

                'status',

                OrderNotification::STATUS_SENT

            )

            ->whereNotNull('sent_at')

            ->exists();
    }

    // ============================================
    // NOTIFICATIONS : ECHECS
    // ============================================

    public function hasFailedConfirmationNotification(): bool
    {
        if (!$this->exists) {

            return false;
        }

        return $this->allNotifications()

            ->where(

                'type',

                OrderNotification::TYPE_ORDER_CONFIRMATION

            )

            ->where(

                'status',

                OrderNotification::STATUS_FAILED

            )

            ->exists();
    }

    // ============================================
    // NOTIFICATIONS : ENVOIS INCERTAINS
    // ============================================

    public function hasConfirmationNotificationRequiringReview(): bool
    {
        if (!$this->exists) {

            return false;
        }

        return $this->allNotifications()

            ->where(

                'type',

                OrderNotification::TYPE_ORDER_CONFIRMATION

            )

            ->where(

                'status',

                OrderNotification::STATUS_REQUIRES_REVIEW

            )

            ->exists();
    }

    // ============================================
    // NOTIFICATIONS : ADMISSIBILITE A UN RENVOI
    // ============================================

    /**
     * Verification preliminaire uniquement.
     *
     * Le service de notification devra verifier
     * les permissions et les limites de renvoi.
     */
    public function isConfirmationResendCandidate(): bool
    {
        if (

            !$this->exists

            || !$this->hasRecordedConfirmation()

            || !$this->hasLicense()

            || filter_var(

                $this->email,

                FILTER_VALIDATE_EMAIL

            ) === false

        ) {

            return false;
        }

        if (

            $this->hasPendingConfirmationNotification()

            || $this->hasConfirmationNotificationRequiringReview()

        ) {

            return false;
        }

        return true;
    }

    // ============================================
    // NOTIFICATIONS : LANGUE DU CLIENT
    // ============================================

    public function notificationLocale(): string
    {
        $locale = $this->user?->locale ?? 'fr';

        return in_array(

            $locale,

            OrderNotification::SUPPORTED_LOCALES,

            true

        ) ? $locale : 'fr';
    }

    // ============================================
    // VERIFICATION DES TENTATIVES DE PAIEMENT
    // ============================================

    public function hasActivePaymentAttempt(): bool
    {
        return $this->activePaymentAttempts()

            ->exists();
    }

    /**
     * Detecte une tentative enregistree comme payee.
     * Ne remplace pas la verification SimplyPaye.
     */
    public function hasConfirmedPayment(): bool
    {
        return $this->paidPaymentAttempts()

            ->exists();
    }

    public function hasPaymentAttemptRequiringReview(): bool
    {
        return $this->allPaymentAttempts()

            ->requiresReview()

            ->exists();
    }

    // ============================================
    // VERIFICATION DE LA LICENCE
    // ============================================

    public function hasLicense(): bool
    {
        return $this->license()

            ->exists();
    }

    // ============================================
    // ANCIENNES REFERENCES SIMPLYPAYE
    // ============================================

    public function hasLegacyPaymentReference(): bool
    {
        return is_string(
            $this->simplypaye_order_number
        )

            && trim(
                $this->simplypaye_order_number
            ) !== '';
    }

    // ============================================
    // ADMISSIBILITE PRELIMINAIRE A UNE RELANCE
    // ============================================

    public function isRetryCandidate(): bool
    {
        if (

            !$this->exists

            || $this->isPaid()

            || $this->isBlocked()

            || $this->requiresReview()

            || $this->isProviderVerified()

            || !$this->hasSupportedCurrency()

        ) {

            return false;
        }

        if (!in_array(

            $this->status,

            [

                self::STATUS_PENDING,

                self::STATUS_FAILED,

                self::STATUS_CANCELLED,

                self::STATUS_EXPIRED,

            ],

            true

        )) {

            return false;
        }

        if (

            $this->hasLicense()

            || $this->hasConfirmedPayment()

            || $this->hasActivePaymentAttempt()

            || $this->hasPaymentAttemptRequiringReview()

        ) {

            return false;
        }

        $latestAttempt = $this->allPaymentAttempts()

            ->orderByDesc('attempt_number')

            ->first();

        if ($latestAttempt === null) {

            return false;
        }

        return $latestAttempt->isRetryCandidate();
    }

    // ============================================
    // DERNIERE ACTIVITE DE PAIEMENT
    // ============================================

    public function lastPaymentActivityAt(): ?CarbonInterface
    {
        if (!$this->exists) {

            return $this->created_at;
        }

        $latestAttempt = $this->allPaymentAttempts()

            ->orderByDesc('attempt_number')

            ->first();

        if ($latestAttempt === null) {

            return $this->created_at;
        }

        $dates = array_filter([

            $this->created_at,

            $latestAttempt->created_at,

            $latestAttempt->initiated_at,

            $latestAttempt->submitted_at,

        ]);

        if (empty($dates)) {

            return null;
        }

        usort(

            $dates,

            fn ($first, $second) =>

                $second->getTimestamp()

                    <=> $first->getTimestamp()

        );

        return $dates[0];
    }

    // ============================================
    // DELAI DE CONSERVATION DES COMMANDES
    // ============================================

    public function retentionExpiresAt(
        int $days = 7
    ): ?CarbonInterface {

        $days = max(1, $days);

        $activity = $this->lastPaymentActivityAt();

        if ($activity === null) {

            return null;
        }

        return $activity

            ->copy()

            ->addDays($days);
    }

    // ============================================
    // ADMISSIBILITE A LA CORBEILLE AUTOMATIQUE
    // ============================================

    /**
     * Prepare uniquement le transfert logique.
     * Ne doit jamais servir a supprimer
     * physiquement une commande financiere.
     */
    public function isEligibleForAutomaticTrash(
        int $days = 7
    ): bool {

        if (

            !$this->exists

            || $this->isPaid()

            || $this->isProviderVerified()

            || $this->hasLicense()

            || $this->hasConfirmedPayment()

        ) {

            return false;
        }

        $expiration = $this->retentionExpiresAt(
            $days
        );

        return $expiration !== null

            && $expiration->lessThanOrEqualTo(
                now()
            );
    }

    // ============================================
    // PROMOTIONS
    // ============================================

    public function hasPromotion(): bool
    {
        return filled(
            $this->promotion_code
        )

            && (float) $this->discount_amount > 0;
    }

    public function getOriginalPrice(): string
    {
        return (string) (

            $this->original_amount

            ?? $this->amount

        );
    }

    public function getDiscountPercentage(): float
    {
        $original = (float) $this->getOriginalPrice();

        if ($original <= 0) {

            return 0;
        }

        return round(

            (

                (float) $this->discount_amount

                / $original

            ) * 100,

            2

        );
    }

    // ============================================
    // CONFIDENTIALITE DU TELEPHONE
    // ============================================

    public function maskedPhone(): string
    {
        $phone = (string) $this->phone;

        if ($phone === '') {

            return 'Non renseigné';
        }

        if (strlen($phone) <= 4) {

            return str_repeat(

                '*',

                strlen($phone)

            );
        }

        return str_repeat(

            '*',

            strlen($phone) - 4

        ) . substr($phone, -4);
    }

    // ============================================
    // FORMATAGE DES MONTANTS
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

    public function scopeCancelled(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            self::STATUS_CANCELLED

        );
    }

    public function scopeExpired(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            self::STATUS_EXPIRED

        );
    }

    public function scopeBlocked(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            self::STATUS_BLOCKED

        );
    }

    public function scopeUnpaid(
        Builder $query
    ): Builder {

        return $query->where(

            'status',

            '<>',

            self::STATUS_PAID

        );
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
    // SCOPES : CONFIRMATIONS MANUELLES
    // ============================================

    public function scopeManuallyConfirmed(
        Builder $query
    ): Builder {

        return $query

            ->paid()

            ->where(

                'confirmation_source',

                self::CONFIRMATION_MANUAL

            )

            ->whereNotNull('confirmed_at');
    }

    // ============================================
    // SCOPES : CONFIRMATIONS AUTOMATIQUES
    // ============================================

    public function scopeAutomaticallyConfirmed(
        Builder $query
    ): Builder {

        return $query

            ->paid()

            ->where(

                'confirmation_source',

                self::CONFIRMATION_SIMPLYPAYE

            )

            ->whereNotNull('confirmed_at');
    }

    // ============================================
    // SCOPES : ENCAISSEMENTS VERIFIES
    // ============================================

    public function scopeProviderVerified(
        Builder $query
    ): Builder {

        return $query

            ->paid()

            ->where(

                'provider_verified',

                true

            )

            ->whereNotNull('provider_verified_at');
    }

    // ============================================
    // SCOPES : ANCIENNES COMMANDES
    // ============================================

    public function scopeLegacyPaid(
        Builder $query
    ): Builder {

        return $query

            ->paid()

            ->whereNull('confirmation_source')

            ->whereNull('confirmed_at')

            ->where(

                'provider_verified',

                false

            );
    }

    // ============================================
    // SCOPES : LICENCES
    // ============================================

    public function scopeWithoutLicense(
        Builder $query
    ): Builder {

        return $query->whereDoesntHave(
            'license'
        );
    }

    public function scopePaidWithoutLicense(
        Builder $query
    ): Builder {

        return $query

            ->paid()

            ->withoutLicense();
    }

    // ============================================
    // SCOPES : FIDELISATION
    // ============================================

    public function scopeWithoutLoyaltyReward(
        Builder $query
    ): Builder {

        return $query->whereDoesntHave(
            'purchaseLoyaltyTransaction'
        );
    }

    // ============================================
    // SCOPES : NOTIFICATIONS
    // ============================================

    public function scopeWithoutConfirmationEmail(
        Builder $query
    ): Builder {

        return $query->whereNull(
            'confirmation_email_sent_at'
        );
    }

    public function scopeWithConfirmationEmail(
        Builder $query
    ): Builder {

        return $query->whereNotNull(
            'confirmation_email_sent_at'
        );
    }

    public function scopeWithPendingNotifications(
        Builder $query
    ): Builder {

        return $query->whereHas(
            'pendingNotifications'
        );
    }

    public function scopeWithFailedNotifications(
        Builder $query
    ): Builder {

        return $query->whereHas(
            'failedNotifications'
        );
    }

    // ============================================
    // SCOPES : TENTATIVES DE PAIEMENT
    // ============================================

    public function scopeWithActivePayment(
        Builder $query
    ): Builder {

        return $query->whereHas(
            'activePaymentAttempts'
        );
    }

    public function scopeWithConfirmedPayment(
        Builder $query
    ): Builder {

        return $query->whereHas(
            'paidPaymentAttempts'
        );
    }

    // ============================================
    // RELATION : LIVRAISON COMMERCIALE
    // ============================================

    public function commercialDelivery(): HasOne
    {
        return $this->hasOne(
            CommercialDelivery::class
        );
    }

    // ============================================
    // ADMISSIBILITE AUX AVIS CLIENTS
    // ============================================

    public function isEligibleForReview(): bool
    {
        return $this->exists
            && $this->isPaid()
            && $this->hasLicense()
            && $this->user_id !== null
            && $this->user()->customers()->exists();
    }

    public function scopeEligibleForReview(
        Builder $query
    ): Builder {

        return $query
            ->paid()
            ->whereHas('license')
            ->whereHas(
                'user',
                fn (Builder $userQuery) =>
                    $userQuery->customers()
            );
    }
}