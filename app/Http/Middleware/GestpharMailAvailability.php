<?php

namespace App\Http\Middleware;

use App\Services\MailAvailabilityMessage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GestpharMailAvailability
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        if (config('gestphar-mail.enabled', false) === true) {
            return $next($request);
        }

        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $mailOnlyRoutes = [
            'password.email',
            'password.update',
            'verification.send',
            'recovery.send',
        ];

        $mailOnlyPaths = [
            'forgot-password',
            'reset-password',
            'email/verification-notification',
        ];

        if (
            in_array(
                $request->route()?->getName(),
                $mailOnlyRoutes,
                true
            )
            || in_array(
                $request->path(),
                $mailOnlyPaths,
                true
            )
        ) {
            return MailAvailabilityMessage::response($request);
        }

        return $next($request);
    }
}