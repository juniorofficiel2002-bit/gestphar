<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // Langues disponibles sur GESTPHAR
        $supportedLocales = ['fr', 'en'];

        // Langue par défaut
        $defaultLocale = config('app.locale', 'fr');

        if (!in_array($defaultLocale, $supportedLocales, true)) {
            $defaultLocale = 'fr';
        }

        // Préférence de l'utilisateur connecté
        $userLocale = $request->user()?->locale;

        // Langue sélectionnée pendant la navigation
        $sessionLocale = $request->session()->get('locale');

        // Déterminer la langue à utiliser
        if (in_array($userLocale, $supportedLocales, true)) {

            $locale = $userLocale;

        } elseif (in_array($sessionLocale, $supportedLocales, true)) {

            $locale = $sessionLocale;

        } else {

            $locale = $defaultLocale;

        }

        // Appliquer la langue à Laravel
        App::setLocale($locale);

        // Conserver la langue pendant la navigation
        $request->session()->put('locale', $locale);

        return $next($request);
    }
}