<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ne pas bloquer le panneau d'administration.
        if ($request->is('admin', 'admin/*')) {
            return $next($request);
        }

        // Autoriser les administrateurs connectés.
        if ($request->user()?->is_admin) {
            return $next($request);
        }

        // Autoriser le changement de langue pendant la maintenance.
        if ($request->routeIs('locale.switch')) {
            return $next($request);
        }

        // Vérifier si le mode maintenance est activé.
        $maintenance = Setting::get(
            'maintenance_mode',
            'false'
        ) === 'true';

        if (!$maintenance) {
            return $next($request);
        }

        // Déterminer la langue actuelle.
        $locale = app()->getLocale() === 'en' ? 'en' : 'fr';

        // Message par défaut selon la langue.
        $defaultMessage = $locale === 'en'
            ? 'GESTPHAR is currently undergoing maintenance. Please try again shortly.'
            : 'GESTPHAR est actuellement en maintenance. Veuillez réessayer dans quelques instants.';

        // Récupérer le message personnalisé depuis Filament.
        $message = Setting::localized(
            'maintenance_message',
            $defaultMessage,
            $locale
        );

        // Afficher la page de maintenance.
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