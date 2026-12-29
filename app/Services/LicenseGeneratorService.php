<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class LicenseGeneratorService
{
    // ============================================
    // CONFIGURATION DES LICENCES GESTPHAR
    // ============================================

    public const LICENSE_PREFIX = 'GEST-';

    public const LICENSE_LENGTH = 10;

    public const DEFAULT_MAX_RESETS = 3;

    public const MAX_GENERATION_ATTEMPTS = 20;

    private const LICENSE_ALPHABET =
        'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    // ============================================
    // GENERATION CRYPTOGRAPHIQUE
    // ============================================

    private function generateRandomCharacters(): string
    {
        $alphabet = self::LICENSE_ALPHABET;

        $maximum = strlen($alphabet) - 1;

        $characters = '';

        for (
            $index = 0;
            $index < self::LICENSE_LENGTH;
            $index++
        ) {

            $characters .= $alphabet[
                random_int(0, $maximum)
            ];
        }

        return $characters;
    }

    // ============================================
    // GENERATION D'UNE CLE UNIQUE
    // ============================================

    public function generate(): string
    {
        for (
            $attempt = 0;
            $attempt < self::MAX_GENERATION_ATTEMPTS;
            $attempt++
        ) {

            $key = self::LICENSE_PREFIX
                . $this->generateRandomCharacters();

            if (
                !License::query()
                    ->where('license_key', $key)
                    ->exists()
                && !DB::table('retired_license_orders')
                    ->where('key_hash', hash('sha256', $key))
                    ->exists()
            ) {

                return $key;
            }
        }

        throw new RuntimeException(
            'LICENSE_GENERATION_FAILED'
        );
    }

    // ============================================
    // VALIDATION DU FORMAT
    // ============================================

    public function validFormat(
        mixed $licenseKey
    ): bool {

        if (!is_string($licenseKey)) {

            return false;
        }

        return preg_match(

            '/^GEST-[A-Z0-9]{10}$/D',

            $licenseKey

        ) === 1;
    }

    // ============================================
    // NORMALISATION DE LA CLE
    // ============================================

    public function normalize(
        mixed $licenseKey
    ): ?string {

        if (!is_string($licenseKey)) {

            return null;
        }

        $licenseKey = strtoupper(
            trim($licenseKey)
        );

        return $this->validFormat($licenseKey)

            ? $licenseKey

            : null;
    }

    // ============================================
    // MASQUAGE DE LA CLE
    // ============================================

    public function mask(
        mixed $licenseKey
    ): string {

        $normalized = $this->normalize(
            $licenseKey
        );

        if ($normalized === null) {

            return 'GEST-**********';
        }

        return self::LICENSE_PREFIX

            . str_repeat(
                '*',
                self::LICENSE_LENGTH - 4
            )

            . substr($normalized, -4);
    }

    // ============================================
    // VERIFICATION DE LA COMMANDE
    // ============================================

    private function validateOrder(
        Order $order
    ): void {

        if (!$order->isPaid()) {

            throw ValidationException::withMessages([

                'order' => $this->translate(
                    'Une licence ne peut être générée que pour une commande payée.',
                    'A license can only be generated for a paid order.'
                ),

            ]);
        }

        // Une nouvelle licence exige une confirmation
        // automatique ou administrative enregistrée.

        if (!$order->hasRecordedConfirmation()) {

            throw ValidationException::withMessages([

                'order' => $this->translate(
                    'Cette commande nécessite une confirmation de paiement valide.',
                    'This order requires a valid payment confirmation.'
                ),

            ]);
        }

        // Confirmation administrative.

        if ($order->isManuallyConfirmed()) {

            $this->validateManualConfirmation(
                $order
            );

            return;
        }

        // Confirmation automatique SimplyPaye.

        if (
            $order->isAutomaticallyConfirmed()

            && $order->hasVerifiedProviderPayment()
        ) {

            return;
        }

        throw ValidationException::withMessages([

            'order' => $this->translate(
                'La confirmation financière de cette commande est invalide.',
                'The financial confirmation of this order is invalid.'
            ),

        ]);
    }

    // ============================================
    // VALIDATION DE LA CONFIRMATION MANUELLE
    // ============================================

    private function validateManualConfirmation(
        Order $order
    ): void {

        if (
            $order->confirmed_by === null

            || $order->confirmed_at === null

            || blank($order->confirmation_reason)
        ) {

            throw ValidationException::withMessages([

                'order' => $this->translate(
                    'La confirmation administrative est incomplète.',
                    'The administrative confirmation is incomplete.'
                ),

            ]);
        }
    }

    // ============================================
    // GENERATION SECURISEE POUR UNE COMMANDE
    // ============================================

    public function createForOrder(
        Order $order
    ): License {

        if (
            !$order->exists

            || $order->getKey() === null
        ) {

            throw new InvalidArgumentException(
                'LICENSE_ORDER_NOT_FOUND'
            );
        }

        return DB::transaction(
            function () use ($order): License {

                // ====================================
                // 1. VERROUILLER LA COMMANDE
                // ====================================

                $lockedOrder = Order::query()

                    ->whereKey(
                        $order->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                // ====================================
                // 2. VERIFIER LE STATUT
                // ====================================

                if (!$lockedOrder->isPaid()) {

                    throw ValidationException::withMessages([

                        'order' => $this->translate(
                            'Cette commande n’est pas payée.',
                            'This order is not paid.'
                        ),

                    ]);
                }

                // ====================================
                // 3. RECHERCHER UNE LICENCE EXISTANTE
                // ====================================

                $existingLicense = License::query()

                    ->where(
                        'order_id',
                        $lockedOrder->getKey()
                    )

                    ->first();

                // Ne jamais remplacer une licence
                // déjà attribuée à cette commande.

                if ($existingLicense !== null) {

                    return $existingLicense;
                }

                // ====================================
                // 4. VERIFIER LA CONFIRMATION
                // ====================================

                
                if (DB::table('retired_license_orders')
                    ->where('order_id', $lockedOrder->getKey())
                    ->exists()) {

                    throw ValidationException::withMessages([
                        'order' => $this->translate(
                            'Cette licence a ete retiree definitivement.',
                            'This license has been permanently retired.'
                        ),
                    ]);
                }
$this->validateOrder(
                    $lockedOrder
                );

                // ====================================
                // 5. GENERER LA CLE
                // ====================================

                $licenseKey = $this->generate();

                if (!$this->validFormat($licenseKey)) {

                    throw new RuntimeException(
                        'LICENSE_INVALID_GENERATED_KEY'
                    );
                }

                // ====================================
                // 6. CREER LA LICENCE
                // ====================================

                $license = new License();

                $license->forceFill([

                    'order_id' =>
                        $lockedOrder->getKey(),

                    'license_key' =>
                        $licenseKey,

                    'machine_id' =>
                        null,

                    'reset_count' =>
                        0,

                    'max_resets' =>
                        self::DEFAULT_MAX_RESETS,

                    'last_reset_at' =>
                        null,

                    'expires_at' => $lockedOrder->license_days !== null
                        ? ($lockedOrder->confirmed_at ?? now())->copy()->addDays((int) $lockedOrder->license_days)
                        : null,

                    'activated_at' =>
                        null,

                ]);

                $license->saveOrFail();

                return $license;

            },
            3
        );
    }

    // ============================================
    // VERIFICATION PRELIMINAIRE
    // ============================================

    public function canGenerateForOrder(
        Order $order
    ): bool {
        if ($order->exists && DB::table('retired_license_orders')
            ->where('order_id', $order->getKey())
            ->exists()) {
            return false;
        }


        if (
            !$order->exists

            || !$order->isPaid()

            || !$order->hasRecordedConfirmation()
        ) {

            return false;
        }

        if ($order->isManuallyConfirmed()) {

            return $order->confirmed_by !== null

                && $order->confirmed_at !== null

                && filled(
                    $order->confirmation_reason
                );
        }

        return $order->isAutomaticallyConfirmed()

            && $order->hasVerifiedProviderPayment();
    }

    // ============================================
    // TRADUCTION DES MESSAGES
    // ============================================

    private function translate(
        string $french,
        string $english
    ): string {

        return app()->getLocale() === 'en'

            ? $english

            : $french;
    }

    // ============================================
    // DIAGNOSTIC DU GENERATEUR
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'license_prefix' =>
                self::LICENSE_PREFIX,

            'license_random_length' =>
                self::LICENSE_LENGTH,

            'license_total_length' =>
                strlen(self::LICENSE_PREFIX)
                    + self::LICENSE_LENGTH,

            'default_max_resets' =>
                self::DEFAULT_MAX_RESETS,

            'secure_random_generation' =>
                true,

            'unique_license_per_order_required' =>
                true,

            'recorded_confirmation_required' =>
                true,

            'manual_confirmation_supported' =>
                true,

            'simplypaye_confirmation_supported' =>
                true,

            'existing_licenses_preserved' =>
                true,

            'transaction_locking_configured' =>
                true,

            'desktop_format_preserved' =>
                true,

        ];
    }
}