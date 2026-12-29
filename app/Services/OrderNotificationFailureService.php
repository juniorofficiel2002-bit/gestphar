<?php

namespace App\Services;

use App\Models\OrderNotification;
use Throwable;

class OrderNotificationFailureService
{
    // ============================================
    // PHASES DE TRAITEMENT
    // ============================================

    public const PHASE_PREPARATION = 'preparation';

    public const PHASE_FINAL_VALIDATION = 'final_validation';

    public const PHASE_SMTP_TRANSMISSION = 'smtp_transmission';

    public const PHASE_SENT_RECORDING = 'sent_recording';

    public const PHASE_QUEUE = 'queue';

    public const PHASE_UNKNOWN = 'unknown';

    // ============================================
    // DECISIONS DISPONIBLES
    // ============================================

    public const DECISION_RETRY = 'retry';

    public const DECISION_REVIEW = 'review';

    public const DECISION_FAILED = 'failed';

    // ============================================
    // INCIDENTS ADMISSIBLES A UNE NOUVELLE TENTATIVE
    // ============================================

    private const SAFE_RETRY_CODES = [

        'NOTIFICATION_SENDING_DISABLED',

        'NOTIFICATION_TEMPORARY_PREPARATION_UNAVAILABLE',

    ];

    // ============================================
    // INCIDENTS DE SECURITE
    // ============================================

    private const SECURITY_CODES = [

        'NOTIFICATION_INVALID_RECIPIENT',

        'NOTIFICATION_RECIPIENT_CHANGED',

        'NOTIFICATION_RECIPIENT_MISMATCH',

        'NOTIFICATION_HMAC_KEY_MISSING',

        'NOTIFICATION_HMAC_KEY_UNAVAILABLE',

        'NOTIFICATION_HMAC_KEY_FORMAT_INVALID',

        'NOTIFICATION_HMAC_KEY_LENGTH_INVALID',

        'NOTIFICATION_INVALID_LICENSE',

        'NOTIFICATION_LICENSE_REQUIRED',

        'NOTIFICATION_CONFIRMATION_REQUIRED',

        'NOTIFICATION_INVALID_CURRENCY',

        'NOTIFICATION_ADMIN_PERMISSION_REVOKED',

        'NOTIFICATION_INVALID_MANUAL_RESEND',

        'NOTIFICATION_INVALID_CONFIGURATION',

        'NOTIFICATION_INVALID_TYPE',

        'NOTIFICATION_TLS_REQUIRED',

        'NOTIFICATION_INVALID_CERTIFICATE',

        'NOTIFICATION_UNSAFE_MAIL_TRANSPORT',

        'NOTIFICATION_PROCESSING_LOCK_LOST',

    ];

    // ============================================
    // INCIDENTS AU RESULTAT INCERTAIN
    // ============================================

    private const UNCERTAIN_CODES = [

        'NOTIFICATION_SMTP_RESULT_UNCERTAIN',

        'NOTIFICATION_SENT_RECORD_FAILED',

        'NOTIFICATION_SEND_NOT_CONFIRMED',

        'NOTIFICATION_PROCESSING_INTERRUPTED',

        'NOTIFICATION_QUEUE_DELAY_EXCEEDED',

    ];

    // ============================================
    // DEPENDANCES
    // ============================================

    public function __construct(
        private readonly OrderNotificationRecoveryService $recovery
    ) {
    }

    // ============================================
    // PHASES AUTORISEES
    // ============================================

    public static function phases(): array
    {
        return [

            self::PHASE_PREPARATION,

            self::PHASE_FINAL_VALIDATION,

            self::PHASE_SMTP_TRANSMISSION,

            self::PHASE_SENT_RECORDING,

            self::PHASE_QUEUE,

            self::PHASE_UNKNOWN,

        ];
    }

    // ============================================
    // DECISIONS AUTORISEES
    // ============================================

    public static function decisions(): array
    {
        return [

            self::DECISION_RETRY,

            self::DECISION_REVIEW,

            self::DECISION_FAILED,

        ];
    }

    // ============================================
    // VALIDATION DE LA PHASE
    // ============================================

    public function validPhase(
        mixed $phase
    ): bool {

        return is_string($phase)

            && in_array(
                $phase,
                self::phases(),
                true
            );
    }

    // ============================================
    // VALIDATION DU CODE D'ERREUR
    // ============================================

    public function validErrorCode(
        mixed $code
    ): bool {

        if (!is_string($code)) {

            return false;
        }

        return preg_match(

            '/\ANOTIFICATION_[A-Z0-9_]{1,80}\z/',

            $code

        ) === 1;
    }

    // ============================================
    // INCIDENT DE SECURITE
    // ============================================

    public function isSecurityFailure(
        mixed $code
    ): bool {

        return is_string($code)

            && in_array(

                $code,

                self::SECURITY_CODES,

                true

            );
    }

    // ============================================
    // RESULTAT INCERTAIN
    // ============================================

    public function isUncertainFailure(
        mixed $code
    ): bool {

        return is_string($code)

            && in_array(

                $code,

                self::UNCERTAIN_CODES,

                true

            );
    }

    // ============================================
    // PHASE ANTERIEURE A LA TRANSMISSION
    // ============================================

    public function isBeforeTransmission(
        string $phase
    ): bool {

        return in_array(

            $phase,

            [

                self::PHASE_PREPARATION,

                self::PHASE_FINAL_VALIDATION,

            ],

            true

        );
    }

    // ============================================
    // ADMISSIBILITE A UNE NOUVELLE TENTATIVE
    // ============================================

    public function isSafeRetry(

        string $phase,

        string $code,

        bool $transmissionStarted

    ): bool {

        if ($transmissionStarted) {

            return false;
        }

        if (!$this->validPhase($phase)) {

            return false;
        }

        if (!$this->validErrorCode($code)) {

            return false;
        }

        if (!$this->isBeforeTransmission($phase)) {

            return false;
        }

        if ($this->isSecurityFailure($code)) {

            return false;
        }

        if ($this->isUncertainFailure($code)) {

            return false;
        }

        return in_array(

            $code,

            self::SAFE_RETRY_CODES,

            true

        );
    }

    // ============================================
    // RESULTAT DE CLASSIFICATION
    // ============================================

    private function result(

        string $decision,

        string $status,

        string $errorCode,

        ?int $delay = null

    ): array {

        return [

            'decision' => $decision,

            'status' => $status,

            'error_code' => $errorCode,

            'retry_allowed' =>
                $decision === self::DECISION_RETRY,

            'requires_review' =>
                $decision === self::DECISION_REVIEW,

            'retry_delay_seconds' => $delay,

        ];
    }

    // ============================================
    // CLASSIFICATION PRINCIPALE
    // ============================================

    public function classify(

        string $phase,

        string $code,

        int $attempts,

        int $maxAttempts = 5,

        bool $transmissionStarted = true

    ): array {

        // Une configuration incoherente doit
        // etre soumise a verification.

        if (

            !$this->validPhase($phase)

            || !$this->validErrorCode($code)

            || $attempts < 1

            || $maxAttempts < 1

            || $maxAttempts > 5

            || $attempts > $maxAttempts

        ) {

            return $this->result(

                self::DECISION_REVIEW,

                OrderNotification::STATUS_REQUIRES_REVIEW,

                'NOTIFICATION_INVALID_FAILURE_CONTEXT'

            );
        }

        // Les anomalies de securite ne doivent
        // jamais provoquer un renvoi automatique.

        if ($this->isSecurityFailure($code)) {

            return $this->result(

                self::DECISION_REVIEW,

                OrderNotification::STATUS_REQUIRES_REVIEW,

                $code

            );
        }

        // Un resultat incertain reste prioritaire,
        // meme lorsque les tentatives sont epuisees.

        if (

            $transmissionStarted

            || $this->isUncertainFailure($code)

            || !$this->isBeforeTransmission($phase)

        ) {

            return $this->result(

                self::DECISION_REVIEW,

                OrderNotification::STATUS_REQUIRES_REVIEW,

                $code

            );
        }

        // Seuls les incidents explicitement
        // autorises peuvent etre reprogrammes.

        if (!$this->isSafeRetry(

            $phase,

            $code,

            $transmissionStarted

        )) {

            return $this->result(

                self::DECISION_REVIEW,

                OrderNotification::STATUS_REQUIRES_REVIEW,

                $code

            );
        }

        // Verifier le nombre de tentatives.

        if ($attempts >= $maxAttempts) {

            return $this->result(

                self::DECISION_FAILED,

                OrderNotification::STATUS_FAILED,

                'NOTIFICATION_ATTEMPTS_EXHAUSTED'

            );
        }

        $delay = $this->recovery->retryDelay(
            $attempts
        );

        if ($delay === null || $delay <= 0) {

            return $this->result(

                self::DECISION_REVIEW,

                OrderNotification::STATUS_REQUIRES_REVIEW,

                'NOTIFICATION_INVALID_RETRY_DELAY'

            );
        }

        return $this->result(

            self::DECISION_RETRY,

            OrderNotification::STATUS_RETRYING,

            $code,

            $delay

        );
    }

    // ============================================
    // CLASSIFICATION PRUDENTE DES EXCEPTIONS
    // ============================================

    public function classifyException(

        Throwable $exception,

        string $phase,

        int $attempts,

        int $maxAttempts = 5

    ): array {

        // Ne jamais utiliser le message brut
        // de l'exception pour autoriser un renvoi.
        //
        // Il pourrait contenir des donnees
        // confidentielles ou un texte trompeur.

        $code = match ($phase) {

            self::PHASE_PREPARATION =>
                'NOTIFICATION_PREPARATION_FAILED',

            self::PHASE_FINAL_VALIDATION =>
                'NOTIFICATION_FINAL_VALIDATION_FAILED',

            self::PHASE_SMTP_TRANSMISSION =>
                'NOTIFICATION_SMTP_RESULT_UNCERTAIN',

            self::PHASE_SENT_RECORDING =>
                'NOTIFICATION_SENT_RECORD_FAILED',

            self::PHASE_QUEUE =>
                'NOTIFICATION_QUEUE_FAILURE',

            default =>
                'NOTIFICATION_UNKNOWN_FAILURE',

        };

        // Une exception generique ne suffit
        // jamais a autoriser une nouvelle tentative.

        return $this->classify(

            $phase,

            $code,

            $attempts,

            $maxAttempts,

            true

        );
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' => true,

            'supported_phases' =>
                self::phases(),

            'supported_decisions' =>
                self::decisions(),

            'safe_retry_codes' =>
                self::SAFE_RETRY_CODES,

            'security_failure_requires_review' =>
                true,

            'uncertain_delivery_requires_review' =>
                true,

            'unknown_failure_requires_review' =>
                true,

            'retry_after_transmission_allowed' =>
                false,

            'generic_exception_retry_allowed' =>
                false,

            'automatic_blind_retry' =>
                false,

            'maximum_attempts' => 5,

            'database_write_performed' => false,

            'external_request_performed' => false,

        ];
    }
}