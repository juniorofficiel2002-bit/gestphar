<?php

namespace App\Http\Middleware;

use App\Services\PaymentWebhookReplayService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PreventPaymentWebhookReplay
{
    public function __construct(
        private readonly PaymentWebhookReplayService $replay
    ) {
    }

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        if (
            $request->attributes->get(
                'payment_webhook_authenticated'
            ) !== true
        ) {

            return $this->reject(
                401,
                'WEBHOOK_AUTHENTICATION_REQUIRED'
            );
        }

        $fingerprint = $request->attributes->get(
            'payment_webhook_fingerprint'
        );

        if (!$this->replay->validFingerprint(
            $fingerprint
        )) {

            return $this->reject(
                400,
                'WEBHOOK_INVALID_FINGERPRINT'
            );
        }

        try {

            $lock = $this->replay->acquire(
                $fingerprint
            );

        } catch (Throwable) {

            return $this->reject(
                503,
                'WEBHOOK_SECURITY_UNAVAILABLE'
            );
        }

        if ($lock === null) {

            $response = $this->reject(
                503,
                'WEBHOOK_PROCESSING_BUSY'
            );

            $response->headers->set(
                'Retry-After',
                '10'
            );

            return $response;
        }

        try {

            if ($this->replay->isCompleted(
                $fingerprint
            )) {

                return response()->json([

                    'success' => true,

                    'code' => 'WEBHOOK_ALREADY_PROCESSED',

                ], 200, [

                    'Cache-Control' => 'private, no-store',

                ]);
            }

            $response = $next($request);

            // Un code HTTP 200 ne constitue pas
            // une preuve de confirmation financiere.
            //
            // Le controleur doit explicitement signaler
            // que le traitement a ete enregistre.

            if (

                $response->isSuccessful()

                && $request->attributes->get(
                    'payment_webhook_processing_completed'
                ) === true

            ) {

                $this->replay->markCompleted(
                    $fingerprint
                );
            }

            return $response;

        } catch (Throwable) {

            return $this->reject(
                503,
                'WEBHOOK_PROCESSING_UNAVAILABLE'
            );

        } finally {

            try {

                $lock->release();

            } catch (Throwable) {

                // Le verrou expirera automatiquement.
                // Ne pas exposer les informations du cache.

            }
        }
    }

    private function reject(
        int $status,
        string $code
    ): Response {

        return response()->json([

            'success' => false,

            'code' => $code,

        ], $status, [

            'Cache-Control' => 'private, no-store',

            'X-Content-Type-Options' => 'nosniff',

            'Referrer-Policy' => 'no-referrer',

        ]);
    }
}