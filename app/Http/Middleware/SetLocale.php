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
        // 1. Si l'utilisateur est connecté, on utilise sa préférence
        if ($request->user() && $request->user()->locale) {
            App::setLocale($request->user()->locale);
        }
        // 2. Sinon, on regarde si une langue a été choisie en session (invités)
        elseif ($request->session()->has('locale')) {
            App::setLocale($request->session()->get('locale'));
        }
        // 3. Sinon, langue par défaut
        else {
            App::setLocale(config('app.locale'));
        }

        return $next($request);
    }
}