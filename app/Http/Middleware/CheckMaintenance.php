<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        // Toujours autoriser les routes administratives.
        if ($request->is('admin', 'admin/*')) {
            return $next($request);
        }

        // Identifier l'utilisateur authentifié par Filament.
        $filamentUser = null;

        try {
            $filamentUser = Filament::auth()->user();
        } catch (\Throwable $e) {
            // Aucun panneau Filament actif pour cette requête.
        }

        // Vérifier également l'authentification Laravel classique.
        $user = $filamentUser ?? $request->user();

        // Autoriser les administrateurs authentifiés.
        if ($user && (bool) $user->is_admin) {
            return $next($request);
        }

        // Autoriser le changement de langue.
        if ($request->routeIs('locale.switch')) {
            return $next($request);
        }

        // Vérifier le mode maintenance.
        $maintenance = Setting::get(
            'maintenance_mode',
            'false'
        ) === 'true';

        if (!$maintenance) {
            return $next($request);
        }

        // Langue actuelle.
        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        // Messages par défaut.
        $defaultMessage = $locale === 'en'
            ? 'GESTPHAR is currently undergoing maintenance. Please try again shortly.'
            : 'GESTPHAR est actuellement en maintenance. Veuillez réessayer dans quelques instants.';

        // Message personnalisé.
        $message = Setting::localized(
            'maintenance_message',
            $defaultMessage,
            $locale
        );

        // Bloquer les visiteurs et les clients.
        return response()->view(
            'maintenance',
            [
                'message' => $message,
                'locale' => $locale,
            ],
            503
        );
    }
}