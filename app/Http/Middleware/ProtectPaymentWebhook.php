<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ProtectPaymentWebhook
{
    private const DECAY_SECONDS = 60;

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        if (!$request->isMethod('POST')) {

            return $this->reject(
                405,
                'METHOD_NOT_ALLOWED'
            );
        }

        if (
            app()->environment('production')
            && !$request->isSecure()
        ) {

            return $this->reject(
                403,
                'HTTPS_REQUIRED'
            );
        }

        // ========================================
        // LIMITES CENTRALISEES
        // ========================================

        $maximumBodyBytes = max(
            1,
            min(
                16384,
                (int) config(
                    'payment-security.webhook.maximum_body_bytes',
                    16384
                )
            )
        );

        $perIpLimit = max(
            1,
            min(
                120,
                (int) config(
                    'payment-security.rate_limits.webhook_per_ip_per_minute',
                    60
                )
            )
        );

        $globalLimit = max(
            1,
            min(
                1000,
                (int) config(
                    'payment-security.rate_limits.webhook_global_per_minute',
                    300
                )
            )
        );

        // ========================================
        // VERIFICATION DE LA TAILLE
        // ========================================

        $declaredLength = $request->header(
            'Content-Length'
        );

        if ($declaredLength !== null) {

            if (
                !ctype_digit($declaredLength)
                || (int) $declaredLength
                    > $maximumBodyBytes
            ) {

                return $this->reject(
                    413,
                    'INVALID_BODY_SIZE'
                );
            }
        }

        $length = strlen(
            $request->getContent()
        );

        if (
            $length === 0
            || $length > $maximumBodyBytes
        ) {

            return $this->reject(
                413,
                'INVALID_BODY_SIZE'
            );
        }

        // ========================================
        // LIMITATION DES REQUETES
        // ========================================

        try {

            $ip = $request->ip();

            if (
                !is_string($ip)
                || filter_var(
                    $ip,
                    FILTER_VALIDATE_IP
                ) === false
            ) {

                return $this->reject(
                    403,
                    'INVALID_REQUEST_SOURCE'
                );
            }

            $ipKey =
                'gestphar:payment:webhook:ip:'
                . hash('sha256', $ip);

            $globalKey =
                'gestphar:payment:webhook:global';

            // Protection individuelle.

            if (
                RateLimiter::tooManyAttempts(
                    $ipKey,
                    $perIpLimit
                )
            ) {

                return $this->rateLimited(
                    RateLimiter::availableIn(
                        $ipKey
                    )
                );
            }

            RateLimiter::hit(
                $ipKey,
                self::DECAY_SECONDS
            );

            // Protection globale.

            if (
                RateLimiter::tooManyAttempts(
                    $globalKey,
                    $globalLimit
                )
            ) {

                return $this->rateLimited(
                    RateLimiter::availableIn(
                        $globalKey
                    )
                );
            }

            RateLimiter::hit(
                $globalKey,
                self::DECAY_SECONDS
            );

        } catch (Throwable) {

            return $this->reject(
                503,
                'SECURITY_SERVICE_UNAVAILABLE'
            );
        }

        // ========================================
        // TRAITEMENT AUTORISE
        // ========================================

        $response = $next($request);

        return $this->secureResponse(
            $response
        );
    }

    // ============================================
    // EN-TETES DE SECURITE
    // ============================================

    private function secureResponse(
        Response $response
    ): Response {

        $response->headers->set(
            'Cache-Control',
            'private, no-store'
        );

        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->headers->set(
            'X-Robots-Tag',
            'noindex, nofollow, noarchive'
        );

        $response->headers->set(
            'Referrer-Policy',
            'no-referrer'
        );

        return $response;
    }

    // ============================================
    // REFUS SECURISE
    // ============================================

    private function reject(
        int $status,
        string $code
    ): Response {

        return $this->secureResponse(

            response()->json([
                'success' => false,
                'code' => $code,
            ], $status)

        );
    }

    // ============================================
    // LIMITE ATTEINTE
    // ============================================

    private function rateLimited(
        int $retryAfter
    ): Response {

        $response = $this->reject(
            429,
            'TOO_MANY_REQUESTS'
        );

        $response->headers->set(
            'Retry-After',
            (string) max(1, $retryAfter)
        );

        return $response;
    }
}