<?php

namespace App\Http\Middleware;

use App\Services\ClientAuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticateClientInstallation
{
    public function __construct(
        private readonly ClientAuthenticationService $authentication
    ) {
    }

    /**
     * Authentifier une installation GESTPHAR.
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        // ============================================
        // DISPONIBILITE DU SERVICE
        // ============================================

        try {

            if (!$this->authentication->isEnabled()) {

                return $this->reject(
                    $request,
                    'MONITORING_DISABLED',
                    'Le service de supervision est désactivé.',
                    'The monitoring service is disabled.',
                    503
                );

            }

            // ========================================
            // IDENTIFIANTS DE L'INSTALLATION
            // ========================================

            $reference = $request->header(
                'X-Installation-Reference'
            );

            $token = $request->bearerToken();

            if (
                !is_string($reference)
                || !is_string($token)
                || blank($reference)
                || blank($token)
            ) {

                return $this->reject(
                    $request,
                    'AUTHENTICATION_REQUIRED',
                    'Authentification de l’installation requise.',
                    'Installation authentication required.',
                    401
                );

            }

            // ========================================
            // VERIFICATION DES IDENTIFIANTS
            // ========================================

            $installation = $this->authentication
                ->authenticate(
                    trim($reference),
                    $token
                );

            if (!$installation) {

                return $this->reject(
                    $request,
                    'INSTALLATION_UNAUTHORIZED',
                    'Installation non autorisée.',
                    'Unauthorized installation.',
                    401
                );

            }

            // ========================================
            // CONTEXTE AUTHENTIFIE
            // ========================================

            $request->attributes->set(
                'client_installation',
                $installation
            );

        } catch (Throwable $exception) {

            // Ne jamais enregistrer les jetons
            // ou les identifiants confidentiels.

            error_log(
                '[GESTPHAR] Installation authentication failed: '
                . get_class($exception)
            );

            return $this->reject(
                $request,
                'AUTHENTICATION_UNAVAILABLE',
                'Le service d’authentification est temporairement indisponible.',
                'The authentication service is temporarily unavailable.',
                503
            );

        }

        // ============================================
        // TRANSMISSION AU CONTROLEUR
        // ============================================

        $response = $next($request);

        $response->headers->set(
            'Cache-Control',
            'no-store, private'
        );

        return $response;
    }

    /**
     * Retourner une réponse JSON sécurisée.
     */
    private function reject(
        Request $request,
        string $code,
        string $messageFr,
        string $messageEn,
        int $status
    ): Response {

        $locale = $request->getPreferredLanguage([
            'fr',
            'en',
        ]) ?? 'fr';

        $response = response()->json([

            'success' => false,

            'error' => [

                'code' => $code,

                'message' => $locale === 'en'
                    ? $messageEn
                    : $messageFr,

            ],

        ], $status);

        $response->headers->set(
            'Cache-Control',
            'no-store, private'
        );

        if ($status === 401) {

            $response->headers->set(
                'WWW-Authenticate',
                'Bearer'
            );

        }

        return $response;
    }
}