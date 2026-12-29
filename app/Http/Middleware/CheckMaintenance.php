<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenance
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        if ($request->is('admin', 'admin/*')) {
            return $next($request);
        }

        if ($request->routeIs('locale.switch')) {
            return $next($request);
        }

        if (
            $request->routeIs('gp.idle')
            && $request->route('guard') === 'admin'
            && Auth::guard('admin')->check()
            && (bool) Auth::guard('admin')->user()->is_admin
        ) {
            return $next($request);
        }

        if (
            $request->routeIs(
                'livewire.upload-file',
                'livewire.preview-file'
            )
            && Auth::guard('admin')->check()
            && (bool) Auth::guard('admin')->user()->is_admin
            && !Auth::guard('web')->check()
        ) {
            return $next($request);
        }

        $maintenance = Setting::get(
            'maintenance_mode',
            'false'
        ) === 'true';

        if (!$maintenance) {
            return $next($request);
        }

        $locale = app()->getLocale() === 'en'
            ? 'en'
            : 'fr';

        $defaultMessage = $locale === 'en'
            ? 'GESTPHAR is currently undergoing maintenance. Please try again shortly.'
            : 'GESTPHAR est actuellement en maintenance. Veuillez reessayer dans quelques instants.';

        return response()->view(
            'maintenance',
            [
                'message' => Setting::localized(
                    'maintenance_message',
                    $defaultMessage,
                    $locale
                ),
                'locale' => $locale,
            ],
            503
        )->header('Cache-Control', 'private, no-store');
    }
}