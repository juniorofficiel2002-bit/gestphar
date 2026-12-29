<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        // ========================================
        // 1. AUTORISER LES ROUTES ADMIN
        // ========================================

        if ($request->is('admin', 'admin/*')) {
            return $next($request);
        }

        // ========================================
        // 2. IDENTIFIER L'ADMINISTRATEUR
        // ========================================

        $user = $request->user();

        try {
            $user = $user ?? Filament::auth()->user();
        } catch (\Throwable $e) {
            // Aucun panneau Filament actif.
        }

        if ($user && (bool) $user->is_admin) {
            return $next($request);
        }

        // ========================================
        // 3. AUTORISER LIVEWIRE DEPUIS ADMIN
        // ========================================

        if ($this->isAdminLivewireRequest($request)) {
            return $next($request);
        }

        // ========================================
        // 4. AUTORISER LE CHANGEMENT DE LANGUE
        // ========================================

        if ($request->routeIs('locale.switch')) {
            return $next($request);
        }

        // ========================================
        // 5. VÉRIFIER LA MAINTENANCE
        // ========================================

        $maintenance = Setting::get(
            'maintenance_mode',
            'false'
        ) === 'true';

        if (!$maintenance) {
            return $next($request);
        }

        // ========================================
        // 6. LANGUE
        // ========================================

        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        $defaultMessage = $locale === 'en'
            ? 'GESTPHAR is currently undergoing maintenance. Please try again shortly.'
            : 'GESTPHAR est actuellement en maintenance. Veuillez réessayer dans quelques instants.';

        $message = Setting::localized(
            'maintenance_message',
            $defaultMessage,
            $locale
        );

        // ========================================
        // 7. BLOQUER LES VISITEURS ET CLIENTS
        // ========================================

        return response()->view(
            'maintenance',
            [
                'message' => $message,
                'locale' => $locale,
            ],
            503
        );
    }

    /**
     * Autoriser uniquement les requêtes Livewire
     * provenant d'une page du panneau administratif.
     */
    private function isAdminLivewireRequest(
        Request $request
    ): bool {

        if (
            !$request->isMethod('POST')
            || !(
                $request->routeIs('default-livewire.update', 'livewire.update', '*livewire*.update')
                && $request->hasHeader('X-Livewire')
            )
        ) {
            return false;
        }

        $referer = $request->headers->get('referer');

        if (!is_string($referer) || $referer === '') {
            return false;
        }

        $refererHost = parse_url(
            $referer,
            PHP_URL_HOST
        );

        $refererPath = parse_url(
            $referer,
            PHP_URL_PATH
        );

        if (
            !$refererHost
            || !$refererPath
            || !hash_equals(
                strtolower($request->getHost()),
                strtolower($refererHost)
            )
        ) {
            return false;
        }

        $path = trim($refererPath, '/');

        return $path === 'admin'
            || Str::startsWith($path, 'admin/');
    }
}