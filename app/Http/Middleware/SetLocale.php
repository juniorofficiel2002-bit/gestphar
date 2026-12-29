<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    // ============================================
    // LANGUES DISPONIBLES
    // ============================================

    private const SUPPORTED_LOCALES = [
        'fr',
        'en',
    ];

    // ============================================
    // LANGUE PAR DEFAUT DE GESTPHAR
    // ============================================

    private const DEFAULT_LOCALE = 'fr';

    // ============================================
    // TRAITEMENT DE LA REQUETE
    // ============================================

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        // Déterminer la langue à utiliser.

        $locale = $this->resolveLocale($request);

        // Appliquer la langue à Laravel.

        App::setLocale($locale);

        // Mémoriser la langue pendant la navigation.

        if ($request->hasSession()) {

            $request->session()->put(
                'locale',
                $locale
            );

        }

        return $next($request);
    }

    // ============================================
    // RESOLUTION DE LA LANGUE
    // ============================================

    private function resolveLocale(
        Request $request
    ): string {

        // ========================================
        // 01. UTILISATEUR CONNECTE
        // ========================================

        $user = $request->user();

        if ($user !== null) {

            if ($this->isSupported($user->locale)) {

                return $user->locale;

            }

            return self::DEFAULT_LOCALE;
        }

        // ========================================
        // 02. PREFERENCE DU VISITEUR
        // ========================================

        if ($request->hasSession()) {

            $sessionLocale = $request
                ->session()
                ->get('locale');

            if ($this->isSupported($sessionLocale)) {

                return $sessionLocale;

            }

        }

        // ========================================
        // 03. FRANCAIS PAR DEFAUT
        // ========================================

        return self::DEFAULT_LOCALE;
    }

    // ============================================
    // VALIDATION DE LA LANGUE
    // ============================================

    private function isSupported(
        mixed $locale
    ): bool {

        return is_string($locale)

            && in_array(
                $locale,
                self::SUPPORTED_LOCALES,
                true
            );
    }
}