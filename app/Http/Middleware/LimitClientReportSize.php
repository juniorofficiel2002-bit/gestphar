<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LimitClientReportSize
{
    public function __construct(
        private readonly SettingsService $settings
    ) {
    }

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        // ============================================
        // CONFIGURATION DE LA TAILLE MAXIMALE
        // ============================================

        try {

            $maxKilobytes = max(
                1,
                min(
                    256,
                    $this->settings->integer(
                        'desktop_report_max_size_kb',
                        16
                    )
                )
            );

        } catch (Throwable $exception) {

            return $this->reject(
                'REPORT_SERVICE_UNAVAILABLE',
                503
            );
        }

        $maxBytes = $maxKilobytes * 1024;

        // ============================================
        // VERIFICATION DU TYPE DE CONTENU
        // ============================================

        if (!$request->isJson()) {

            return $this->reject(
                'UNSUPPORTED_CONTENT_TYPE',
                415
            );
        }

        // ============================================
        // VERIFICATION DE LA TAILLE DECLAREE
        // ============================================

        $contentLength = $request->header(
            'Content-Length'
        );

        if (
            is_string($contentLength)
            && ctype_digit($contentLength)
            && (int) $contentLength > $maxBytes
        ) {

            return $this->reject(
                'REPORT_TOO_LARGE',
                413,
                $maxKilobytes
            );
        }

        // ============================================
        // VERIFICATION DE LA TAILLE REELLE
        // ============================================

        if (
            strlen($request->getContent()) > $maxBytes
        ) {

            return $this->reject(
                'REPORT_TOO_LARGE',
                413,
                $maxKilobytes
            );
        }

        // ============================================
        // VERIFICATION DU FORMAT JSON
        // ============================================

        try {

            $payload = json_decode(
                $request->getContent(),
                false,
                32,
                JSON_THROW_ON_ERROR
            );

            if (!is_object($payload)) {

                return $this->reject(
                    'INVALID_JSON_PAYLOAD',
                    400
                );
            }

        } catch (\JsonException) {

            return $this->reject(
                'INVALID_JSON_PAYLOAD',
                400
            );
        }

        return $next($request);
    }

    // ============================================
    // REPONSES SECURISEES
    // ============================================

    private function reject(
        string $code,
        int $status,
        ?int $maxKilobytes = null
    ): Response {

        $error = [
            'code' => $code,
        ];

        if ($maxKilobytes !== null) {

            $error['max_size_kb'] = $maxKilobytes;
        }

        return response()->json([

            'success' => false,

            'error' => $error,

        ], $status)

            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }
}