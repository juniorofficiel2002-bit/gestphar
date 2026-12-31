<?php

namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MailAvailabilityMessage
{
    public static function title(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return str_starts_with(strtolower($locale), 'en')
            ? 'Email service temporarily unavailable'
            : 'Service e-mail temporairement indisponible';
    }

    public static function message(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return str_starts_with(strtolower($locale), 'en')
            ? 'The email service has not been configured yet. Please try again later or contact GESTPHAR support.'
            : 'Le service d’envoi d’e-mails n’est pas encore configuré. Veuillez réessayer ultérieurement ou contacter l’assistance GESTPHAR.';
    }

    public static function payload(): array
    {
        return [
            'success' => false,
            'code' => 'MAIL_SERVICE_UNAVAILABLE',
            'title' => self::title(),
            'message' => self::message(),
        ];
    }

    public static function response(Request $request): Response
    {
        $headers = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        if ($request->expectsJson()) {
            return response()->json(
                self::payload(),
                503,
                $headers
            );
        }

        return response()->view(
            'errors.mail-unavailable',
            [],
            503,
            $headers
        );
    }
}
