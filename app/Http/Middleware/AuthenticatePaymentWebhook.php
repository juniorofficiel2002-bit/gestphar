<?php

namespace App\Http\Middleware;

use App\Services\PaymentWebhookSecurityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticatePaymentWebhook
{
    public function __construct(
        private readonly PaymentWebhookSecurityService $security
    ) {
    }

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        try {

            $headerName = config(
                'payment-security.webhook.signature_header'
            );

            // Ne jamais deviner le nom de l'en-tete
            // utilise par le prestataire.

            if (
                !is_string($headerName)
                || !preg_match(
                    '/\A[A-Za-z0-9-]{1,100}\z/',
                    $headerName
                )
            ) {

                return $this->reject(
                    503,
                    'WEBHOOK_CONFIGURATION_UNAVAILABLE'
                );
            }

            $signatures = $request->headers->all(
                $headerName
            );

            if (count($signatures) !== 1) {

                return $this->reject(
                    401,
                    'WEBHOOK_AUTHENTICATION_FAILED'
                );
            }

            $validation = $this->security->validate(
                $request,
                $signatures[0]
            );

            if (!$validation['valid']) {

                return $this->reject(
                    $validation['http_status'],
                    $validation['code']
                );
            }

            $fingerprint = $this->security->fingerprint(
                $request->getContent()
            );

            if ($fingerprint === null) {

                return $this->reject(
                    400,
                    'WEBHOOK_INVALID_REQUEST'
                );
            }

            // Donnees authentifiees disponibles
            // uniquement dans le traitement interne.

            $request->attributes->set(
                'payment_webhook_authenticated',
                true
            );

            $request->attributes->set(
                'payment_webhook_payload',
                $validation['payload']
            );

            $request->attributes->set(
                'payment_webhook_fingerprint',
                $fingerprint
            );

        } catch (Throwable) {

            return $this->reject(
                503,
                'WEBHOOK_SECURITY_UNAVAILABLE'
            );
        }

        return $next($request);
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

            'X-Robots-Tag' => 'noindex, nofollow, noarchive',

        ]);
    }
}