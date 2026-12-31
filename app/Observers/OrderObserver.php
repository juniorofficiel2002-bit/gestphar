<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\User;
use App\Services\LicenseGeneratorService;
use App\Services\PaymentIntegrityService;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderObserver
{
    // ============================================
    // CHAMPS DE CONFIRMATION FINANCIERE
    // ============================================

    private const CONFIRMATION_FIELDS = [

        'confirmation_source',
        'confirmed_by',
        'confirmed_at',
        'confirmation_reason',
        'provider_verified',
        'provider_verified_at',

    ];

    // ============================================
    // DONNEES COMMERCIALES PROTEGEES
    // ============================================

    private const FINANCIAL_FIELDS = [

        'reference',
        'user_id',
        'email',
        'phone',
        'amount',
        'currency',
        'simplypaye_order_number',
        'promotion_code_id',
        'promotion_code',
        'original_amount',
        'discount_amount',

    ];

    // ============================================
    // AVANT CREATION
    // ============================================

    public function creating(Order $order): void
    {
        // Une commande doit d'abord etre enregistree
        // avant toute confirmation financiere.

        if (
            $order->isPaid()
            || $this->containsConfirmationEvidence($order)
        ) {

            $this->reject(
                $order,
                'PAYMENT_DIRECT_CREATION_FORBIDDEN'
            );
        }
    }

    // ============================================
    // AVANT MODIFICATION
    // ============================================

    public function updating(Order $order): void
    {
        if ($order->isDirty(['license_plan', 'license_days'])) {
            $this->reject($order, 'LICENSE_PLAN_IMMUTABLE');
        }
        $originalStatus = $order->getRawOriginal(
            'status'
        );

        $previouslyConfirmed =
            $order->getRawOriginal('confirmed_at') !== null

            || $order->getRawOriginal(
                'confirmation_source'
            ) !== null

            || (bool) $order->getRawOriginal(
                'provider_verified'
            );

        // ========================================
        // 1. PROTEGER LES PREUVES EXISTANTES
        // ========================================

        if ($previouslyConfirmed) {

            if ($order->isDirty(
                self::CONFIRMATION_FIELDS
            )) {

                $this->reject(
                    $order,
                    'PAYMENT_CONFIRMATION_IMMUTABLE'
                );
            }
        }

        // ========================================
        // 2. PROTEGER LES DONNEES FINANCIERES
        // ========================================

        if (

            $previouslyConfirmed

            || in_array(
                $originalStatus,
                ['paid', 'blocked'],
                true
            )

            || filled(
                $order->getRawOriginal(
                    'simplypaye_order_number'
                )
            )

        ) {

            if ($order->isDirty(
                self::FINANCIAL_FIELDS
            )) {

                $this->reject(
                    $order,
                    'PAYMENT_FINANCIAL_FIELDS_IMMUTABLE'
                );
            }
        }

        // ========================================
        // 3. INTERDIRE LES PREUVES HORS CONFIRMATION
        // ========================================

        if (

            !$previouslyConfirmed

            && $order->isDirty(
                self::CONFIRMATION_FIELDS
            )

            && !$order->isPaid()

        ) {

            $this->reject(
                $order,
                'PAYMENT_INVALID_CONFIRMATION_TRANSITION'
            );
        }

        if (!$order->isDirty('status')) {
            return;
        }

        // ========================================
        // 4. PROTEGER UNE COMMANDE DEJA PAYEE
        // ========================================

        if ($originalStatus === 'paid') {

            if ($order->status !== 'blocked') {

                $this->reject(
                    $order,
                    'PAYMENT_PAID_STATUS_PROTECTED'
                );
            }

            $this->requireAdministrator($order);

            return;
        }

        // ========================================
        // 5. DEBLOCAGE ADMINISTRATIF
        // ========================================

        if ($originalStatus === 'blocked') {

            if (!$order->isPaid()) {

                $this->reject(
                    $order,
                    'PAYMENT_BLOCKED_STATUS_PROTECTED'
                );
            }

            $this->requireAdministrator($order);

            if (

                !$previouslyConfirmed

                || !$order->hasRecordedConfirmation()

                || !$order->license()->exists()

            ) {

                $this->reject(
                    $order,
                    'PAYMENT_UNBLOCK_REVIEW_REQUIRED'
                );
            }

            return;
        }

        // ========================================
        // 6. NOUVELLE CONFIRMATION
        // ========================================

        if ($order->isPaid()) {

            $this->ensureValidConfirmation(
                $order
            );
        }
    }

    // ============================================
    // APRES CREATION
    // ============================================

    public function created(Order $order): void
    {
        // Aucune licence lors de la creation.
        // La confirmation est une operation distincte.
    }

    // ============================================
    // APRES MODIFICATION
    // ============================================

    public function updated(Order $order): void
    {
        if (

            !$order->isPaid()

            || !$order->wasChanged('status')

            || !$order->hasRecordedConfirmation()

        ) {

            return;
        }

        $this->ensureLicenseExists($order);
    }

    // ============================================
    // DETECTION DES PREUVES FINANCIERES
    // ============================================

    private function containsConfirmationEvidence(
        Order $order
    ): bool {

        return

            filled($order->confirmation_source)

            || $order->confirmed_by !== null

            || $order->confirmed_at !== null

            || filled($order->confirmation_reason)

            || (bool) $order->provider_verified

            || $order->provider_verified_at !== null;
    }

    // ============================================
    // AUTHENTIFICATION ADMINISTRATIVE
    // ============================================

    private function requireAdministrator(
        Order $order
    ): User {

        $user = auth()->user();

        if (!$user instanceof User) {

            $this->reject(
                $order,
                'PAYMENT_ADMIN_AUTHENTICATION_REQUIRED'
            );
        }

        $administrator = User::query()

            ->whereKey($user->getKey())

            ->where('is_admin', true)

            ->first();

        if ($administrator === null) {

            $this->reject(
                $order,
                'PAYMENT_ADMIN_PERMISSION_REQUIRED'
            );
        }

        return $administrator;
    }

    // ============================================
    // VALIDATION DE LA CONFIRMATION
    // ============================================

    private function ensureValidConfirmation(
        Order $order
    ): void {

        if ($order->isManuallyConfirmed()) {

            $this->ensureValidManualConfirmation(
                $order
            );

            return;
        }

        if (
            $order->isAutomaticallyConfirmed()

            && $order->isProviderVerified()

            && \App\Services\PaymentConfirmationService
                ::consumeAutomaticAuthorization($order)
        ) {
            return;
        }

        $this->reject(
            $order,
            'PAYMENT_AUTOMATIC_CONFIRMATION_NOT_AVAILABLE'
        );
    }

    // ============================================
    // VALIDATION MANUELLE
    // ============================================

    private function ensureValidManualConfirmation(
        Order $order
    ): void {

        $administrator = $this->requireAdministrator(
            $order
        );

        $integrity = app(
            PaymentIntegrityService::class
        );

        if (

            $order->confirmed_by === null

            || (string) $administrator->getKey()
                !== (string) $order->confirmed_by

            || $integrity->normalizeManualReason(
                $order->confirmation_reason
            ) === null

            || $order->confirmed_at === null

            || (bool) $order->provider_verified

            || $order->provider_verified_at !== null

            || !$order->hasRecordedConfirmation()

        ) {

            $this->reject(
                $order,
                'PAYMENT_MANUAL_CONFIRMATION_INVALID'
            );
        }

        // Une transaction externe existante doit
        // d'abord faire l'objet d'une reconciliation.

        if (filled(
            $order->simplypaye_order_number
        )) {

            $this->reject(
                $order,
                'PAYMENT_PROVIDER_RECONCILIATION_REQUIRED'
            );
        }

        if ($order->allPaymentAttempts()->exists()) {

            $this->reject(
                $order,
                'PAYMENT_ATTEMPT_RECONCILIATION_REQUIRED'
            );
        }
    }

    // ============================================
    // GENERATION UNIQUE DE LA LICENCE
    // ============================================

    private function ensureLicenseExists(
        Order $order
    ): void {

        if (!$order->hasRecordedConfirmation()) {
            return;
        }

        if ($order->license()->exists()) {
            return;
        }

        app(LicenseGeneratorService::class)

            ->createForOrder($order);
    }

    // ============================================
    // REFUS SECURISE
    // ============================================

    private function reject(
        Order $order,
        string $code
    ): never {

        Log::warning(

            'GESTPHAR : operation financiere refusee.',

            [

                'order_id' => $order->getKey(),

                'user_id' => auth()->id(),

                'reason' => $code,

            ]

        );

        throw ValidationException::withMessages([

            'status' =>
                'Operation financiere refusee. Une verification administrative est necessaire.',

        ]);
    }
}