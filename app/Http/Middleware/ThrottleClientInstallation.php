<?php

namespace App\Http\Middleware;

use App\Models\ClientInstallation;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleClientInstallation
{
    public function __construct(
        private readonly SettingsService $settings
    ) {
    }

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $installation = $request->attributes->get(
            'client_installation'
        );

        abort_unless(
            $installation instanceof ClientInstallation,
            401
        );

        // Limite configurable depuis l'administration.

        $maxAttempts = max(
            1,
            min(
                600,
                $this->settings->integer(
                    'desktop_report_rate_limit',
                    30
                )
            )
        );

        $decaySeconds = max(
            1,
            min(
                3600,
                $this->settings->integer(
                    'desktop_report_rate_window_seconds',
                    60
                )
            )
        );

        // Limitation propre a chaque installation.

        $key = 'gestphar:desktop:reports:'
            . $installation->id;

        $allowed = RateLimiter::attempt(
            $key,
            $maxAttempts,
            fn () => true,
            $decaySeconds
        );

        if (!$allowed) {

            $retryAfter = RateLimiter::availableIn(
                $key
            );

            return response()->json([

                'success' => false,

                'error' => [
                    'code' => 'RATE_LIMIT_EXCEEDED',
                    'message' =>
                        'Too many technical reports.',
                ],

                'retry_after' => $retryAfter,

            ], 429)

                ->header(
                    'Retry-After',
                    (string) $retryAfter
                )

                ->header(
                    'Cache-Control',
                    'no-store, private'
                );
        }

        $response = $next($request);

        $response->headers->set(
            'X-RateLimit-Limit',
            (string) $maxAttempts
        );

        $response->headers->set(
            'X-RateLimit-Remaining',
            (string) RateLimiter::remaining(
                $key,
                $maxAttempts
            )
        );

        return $response;
    }
}