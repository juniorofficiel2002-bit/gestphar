<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LimitCredentialRequestSize
{
    private const MAX_BYTES = 16384;

    public function handle(Request $request, Closure $next): Response
    {
        $length = $request->header('Content-Length');
        if (($length !== null && (!ctype_digit($length) || (float) $length > self::MAX_BYTES))
            || strlen($request->getContent()) > self::MAX_BYTES) {
            return response()->json(['success' => false, 'error' => ['code' => 'REQUEST_TOO_LARGE']], 413)
                ->header('Cache-Control', 'private, no-store');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        return $response;
    }
}
