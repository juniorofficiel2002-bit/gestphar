<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    // ============================================
    // RECEPTION SECURISEE SIMPLYPAYE
    // ============================================

    public function handle(
        Request $request
    ): JsonResponse {

        // ========================================
        // 1. AUTHENTIFICATION OBLIGATOIRE
        // ========================================

        if (
            $request->attributes->get(
                'payment_webhook_authenticated'
            ) !== true
        ) {

            return $this->respond(
                401,
                'WEBHOOK_AUTHENTICATION_REQUIRED'
            );
        }

        // ========================================
        // 2. RECUPERATION DU CONTENU AUTHENTIFIE
        // ========================================

        $payload = $request->attributes->get(
            'payment_webhook_payload'
        );

        if (
            !is_array($payload)
            || empty($payload)
        ) {

            return $this->respond(
                400,
                'WEBHOOK_INVALID_PAYLOAD'
            );
        }

        // ========================================
        // 3. VERIFICATION DE L'EMPREINTE
        // ========================================

        $fingerprint = $request->attributes->get(
            'payment_webhook_fingerprint'
        );

        if (
            !is_string($fingerprint)

            || preg_match(
                '/\A[a-f0-9]{64}\z/',
                $fingerprint
            ) !== 1
        ) {

            return $this->respond(
                400,
                'WEBHOOK_INVALID_FINGERPRINT'
            );
        }

        // ========================================
        // 4. INTERRUPTEUR DE SECURITE FINANCIERE
        // ========================================

        if (
            config(
                'payment-security.verification.automatic_confirmation_enabled',
                false
            ) !== true
        ) {

            return $this->respond(
                503,
                'PAYMENT_VERIFICATION_DISABLED'
            );
        }

        // ========================================
        // 5. SEPARATION SANDBOX ET PRODUCTION
        // ========================================

        if (

            !app()->environment('production')

            || config('services.simplypaye.mode')
                !== 'production'

        ) {

            return $this->respond(
                503,
                'COMMERCIAL_CONFIRMATION_UNAVAILABLE'
            );
        }

        // ========================================
        // 6. VERIFICATION FINANCIERE INDEPENDANTE
        // ========================================

        /*
         * La confirmation automatique reste bloquee
         * jusqu'a validation du contrat API SimplyPaye.
         *
         * Aucun statut transmis par le webhook
         * ne constitue a lui seul une preuve
         * d'encaissement.
         *
         * Aucune modification de commande.
         * Aucune generation de licence.
         * Aucun point de fidelite.
         * Aucun envoi d'email.
         */

        // The authenticated payload is only a lookup hint, never proof of payment.
        $reference = $payload['reference'] ?? null;
        if (!is_string($reference) || strlen($reference) > 255 || trim($reference) === '') {
            return $this->respond(400, 'WEBHOOK_REFERENCE_REQUIRED');
        }
        try {
            $result = app(\App\Services\PaymentWebhookReplayService::class)->process(
                $fingerprint,
                function () use ($reference): array {
                    $orders = \App\Models\Order::query()->where('reference', $reference)->limit(2)->get();
                    if ($orders->count() !== 1) {
                        return ['completed' => false];
                    }
                    $order = $orders->first();
                    $attempts = $order->paymentAttempts()->where('provider_order_number', $order->simplypaye_order_number)->whereNotNull('provider_order_number')->limit(2)->get();
                    if ($attempts->count() !== 1) {
                        return ['completed' => false];
                    }
                    app(\App\Services\PaymentConfirmationService::class)->confirmAutomatically($order, $attempts->first());
                    return ['completed' => true];
                }
            );
            if (($result['duplicate'] ?? false) === true || ($result['result']['completed'] ?? false) === true) {
                return response()->json(['success' => true], 200, ['Cache-Control' => 'private, no-store']);
            }
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('GESTPHAR webhook reconciliation incomplete', ['exception' => get_class($exception)]);
        }
        return $this->respond(503, 'PROVIDER_VERIFICATION_REQUIRED');
    }

    // ============================================
    // REPONSES HTTP SECURISEES
    // ============================================

    private function respond(
        int $status,
        string $code
    ): JsonResponse {

        $response = response()->json([

            'success' => false,

            'code' => $code,

        ], $status, [

            'Cache-Control' =>
                'private, no-store',

            'X-Content-Type-Options' =>
                'nosniff',

            'Referrer-Policy' =>
                'no-referrer',

            'X-Robots-Tag' =>
                'noindex, nofollow, noarchive',

        ]);

        if ($status === 503) {

            $response->headers->set(
                'Retry-After',
                '300'
            );
        }

        return $response;
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public static function configurationStatus(): array
    {
        return [

            'controller' =>
                self::class,

            'authentication_required' =>
                true,

            'authenticated_payload_required' =>
                true,

            'fingerprint_required' =>
                true,

            'production_environment_required' =>
                true,

            'production_payment_mode_required' =>
                true,

            'independent_provider_verification_required' =>
                true,

            'automatic_confirmation_available' =>
                false,

            'direct_order_status_update' =>
                false,

            'direct_license_generation' =>
                false,

            'direct_loyalty_reward' =>
                false,

            'direct_email_sending' =>
                false,

            'raw_payload_logging' =>
                false,

        ];
    }
}