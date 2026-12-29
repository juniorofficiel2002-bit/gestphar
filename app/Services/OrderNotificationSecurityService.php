<?php

namespace App\Services;

use RuntimeException;

class OrderNotificationSecurityService
{
    // ============================================
    // CONFIGURATION CRYPTOGRAPHIQUE
    // ============================================

    public const HMAC_ALGORITHM = 'sha256';

    public const HMAC_VERSION = 'v1';

    public const KEY_LENGTH_BYTES = 32;

    public const HASH_LENGTH = 64;

    public const MAX_EMAIL_LENGTH = 254;

    // ============================================
    // RECUPERATION SECURISEE DE LA CLE
    // ============================================

    private function resolveKey(): string
    {
        $configuredKey = config(
            'order-notifications.hmac_key'
        );

        if (
            !is_string($configuredKey)
            || trim($configuredKey) === ''
        ) {

            throw new RuntimeException(
                'NOTIFICATION_HMAC_KEY_MISSING'
            );
        }

        if (!str_starts_with(
            $configuredKey,
            'base64:'
        )) {

            throw new RuntimeException(
                'NOTIFICATION_HMAC_KEY_FORMAT_INVALID'
            );
        }

        $decoded = base64_decode(
            substr($configuredKey, 7),
            true
        );

        if (
            $decoded === false
            || strlen($decoded) !== self::KEY_LENGTH_BYTES
        ) {

            throw new RuntimeException(
                'NOTIFICATION_HMAC_KEY_LENGTH_INVALID'
            );
        }

        return $decoded;
    }

    // ============================================
    // VERIFICATION DE LA CONFIGURATION
    // ============================================

    public function keyConfigured(): bool
    {
        try {

            $this->resolveKey();

            return true;

        } catch (RuntimeException) {

            return false;
        }
    }

    // ============================================
    // NORMALISATION DU DESTINATAIRE
    // ============================================

    public function normalizeRecipient(
        mixed $email
    ): ?string {

        if (!is_string($email)) {

            return null;
        }

        $email = trim($email);

        if (
            $email === ''
            || strlen($email) > self::MAX_EMAIL_LENGTH
        ) {

            return null;
        }

        // Interdire les caracteres de controle.

        if (preg_match(
            '/[\x00-\x1F\x7F]/',
            $email
        )) {

            return null;
        }

        if (
            filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {

            return null;
        }

        // Normaliser uniquement le domaine.
        // La partie locale est conservee.

        $separator = strrpos($email, '@');

        if ($separator === false) {

            return null;
        }

        $localPart = substr(
            $email,
            0,
            $separator
        );

        $domain = strtolower(
            substr($email, $separator + 1)
        );

        return $localPart . '@' . $domain;
    }

    // ============================================
    // VALIDATION DU DESTINATAIRE
    // ============================================

    public function validRecipient(
        mixed $email
    ): bool {

        return $this->normalizeRecipient(
            $email
        ) !== null;
    }

    // ============================================
    // GENERATION DE L'EMPREINTE HMAC
    // ============================================

    public function recipientHash(
        string $email
    ): string {

        $normalized = $this->normalizeRecipient(
            $email
        );

        if ($normalized === null) {

            throw new RuntimeException(
                'NOTIFICATION_RECIPIENT_INVALID'
            );
        }

        $key = $this->resolveKey();

        return hash_hmac(

            self::HMAC_ALGORITHM,

            'gestphar:notification:recipient:'
                . self::HMAC_VERSION
                . ':'
                . $normalized,

            $key

        );
    }

    // ============================================
    // VALIDATION DU FORMAT DE L'EMPREINTE
    // ============================================

    public function validHash(
        mixed $hash
    ): bool {

        if (!is_string($hash)) {

            return false;
        }

        return preg_match(
            '/\A[a-f0-9]{64}\z/',
            $hash
        ) === 1;
    }

    // ============================================
    // VERIFICATION CRYPTOGRAPHIQUE
    // ============================================

    public function verifyRecipient(
        mixed $email,
        mixed $storedHash
    ): bool {

        if (
            !$this->validRecipient($email)
            || !$this->validHash($storedHash)
        ) {

            return false;
        }

        try {

            $expectedHash = $this->recipientHash(
                $email
            );

            return hash_equals(
                $expectedHash,
                $storedHash
            );

        } catch (RuntimeException) {

            return false;
        }
    }

    // ============================================
    // MASQUAGE DU DESTINATAIRE
    // ============================================

    public function maskRecipient(
        mixed $email
    ): string {

        if (!$this->validRecipient($email)) {

            return '********';
        }

        return '***@***';
    }

    // ============================================
    // VERIFICATION DE LA CONFIGURATION SMTP
    // ============================================

    public function secureSmtpConfigured(): bool
    {
        return

            config('mail.mailers.smtp.transport')
                === 'smtp'

            && config('mail.mailers.smtp.require_tls')
                === true

            && config('mail.mailers.smtp.verify_peer')
                === true

            && config('mail.mailers.smtp.auto_tls')
                === true

            && in_array(

                config('mail.mailers.smtp.scheme'),

                ['smtp', 'smtps'],

                true

            )

            && blank(
                config('mail.mailers.smtp.url')
            )

            && filled(
                config('mail.mailers.smtp.host')
            )

            && filter_var(

                config('mail.from.address'),

                FILTER_VALIDATE_EMAIL

            ) !== false

            && extension_loaded('openssl');
    }

    // ============================================
    // VERIFICATION DES DELAIS
    // ============================================

    public function validTimeouts(): bool
    {
        $smtpTimeout = (int) config(
            'mail.mailers.smtp.timeout'
        );

        $jobTimeout = (int) config(
            'order-notifications.job_timeout'
        );

        $retryAfter = (int) config(
            'queue.connections.database.retry_after'
        );

        $processingTimeout = (int) config(
            'order-notifications.processing_timeout'
        );

        return

            $smtpTimeout > 0

            && $smtpTimeout < $jobTimeout

            && $jobTimeout < $retryAfter

            && $retryAfter < $processingTimeout;
    }

    // ============================================
    // AUTORISATION PRELIMINAIRE DES ENVOIS
    // ============================================

    public function sendingAllowed(): bool
    {
        if (config('gestphar-mail.enabled', false) !== true) return false;

        return

            app()->environment('production')

            && config(
                'order-notifications.dispatch_enabled',
                false
            ) === true

            && config('queue.default') === 'database'

            && $this->keyConfigured()

            && $this->secureSmtpConfigured()

            && $this->validTimeouts();
    }

    // ============================================
    // DIAGNOSTIC SANS EXPOSITION DES SECRETS
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'environment' =>
                app()->environment(),

            'dedicated_hmac_key_configured' =>
                $this->keyConfigured(),

            'hmac_algorithm' =>
                self::HMAC_ALGORITHM,

            'hmac_version' =>
                self::HMAC_VERSION,

            'key_length_bits' =>
                self::KEY_LENGTH_BYTES * 8,

            'hash_length' =>
                self::HASH_LENGTH,

            'recipient_max_length' =>
                self::MAX_EMAIL_LENGTH,

            'constant_time_comparison' =>
                true,

            'recipient_masking' =>
                true,

            'smtp_security_configured' =>
                $this->secureSmtpConfigured(),

            'timeouts_valid' =>
                $this->validTimeouts(),

            'dispatch_enabled' =>
                config(
                    'order-notifications.dispatch_enabled',
                    false
                ) === true,

            'production_only' =>
                true,

            'sending_allowed' =>
                $this->sendingAllowed(),

        ];
    }
}