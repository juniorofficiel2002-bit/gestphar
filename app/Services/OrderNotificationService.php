<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderNotification;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class OrderNotificationService
{
    // ============================================
    // CONFIGURATION
    // ============================================

    public const DEFAULT_MAX_ATTEMPTS = 5;

    public const MAX_MANUAL_RESENDS_PER_REQUEST = 1;

    public const RESEND_COOLDOWN_SECONDS = 300;

    public const MAX_RESENDS_PER_ORDER = 3;

    public const MAX_RESENDS_PER_ADMINISTRATOR = 30;

    public const RESEND_WINDOW_HOURS = 24;

    // ============================================
    // DEPENDANCES
    // ============================================

    public function __construct(
        private readonly OrderNotificationSecurityService $security
    ) {
    }

    // ============================================
    // VERIFICATION DU DESTINATAIRE
    // ============================================

    private function validateRecipient(
        Order $order
    ): string {

        $email = $this->security->normalizeRecipient(
            $order->email
        );

        if ($email === null) {

            throw ValidationException::withMessages([

                'email' =>
                    'Adresse e-mail du client invalide.',

            ]);
        }

        return $email;
    }

    // ============================================
    // EMPREINTE HMAC DEDIEE
    // ============================================

    private function recipientHash(
        string $email
    ): string {

        return $this->security->recipientHash(
            $email
        );
    }

    // ============================================
    // LANGUE DE LA NOTIFICATION
    // ============================================

    private function resolveLocale(
        Order $order
    ): string {

        $locale = $order->notificationLocale();

        return in_array(

            $locale,

            OrderNotification::SUPPORTED_LOCALES,

            true

        ) ? $locale : 'fr';
    }

    // ============================================
    // VALIDATION DE LA COMMANDE
    // ============================================

    private function validateOrder(
        Order $order
    ): void {

        if (
            !$order->exists
            || !$order->getKey()
        ) {

            throw new InvalidArgumentException(
                'NOTIFICATION_ORDER_NOT_FOUND'
            );
        }

        if (!$order->hasRecordedConfirmation()) {

            throw ValidationException::withMessages([

                'order' =>
                    'La commande ne possède pas de confirmation valide.',

            ]);
        }

        if (!$order->hasSupportedCurrency()) {

            throw ValidationException::withMessages([

                'currency' =>
                    'La devise de la commande est invalide.',

            ]);
        }

        if (!$order->hasLicense()) {

            throw ValidationException::withMessages([

                'license' =>
                    'Aucune licence disponible pour cette commande.',

            ]);
        }

        if (!$this->security->keyConfigured()) {

            throw new RuntimeException(
                'NOTIFICATION_HMAC_KEY_UNAVAILABLE'
            );
        }
    }

    // ============================================
    // VERIFICATION DES NOTIFICATIONS ACTIVES
    // ============================================

    private function findActiveNotification(
        Order $order
    ): ?OrderNotification {

        return $order->allNotifications()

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

            ->latest('id')

            ->first();
    }

    // ============================================
    // NOTIFICATION INITIALE
    // ============================================

    private function findInitialNotification(
        Order $order
    ): ?OrderNotification {

        return $order->allNotifications()

            ->where(
                'type',
                OrderNotification::TYPE_ORDER_CONFIRMATION
            )

            ->where(
                'is_manual_resend',
                false
            )

            ->latest('id')

            ->first();
    }

    // ============================================
    // DERNIERE NOTIFICATION
    // ============================================

    private function findLatestNotification(
        Order $order
    ): ?OrderNotification {

        return $order->allNotifications()

            ->where(
                'type',
                OrderNotification::TYPE_ORDER_CONFIRMATION
            )

            ->latest('id')

            ->first();
    }

    // ============================================
    // VERIFICATION DES RESULTATS INCERTAINS
    // ============================================

    private function hasUncertainNotification(
        Order $order
    ): bool {

        return $order->allNotifications()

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
    // VERIFICATION DE L'EMPREINTE EXISTANTE
    // ============================================

    private function validateExistingRecipient(

        OrderNotification $notification,

        string $email

    ): void {

        if (!$this->security->verifyRecipient(

            $email,

            $notification->recipient_hash

        )) {

            throw ValidationException::withMessages([

                'email' =>
                    'Le destinataire ne correspond pas à celui enregistré. Une vérification administrative est nécessaire.',

            ]);
        }
    }

    // ============================================
    // CREATION D'UNE NOTIFICATION
    // ============================================

    private function createNotification(

        Order $order,

        string $email,

        string $idempotencyKey,

        bool $manualResend = false,

        ?User $administrator = null,

        ?string $reason = null

    ): OrderNotification {

        $notification = new OrderNotification();

        $notification->forceFill([

            'reference' =>
                (string) Str::uuid(),

            'order_id' =>
                $order->getKey(),

            'type' =>
                OrderNotification::TYPE_ORDER_CONFIRMATION,

            'channel' =>
                OrderNotification::CHANNEL_EMAIL,

            'status' =>
                OrderNotification::STATUS_PENDING,

            'locale' =>
                $this->resolveLocale($order),

            'recipient_hash' =>
                $this->recipientHash($email),

            'idempotency_key' =>
                $idempotencyKey,

            'attempts' =>
                0,

            'max_attempts' =>
                self::DEFAULT_MAX_ATTEMPTS,

            'is_manual_resend' =>
                $manualResend,

            'requested_by' =>
                $administrator?->getKey(),

            'resend_reason' =>
                $reason,

            'next_attempt_at' =>
                null,

        ]);

        $notification->saveOrFail();

        return $notification;
    }

    // ============================================
    // ENREGISTREMENT DE LA CONFIRMATION INITIALE
    // ============================================

    public function registerConfirmation(
        Order $order
    ): OrderNotification {

        if (
            !$order->exists
            || !$order->getKey()
        ) {

            throw new InvalidArgumentException(
                'NOTIFICATION_ORDER_NOT_FOUND'
            );
        }

        return DB::transaction(

            function () use ($order): OrderNotification {

                $lockedOrder = Order::query()

                    ->whereKey($order->getKey())

                    ->lockForUpdate()

                    ->firstOrFail();

                $this->validateOrder(
                    $lockedOrder
                );

                $email = $this->validateRecipient(
                    $lockedOrder
                );

                // Reutiliser la notification initiale.

                $existing = $this->findInitialNotification(
                    $lockedOrder
                );

                if ($existing !== null) {

                    $this->validateExistingRecipient(
                        $existing,
                        $email
                    );

                    return $existing;
                }

                // Interdire un nouvel enregistrement
                // lorsqu'un resultat reste incertain.

                if ($this->hasUncertainNotification(
                    $lockedOrder
                )) {

                    throw new RuntimeException(
                        'NOTIFICATION_REVIEW_REQUIRED'
                    );
                }

                $active = $this->findActiveNotification(
                    $lockedOrder
                );

                if ($active !== null) {

                    $this->validateExistingRecipient(
                        $active,
                        $email
                    );

                    return $active;
                }

                if (
                    $lockedOrder->hasConfirmationEmailBeenSent()
                ) {

                    throw new RuntimeException(
                        'NOTIFICATION_ALREADY_SENT'
                    );
                }

                $idempotencyKey =

                    'order-confirmation-'

                    . $lockedOrder->getKey();

                return $this->createNotification(

                    $lockedOrder,

                    $email,

                    $idempotencyKey

                );

            },

            3

        );
    }

    // ============================================
    // AUTHENTIFICATION ADMINISTRATIVE
    // ============================================

    private function requireAdministrator(): User
    {
        $authenticatedUser = auth()->user();

        if (!$authenticatedUser instanceof User) {

            throw new AuthorizationException(
                'Authentification obligatoire.'
            );
        }

        $administrator = User::query()

            ->find($authenticatedUser->getKey());

        if (
            !$administrator
            || !$administrator->is_admin
        ) {

            throw new AuthorizationException(
                'Action réservée aux administrateurs.'
            );
        }

        return $administrator;
    }

    // ============================================
    // VALIDATION DU MOTIF
    // ============================================

    public function normalizeResendReason(
        mixed $reason
    ): ?string {

        if (!is_string($reason)) {

            return null;
        }

        if (!mb_check_encoding($reason, 'UTF-8')) {

            return null;
        }

        $reason = trim($reason);

        if (
            mb_strlen($reason) < 10
            || mb_strlen($reason) > 500
        ) {

            return null;
        }

        if (preg_match(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',
            $reason
        )) {

            return null;
        }

        return $reason;
    }

    // ============================================
    // QUOTA PAR COMMANDE
    // ============================================

    private function enforceOrderResendLimit(
        Order $order
    ): void {

        $since = now()->subHours(
            self::RESEND_WINDOW_HOURS
        );

        $total = $order->allNotifications()

            ->where(
                'type',
                OrderNotification::TYPE_ORDER_CONFIRMATION
            )

            ->where(
                'is_manual_resend',
                true
            )

            ->where(
                'created_at',
                '>=',
                $since
            )

            ->count();

        if ($total >= self::MAX_RESENDS_PER_ORDER) {

            throw ValidationException::withMessages([

                'notification' =>
                    'Le quota de renvoi de cette commande est atteint.',

            ]);
        }
    }

    // ============================================
    // QUOTA PAR ADMINISTRATEUR
    // ============================================

    private function enforceAdministratorResendLimit(
        User $administrator
    ): void {

        $since = now()->subHours(
            self::RESEND_WINDOW_HOURS
        );

        $total = OrderNotification::withTrashed()

            ->where(
                'requested_by',
                $administrator->getKey()
            )

            ->where(
                'is_manual_resend',
                true
            )

            ->where(
                'created_at',
                '>=',
                $since
            )

            ->count();

        if (
            $total >= self::MAX_RESENDS_PER_ADMINISTRATOR
        ) {

            throw ValidationException::withMessages([

                'notification' =>
                    'Votre quota administratif de renvoi est atteint.',

            ]);
        }
    }

    // ============================================
    // DELAI ENTRE LES RENVOIS
    // ============================================

    private function enforceResendCooldown(
        Order $order
    ): void {

        $since = now()->subSeconds(
            self::RESEND_COOLDOWN_SECONDS
        );

        $recent = $order->allNotifications()

            ->where(
                'type',
                OrderNotification::TYPE_ORDER_CONFIRMATION
            )

            ->where(function ($query) use ($since) {

                $query->where(
                    'created_at',
                    '>',
                    $since
                )

                ->orWhere(
                    'sent_at',
                    '>',
                    $since
                );

            })

            ->exists();

        if ($recent) {

            throw ValidationException::withMessages([

                'notification' =>
                    'Veuillez patienter au moins cinq minutes avant un nouveau renvoi.',

            ]);
        }
    }

    // ============================================
    // RENVOI ADMINISTRATIF
    // ============================================

    public function registerManualResend(

        Order $order,

        string $reason

    ): OrderNotification {

        $administrator = $this->requireAdministrator();

        $reason = $this->normalizeResendReason(
            $reason
        );

        if ($reason === null) {

            throw ValidationException::withMessages([

                'reason' =>
                    'Le motif doit contenir entre 10 et 500 caractères valides.',

            ]);
        }

        if (
            !$order->exists
            || !$order->getKey()
        ) {

            throw new InvalidArgumentException(
                'NOTIFICATION_ORDER_NOT_FOUND'
            );
        }

        return DB::transaction(

            function () use (

                $order,

                $administrator,

                $reason

            ): OrderNotification {

                // Verrouiller l'administrateur
                // avant la commande.

                $admin = User::query()

                    ->whereKey(
                        $administrator->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                if (!$admin->is_admin) {

                    throw new AuthorizationException(
                        'Autorisation administrative révoquée.'
                    );
                }

                $lockedOrder = Order::query()

                    ->whereKey(
                        $order->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                $this->validateOrder(
                    $lockedOrder
                );

                if (
                    !$lockedOrder->isConfirmationResendCandidate()
                ) {

                    throw ValidationException::withMessages([

                        'order' =>
                            'Cette commande ne peut pas être renvoyée actuellement.',

                    ]);
                }

                if ($this->hasUncertainNotification(
                    $lockedOrder
                )) {

                    throw ValidationException::withMessages([

                        'notification' =>
                            'Une notification nécessite une vérification administrative.',

                    ]);
                }

                if ($this->findActiveNotification(
                    $lockedOrder
                ) !== null) {

                    throw ValidationException::withMessages([

                        'notification' =>
                            'Une notification est déjà en cours.',

                    ]);
                }

                $email = $this->validateRecipient(
                    $lockedOrder
                );

                // Verifier le destinataire historique.

                $initial = $this->findInitialNotification(
                    $lockedOrder
                );

                $latest = $this->findLatestNotification(
                    $lockedOrder
                );

                if ($initial === null) {

                    throw ValidationException::withMessages([

                        'notification' =>
                            'La notification initiale doit être enregistrée avant un renvoi.',

                    ]);
                }

                $this->validateExistingRecipient(
                    $initial,
                    $email
                );

                if ($latest !== null) {

                    $this->validateExistingRecipient(
                        $latest,
                        $email
                    );
                }

                // Appliquer les quotas.

                $this->enforceResendCooldown(
                    $lockedOrder
                );

                $this->enforceOrderResendLimit(
                    $lockedOrder
                );

                $this->enforceAdministratorResendLimit(
                    $admin
                );

                $idempotencyKey =

                    'manual-resend-'

                    . $lockedOrder->getKey()

                    . '-'

                    . Str::uuid();

                return $this->createNotification(

                    $lockedOrder,

                    $email,

                    $idempotencyKey,

                    true,

                    $admin,

                    $reason

                );

            },

            3

        );
    }

    // ============================================
    // ANNULATION D'UNE NOTIFICATION
    // ============================================

    public function cancelNotification(
        OrderNotification $notification
    ): OrderNotification {

        $administrator = $this->requireAdministrator();

        return DB::transaction(

            function () use (

                $notification,

                $administrator

            ): OrderNotification {

                $admin = User::query()

                    ->whereKey(
                        $administrator->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                if (!$admin->is_admin) {

                    throw new AuthorizationException(
                        'Autorisation administrative révoquée.'
                    );
                }

                $locked = OrderNotification::query()

                    ->whereKey(
                        $notification->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                if (!in_array(

                    $locked->status,

                    [

                        OrderNotification::STATUS_PENDING,

                        OrderNotification::STATUS_QUEUED,

                        OrderNotification::STATUS_RETRYING,

                    ],

                    true

                )) {

                    throw ValidationException::withMessages([

                        'notification' =>
                            'Cette notification ne peut pas être annulée.',

                    ]);
                }

                $locked->forceFill([

                    'status' =>
                        OrderNotification::STATUS_CANCELLED,

                    'cancelled_at' =>
                        now(),

                    'next_attempt_at' =>
                        null,

                ]);

                $locked->saveOrFail();

                return $locked->refresh();

            },

            3

        );
    }

    // ============================================
    // STATISTIQUES ADMINISTRATIVES
    // ============================================

    public function statistics(): array
    {
        $this->requireAdministrator();

        return [

            'total' =>
                OrderNotification::count(),

            'pending' =>
                OrderNotification::pending()->count(),

            'queued' =>
                OrderNotification::queued()->count(),

            'processing' =>
                OrderNotification::processing()->count(),

            'sent' =>
                OrderNotification::sent()->count(),

            'retrying' =>
                OrderNotification::retrying()->count(),

            'failed' =>
                OrderNotification::failed()->count(),

            'cancelled' =>
                OrderNotification::cancelled()->count(),

            'requires_review' =>
                OrderNotification::query()->where('status', OrderNotification::STATUS_REQUIRES_REVIEW)->count(),

            'manual_resends' =>
                OrderNotification::manualResends()->count(),

        ];
    }

    // ============================================
    // CONFIGURATION DES QUOTAS
    // ============================================

    public static function resendLimits(): array
    {
        return [

            'cooldown_seconds' =>
                self::RESEND_COOLDOWN_SECONDS,

            'maximum_per_order' =>
                self::MAX_RESENDS_PER_ORDER,

            'maximum_per_administrator' =>
                self::MAX_RESENDS_PER_ADMINISTRATOR,

            'window_hours' =>
                self::RESEND_WINDOW_HOURS,

        ];
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' =>
                true,

            'confirmation_registration' =>
                true,

            'manual_resend_available' =>
                true,

            'administrator_required_for_resend' =>
                true,

            'administrator_required_for_statistics' =>
                true,

            'manual_reason_required' =>
                true,

            'recipient_validation' =>
                true,

            'recipient_hmac_protection' =>
                true,

            'dedicated_hmac_key_configured' =>
                $this->security->keyConfigured(),

            'recipient_change_allowed' =>
                false,

            'idempotency_enabled' =>
                true,

            'transaction_locking_enabled' =>
                true,

            'resend_limits_enabled' =>
                true,

            'resend_limits' =>
                self::resendLimits(),

            'uncertain_notification_blocks_resend' =>
                true,

            'maximum_attempts' =>
                self::DEFAULT_MAX_ATTEMPTS,

            'persistent_notification_registry' =>
                true,

            'automatic_email_sending' =>
                false,

            'queue_dispatch' =>
                false,

            'external_email_request_performed' =>
                false,

        ];
    }
}