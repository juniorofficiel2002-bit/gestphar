<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrderAccess
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $isFrench = app()->getLocale() !== 'en';

        $reference = $request->route('reference');

        if (!is_string($reference) || blank($reference)) {
            abort(404);
        }

        // Rechercher la commande.
        $order = Order::where('reference', $reference)
            ->firstOrFail();

        $user = $request->user();

        $authorized = false;

        // ============================================
        // 1. ACCÈS ADMINISTRATEUR
        // ============================================

        if ($user && $user->is_admin) {
            $authorized = true;
        }

        // ============================================
        // 2. PROPRIÉTAIRE DE LA COMMANDE
        // ============================================

        if (
            !$authorized &&
            $user &&
            $order->user_id !== null &&
            (string) $order->user_id === (string) $user->id
        ) {
            $authorized = true;
        }

        // ============================================
        // 3. LIEN SIGNÉ TEMPORAIRE
        // ============================================

        if (!$authorized && $request->hasValidSignature()) {

            $expiresAt = (int) $request->query('expires', 0);

            if ($expiresAt > now()->timestamp) {

                // Autorisation limitée à cette commande
                // et à la durée restante du lien signé.

                $request->session()->put(
                    'authorized_orders.' . $order->id,
                    min(
                        $expiresAt,
                        now()->addMinutes(30)->timestamp
                    )
                );

                $authorized = true;
            }
        }

        // ============================================
        // 4. AUTORISATION TEMPORAIRE EN SESSION
        // ============================================

        if (!$authorized) {

            $sessionKey = 'authorized_orders.' . $order->id;

            $authorizedUntil = (int) $request->session()
                ->get($sessionKey, 0);

            if ($authorizedUntil > now()->timestamp) {

                $authorized = true;

            } else {

                $request->session()->forget($sessionKey);

            }
        }

        // ============================================
        // 5. REFUSER LES ACCÈS NON AUTORISÉS
        // ============================================

        if (!$authorized) {

            abort(
                403,
                $isFrench
                    ? 'Vous n’êtes pas autorisé à accéder à cette commande. Utilisez votre lien personnel ou contactez le support.'
                    : 'You are not authorized to access this order. Use your personal link or contact support.'
            );
        }

        // Mettre la commande autorisée à disposition
        // des contrôleurs.

        $request->attributes->set(
            'authorizedOrder',
            $order
        );

        $response = $next($request);

        // ============================================
        // 6. PROTECTION DES DONNÉES SENSIBLES
        // ============================================

        $response->headers->set(
            'Cache-Control',
            'private, no-store, no-cache, must-revalidate, max-age=0'
        );

        $response->headers->set(
            'Pragma',
            'no-cache'
        );

        $response->headers->set(
            'Referrer-Policy',
            'no-referrer'
        );

        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->headers->set(
            'X-Robots-Tag',
            'noindex, nofollow, noarchive'
        );

        return $response;
    }
}