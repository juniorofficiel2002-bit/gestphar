<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class PaymentWebhookReplayService
{
    public const LOCK_SECONDS = 120;

    public const COMPLETED_RETENTION_SECONDS = 86400;

    private const PREFIX =
        'gestphar:payment:webhook:v1:';

    // ============================================
    // VALIDATION DES EMPREINTES
    // ============================================

    public function validFingerprint(
        mixed $fingerprint
    ): bool {

        return is_string($fingerprint)

            && preg_match(

                '/\A[a-f0-9]{64}\z/',

                $fingerprint

            ) === 1;
    }

    private function ensureValidFingerprint(
        string $fingerprint
    ): void {

        if (!$this->validFingerprint(
            $fingerprint
        )) {

            throw new RuntimeException(
                'WEBHOOK_FINGERPRINT_INVALID'
            );
        }
    }

    // ============================================
    // STOCKAGE DU CACHE
    // ============================================

    private function store()
    {
        $store = config(
            'payment-security.replay.cache_store',
            'database'
        );

        if (
            app()->environment('production')

            && !in_array(
                config("cache.stores.{$store}.driver"),
                ['database', 'redis'],
                true
            )
        ) {

            throw new RuntimeException(
                'WEBHOOK_SHARED_CACHE_REQUIRED'
            );
        }

        return Cache::store($store);
    }

    // ============================================
    // CLES INTERNES
    // ============================================

    private function lockKey(
        string $fingerprint
    ): string {

        $this->ensureValidFingerprint(
            $fingerprint
        );

        return self::PREFIX
            . 'lock:'
            . $fingerprint;
    }

    private function completedKey(
        string $fingerprint
    ): string {

        $this->ensureValidFingerprint(
            $fingerprint
        );

        return self::PREFIX
            . 'completed:'
            . $fingerprint;
    }

    // ============================================
    // VERIFICATION DES REQUETES TRAITEES
    // ============================================

    public function isCompleted(
        string $fingerprint
    ): bool {

        return $this->store()->has(

            $this->completedKey(
                $fingerprint
            )

        );
    }

    // ============================================
    // RESERVATION DU TRAITEMENT
    // ============================================

    public function acquire(
        string $fingerprint
    ): ?Lock {

        $lock = $this->store()->lock(

            $this->lockKey($fingerprint),

            self::LOCK_SECONDS

        );

        if (!$lock->get()) {

            return null;
        }

        return $lock;
    }

    // ============================================
    // ENREGISTREMENT DU TRAITEMENT TERMINE
    // ============================================

    public function markCompleted(
        string $fingerprint
    ): void {

        $this->store()->put(

            $this->completedKey(
                $fingerprint
            ),

            true,

            self::COMPLETED_RETENTION_SECONDS

        );
    }

    // ============================================
    // EXECUTION PROTEGEE
    // ============================================

    public function process(
        string $fingerprint,
        callable $callback
    ): array {

        $this->ensureValidFingerprint(
            $fingerprint
        );

        if ($this->isCompleted($fingerprint)) {

            return [

                'processed' => false,

                'duplicate' => true,

                'busy' => false,

                'result' => null,

            ];
        }

        $lock = $this->acquire(
            $fingerprint
        );

        if ($lock === null) {

            return [

                'processed' => false,

                'duplicate' => false,

                'busy' => true,

                'result' => null,

            ];
        }

        try {

            // Verifier a nouveau apres acquisition
            // du verrou.

            if ($this->isCompleted($fingerprint)) {

                return [

                    'processed' => false,

                    'duplicate' => true,

                    'busy' => false,

                    'result' => null,

                ];
            }

            $result = $callback();

            if (
                !is_array($result)

                || !array_key_exists(
                    'completed',
                    $result
                )

                || !is_bool(
                    $result['completed']
                )
            ) {

                throw new RuntimeException(
                    'WEBHOOK_PROCESSING_RESULT_INVALID'
                );
            }

            // Enregistrer uniquement les traitements
            // effectivement termines et persistants.

            if ($result['completed'] === true) {

                $this->markCompleted(
                    $fingerprint
                );
            }

            return [

                'processed' => true,

                'duplicate' => false,

                'busy' => false,

                'result' => $result,

            ];

        } finally {

            $lock->release();
        }
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' => true,

            'fingerprint_algorithm' => 'SHA256',

            'fingerprint_length' => 64,

            'lock_seconds' =>
                self::LOCK_SECONDS,

            'completed_retention_seconds' =>
                self::COMPLETED_RETENTION_SECONDS,

            'cache_store' => config(
                'payment-security.replay.cache_store',
                'database'
            ),

            'concurrent_processing_protection' => true,

            'completed_request_deduplication' => true,

            'failed_requests_marked_completed' => false,

            'shared_cache_required_in_production' => true,

            'financial_confirmation_performed' => false,

        ];
    }
}