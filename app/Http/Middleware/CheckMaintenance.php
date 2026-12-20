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
        $maintenance = Setting::get('maintenance_mode', 'false') === 'true';

        // Ne pas bloquer l'admin ni les utilisateurs admin
        if ($maintenance && !str_starts_with($request->path(), 'admin') && !$request->user()?->is_admin) {
            $message = Setting::get('maintenance_message', 'Le site est en maintenance.');
            return response()->view('maintenance', ['message' => $message], 503);
        }

        return $next($request);
    }
}