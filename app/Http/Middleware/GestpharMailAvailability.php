<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class GestpharMailAvailability {
    public function handle(Request $request, Closure $next) {
        if (config('gestphar-mail.enabled', false) !== true && $request->isMethod('POST') && $request->routeIs('password.email')) {
            return app(\App\Http\Controllers\RecoveryAssistanceController::class)($request);
        }
        if (config('gestphar-mail.enabled', false) !== true && $request->isMethod('POST') && $request->routeIs('password.email', 'verification.send', 'recovery.send')) {
            $message = app()->getLocale() === 'en' ? 'This service is not yet available. Please try again later.' : 'Ce service reste à implémenter. Il sera disponible ultérieurement.';
            if ($request->expectsJson()) return response()->json(['message' => $message], 503);
            if ($request->routeIs('verification.send')) return back()->with('gestphar_mail_unavailable', $message);
            return back()->withErrors(['email' => $message]);
        }
        return $next($request);
    }
}
