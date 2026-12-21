<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\PromotionRedemption;
use App\Models\Setting;
use App\Services\LicenseGeneratorService;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WebhookController extends Controller
{
    // ============================================
    // TRAITEMENT DU WEBHOOK SIMPLYPAYE
    // ============================================

    public function handle(
        Request $request,
        LicenseGeneratorService $licenseService,
        LoyaltyService $loyaltyService
    ): JsonResponse {

        // ========================================
        // 1. CONFIGURATION DE SÉCURITÉ
        // ========================================

        $secret = config(
            'services.simplypaye.webhook_secret'
        );

        if (!is_string($secret) || trim($secret) === '') {

            Log::critical(
                'SimplyPaye webhook secret is missing'
            );

            return response()->json([
                'message' => 'Service unavailable',
            ], 503);
        }

        // ========================================
        // 2. LIMITATION DE LA TAILLE DU WEBHOOK
        // ========================================

        $rawPayload = $request->getContent();

        if (
            $rawPayload === ''
            || strlen($rawPayload) > 65536
        ) {

            return response()->json([
                'message' => 'Invalid payload size',
            ], 413);
        }

        // ========================================
        // 3. VÉRIFICATION OBLIGATOIRE DE LA SIGNATURE
        // ========================================

        $signature = $request->header(
            'X-SimplyPaye-Signature'
        );

        $expectedSignature = 'sha256=' . hash_hmac(
            'sha256',
            $rawPayload,
            $secret
        );

        if (
            !is_string($signature)
            || !hash_equals(
                $expectedSignature,
                $signature
            )
        ) {

            Log::warning(
                'SimplyPaye webhook signature rejected',
                [
                    'ip_address' => $request->ip(),
                ]
            );

            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        // ========================================
        // 4. VALIDATION DU CONTENU JSON
        // ========================================

        try {

            $payload = json_decode(
                $rawPayload,
                true,
                32,
                JSON_THROW_ON_ERROR
            );

        } catch (\JsonException $e) {

            return response()->json([
                'message' => 'Invalid JSON',
            ], 400);
        }

        if (
            !is_array($payload)
            || !is_array($payload['data'] ?? null)
        ) {

            return response()->json([
                'message' => 'Invalid payload',
            ], 422);
        }

        $data = $payload['data'];

        $event = $payload['event'] ?? null;

        $status = $data['status'] ?? null;

        $reference = $data['reference'] ?? null;

        // ========================================
        // 5. VALIDATION DE LA RÉFÉRENCE
        // ========================================

        if (
            !is_string($reference)
            || strlen($reference) > 100
            || !preg_match(
                '/^[A-Za-z0-9_-]+$/D',
                $reference
            )
        ) {

            return response()->json([
                'message' => 'Invalid reference',
            ], 422);
        }

        // ========================================
        // 6. VALIDATION DU STATUT
        // ========================================

        if (!is_string($status)) {

            return response()->json([
                'message' => 'Invalid payment status',
            ], 422);
        }

        $status = strtolower(trim($status));

        $isSuccessful = in_array(
            $status,
            ['success', 'paid'],
            true
        );

        $isFailed = $status === 'failed';

        if (
            ($event === 'payment.success' && !$isSuccessful)
            || ($event === 'payment.failed' && !$isFailed)
        ) {

            Log::warning(
                'SimplyPaye inconsistent payment status',
                [
                    'reference' => $reference,
                ]
            );

            return response()->json([
                'message' => 'Inconsistent payment status',
            ], 422);
        }

        if (!$isSuccessful && !$isFailed) {

            return response()->json([
                'received' => true,
                'status' => 'ignored',
            ]);
        }

        // ========================================
        // 7. VALIDATION DU MONTANT ET DE LA DEVISE
        // ========================================

        $receivedAmount = null;

        $receivedCurrency = null;

        if ($isSuccessful) {

            $receivedAmount = $this->normalizeAmount(
                $data['amount'] ?? null
            );

            $currency = $data['currency'] ?? null;

            $receivedCurrency = is_string($currency)
                ? strtoupper(trim($currency))
                : null;

            if (
                $receivedAmount === null
                || !in_array(
                    $receivedCurrency,
                    ['CDF', 'USD'],
                    true
                )
            ) {

                Log::warning(
                    'SimplyPaye missing payment verification data',
                    [
                        'reference' => $reference,
                    ]
                );

                return response()->json([
                    'message' => 'Invalid payment details',
                ], 422);
            }
        }

        // ========================================
        // 8. RÉFÉRENCE DE TRANSACTION SIMPLYPAYE
        // ========================================

        $receivedOrderNumber = $data['orderNumber'] ?? null;

        if ($receivedOrderNumber !== null) {

            if (
                !is_string($receivedOrderNumber)
                && !is_int($receivedOrderNumber)
            ) {

                return response()->json([
                    'message' => 'Invalid transaction identifier',
                ], 422);
            }

            $receivedOrderNumber = trim(
                (string) $receivedOrderNumber
            );

            if (
                $receivedOrderNumber === ''
                || strlen($receivedOrderNumber) > 255
            ) {

                return response()->json([
                    'message' => 'Invalid transaction identifier',
                ], 422);
            }
        }

        // ========================================
        // 9. TRAITEMENT TRANSACTIONNEL
        // ========================================

        try {

            $result = DB::transaction(
                function () use (
                    $reference,
                    $receivedAmount,
                    $receivedCurrency,
                    $receivedOrderNumber,
                    $isSuccessful,
                    $isFailed,
                    $licenseService
                ) {

                    $order = Order::where(
                        'reference',
                        $reference
                    )
                        ->lockForUpdate()
                        ->first();

                    if (!$order) {

                        return [
                            'status' => 'not_found',
                        ];
                    }

                    // ============================
                    // COMMANDE BLOQUÉE
                    // ============================

                    if ($order->status === 'blocked') {

                        Log::warning(
                            'SimplyPaye blocked order requires review',
                            [
                                'reference' => $reference,
                            ]
                        );

                        return [
                            'status' => 'blocked',
                        ];
                    }

                    // ============================
                    // VÉRIFICATION DE LA TRANSACTION
                    // ============================

                    if (
                        $receivedOrderNumber !== null
                        && filled($order->simplypaye_order_number)
                        && !hash_equals(
                            (string) $order->simplypaye_order_number,
                            $receivedOrderNumber
                        )
                    ) {

                        Log::warning(
                            'SimplyPaye transaction identifier mismatch',
                            [
                                'reference' => $reference,
                            ]
                        );

                        return [
                            'status' => 'transaction_mismatch',
                        ];
                    }

                    // ============================
                    // PAIEMENT CONFIRMÉ
                    // ============================

                    if ($isSuccessful) {

                        $expectedAmount =
                            $this->normalizeAmount(
                                $order->amount
                            );

                        if (
                            $expectedAmount === null
                            || $receivedAmount !== $expectedAmount
                            || $receivedCurrency !== $order->currency
                        ) {

                            Log::warning(
                                'SimplyPaye payment mismatch',
                                [
                                    'reference' => $reference,
                                    'expected_amount' => $order->amount,
                                    'received_amount' => $receivedAmount,
                                    'expected_currency' => $order->currency,
                                    'received_currency' => $receivedCurrency,
                                ]
                            );

                            return [
                                'status' => 'payment_mismatch',
                            ];
                        }

                        // ========================
                        // PROTECTION DES DOUBLONS
                        // ========================

                        if ($order->isPaid()) {

                            if (!$order->license()->exists()) {

                                $licenseService->createForOrder(
                                    $order->fresh()
                                );
                            }

                            return [
                                'status' => 'already_processed',
                                'order_id' => $order->id,
                            ];
                        }

                        // ========================
                        // STATUT AUTORISÉ
                        // ========================

                        if ($order->status !== 'pending') {

                            return [
                                'status' => 'requires_review',
                            ];
                        }

                        // ========================
                        // VÉRIFICATION DE LA PROMOTION
                        // ========================

                        $redemption = null;

                        if (
                            $order->promotion_code_id !== null
                            || $order->hasPromotion()
                            || (float) $order->discount_amount > 0
                        ) {

                            $redemption = PromotionRedemption::where(
                                'order_id',
                                $order->id
                            )
                                ->lockForUpdate()
                                ->first();

                            if (
                                !$redemption
                                || !$this->validatePromotion(
                                    $order,
                                    $redemption
                                )
                            ) {

                                Log::warning(
                                    'GESTPHAR promotion reservation mismatch',
                                    [
                                        'order_id' => $order->id,
                                    ]
                                );

                                return [
                                    'status' => 'promotion_requires_review',
                                ];
                            }
                        }

                        // ========================
                        // CONFIRMATION DE LA COMMANDE
                        // ========================

                        $updates = [
                            'status' => 'paid',
                        ];

                        if (
                            $receivedOrderNumber !== null
                            && blank($order->simplypaye_order_number)
                        ) {

                            $updates['simplypaye_order_number'] =
                                $receivedOrderNumber;
                        }

                        $order->update($updates);

                        // ========================
                        // GÉNÉRATION UNIQUE DE LICENCE
                        // ========================

                        $licenseService->createForOrder(
                            $order->fresh()
                        );

                        if (!$order->license()->exists()) {

                            throw new \RuntimeException(
                                'License generation failed'
                            );
                        }

                        // ========================
                        // CONFIRMATION DE LA PROMOTION
                        // ========================

                        if ($redemption) {

                            $updated = PromotionRedemption::whereKey(
                                $redemption->id
                            )
                                ->where(
                                    'status',
                                    PromotionRedemption::RESERVED
                                )
                                ->update([

                                    'status' =>
                                        PromotionRedemption::REDEEMED,

                                    'redeemed_at' => now(),

                                    'released_at' => null,

                                ]);

                            if ($updated !== 1) {

                                throw new \RuntimeException(
                                    'Promotion confirmation failed'
                                );
                            }

                            Log::info(
                                'GESTPHAR promotion redeemed',
                                [
                                    'order_id' => $order->id,
                                    'promotion_code_id' =>
                                        $redemption->promotion_code_id,
                                ]
                            );
                        }

                        return [
                            'status' => 'paid',
                            'order_id' => $order->id,
                        ];
                    }

                    // ============================
                    // PAIEMENT ÉCHOUÉ
                    // ============================

                    if ($isFailed) {

                        // Ne jamais annuler une commande
                        // dont le paiement est confirmé.

                        if ($order->isPaid()) {

                            return [
                                'status' => 'already_processed',
                                'order_id' => $order->id,
                            ];
                        }

                        if ($order->status === 'failed') {

                            return [
                                'status' => 'failed',
                            ];
                        }

                        if ($order->status !== 'pending') {

                            return [
                                'status' => 'requires_review',
                            ];
                        }

                        // Les réservations promotionnelles
                        // sont conservées tant que le caractère
                        // définitif de l'échec n'est pas vérifié.

                        if (
                            $order->promotion_code_id !== null
                            || $order->hasPromotion()
                        ) {

                            Log::warning(
                                'GESTPHAR promotional payment requires reconciliation',
                                [
                                    'order_id' => $order->id,
                                ]
                            );

                            return [
                                'status' => 'requires_review',
                            ];
                        }

                        $order->update([
                            'status' => 'failed',
                        ]);

                        return [
                            'status' => 'failed',
                        ];
                    }

                    return [
                        'status' => 'ignored',
                    ];

                },
                3
            );

        } catch (\Throwable $e) {

            Log::error(
                'SimplyPaye webhook processing failed',
                [
                    'reference' => $reference,
                    'exception' => get_class($e),
                ]
            );

            return response()->json([
                'message' => 'Processing failed',
            ], 500);
        }

        // ========================================
        // 10. TRAITEMENT DU RÉSULTAT
        // ========================================

        switch ($result['status']) {

            case 'not_found':

                return response()->json([
                    'message' => 'Order not found',
                ], 404);

            case 'payment_mismatch':

                return response()->json([
                    'message' => 'Payment details mismatch',
                ], 422);

            case 'transaction_mismatch':

                return response()->json([
                    'message' => 'Transaction identifier mismatch',
                ], 422);

            case 'blocked':

            case 'requires_review':

            case 'promotion_requires_review':

                Log::warning(
                    'SimplyPaye payment requires manual review',
                    [
                        'reference' => $reference,
                        'status' => $result['status'],
                    ]
                );

                return response()->json([
                    'received' => true,
                    'status' => 'requires_review',
                ]);

            case 'paid':

                // Le paiement, la licence et la promotion
                // sont déjà enregistrés dans la base.

                $this->rewardCustomer(
                    $result['order_id'],
                    $loyaltyService
                );

                $this->sendConfirmation(
                    $result['order_id']
                );

                break;

            case 'already_processed':

                // Ne pas envoyer une seconde confirmation
                // ni attribuer de nouveaux points.

                break;
        }

        return response()->json([
            'received' => true,
            'status' => $result['status'],
        ]);
    }

    // ============================================
    // VALIDATION DE LA RÉSERVATION PROMOTIONNELLE
    // ============================================

    private function validatePromotion(
        Order $order,
        PromotionRedemption $redemption
    ): bool {

        if (!$redemption->isReserved()) {
            return false;
        }

        if (
            (string) $redemption->order_id
            !== (string) $order->id
        ) {
            return false;
        }

        if (
            (string) $redemption->promotion_code_id
            !== (string) $order->promotion_code_id
        ) {
            return false;
        }

        if (
            $redemption->currency
            !== $order->currency
        ) {
            return false;
        }

        if (
            strtolower(trim($redemption->customer_email))
            !== strtolower(trim($order->email))
        ) {
            return false;
        }

        if (
            (string) $redemption->customer_phone
            !== (string) $order->phone
        ) {
            return false;
        }

        if (
            (string) $redemption->user_id
            !== (string) $order->user_id
        ) {
            return false;
        }

        // ========================================
        // NORMALISATION DES MONTANTS
        // ========================================

        $originalAmount = $this->normalizeAmount(
            $order->original_amount
        );

        $discountAmount = $this->normalizeAmount(
            $order->discount_amount
        );

        $finalAmount = $this->normalizeAmount(
            $order->amount
        );

        $reservedOriginal = $this->normalizeAmount(
            $redemption->original_amount
        );

        $reservedDiscount = $this->normalizeAmount(
            $redemption->discount_amount
        );

        $reservedFinal = $this->normalizeAmount(
            $redemption->final_amount
        );

        if (
            $originalAmount === null
            || $discountAmount === null
            || $finalAmount === null
            || $reservedOriginal === null
            || $reservedDiscount === null
            || $reservedFinal === null
        ) {
            return false;
        }

        if (
            $originalAmount !== $reservedOriginal
            || $discountAmount !== $reservedDiscount
            || $finalAmount !== $reservedFinal
        ) {
            return false;
        }

        // ========================================
        // CONTRÔLE ARITHMÉTIQUE EXACT
        // ========================================

        $originalUnits = $this->amountToMinorUnits(
            $originalAmount
        );

        $discountUnits = $this->amountToMinorUnits(
            $discountAmount
        );

        $finalUnits = $this->amountToMinorUnits(
            $finalAmount
        );

        return $discountUnits > 0

            && $finalUnits > 0

            && $originalUnits > $discountUnits

            && ($originalUnits - $discountUnits)
                === $finalUnits;
    }

    // ============================================
    // NORMALISATION MONÉTAIRE
    // ============================================

    private function normalizeAmount(
        mixed $amount
    ): ?string {

        if (
            !is_string($amount)
            && !is_int($amount)
            && !is_float($amount)
        ) {
            return null;
        }

        $amount = trim((string) $amount);

        if (
            !preg_match(
                '/^\d{1,8}(?:\.\d{1,2})?$/D',
                $amount
            )
        ) {
            return null;
        }

        $parts = explode(
            '.',
            $amount,
            2
        );

        $integer = ltrim(
            $parts[0],
            '0'
        );

        $integer = $integer === ''
            ? '0'
            : $integer;

        $decimal = str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        $normalized = $integer . '.' . $decimal;

        return $normalized === '0.00'
            ? null
            : $normalized;
    }

    // ============================================
    // CONVERSION EN UNITÉS MONÉTAIRES MINEURES
    // ============================================

    private function amountToMinorUnits(
        string $amount
    ): int {

        $parts = explode(
            '.',
            $amount,
            2
        );

        return ((int) $parts[0] * 100)

            + (int) ($parts[1] ?? '00');
    }

    // ============================================
    // ATTRIBUTION DES POINTS DE FIDÉLITÉ
    // ============================================

    private function rewardCustomer(
        int $orderId,
        LoyaltyService $loyaltyService
    ): void {

        try {

            if (
                Setting::get(
                    'loyalty_enabled',
                    'false'
                ) !== 'true'
            ) {
                return;
            }

            $order = Order::with('license')
                ->find($orderId);

            if (
                !$order
                || !$order->isPaid()
                || !$order->user_id
                || !$order->license
            ) {
                return;
            }

            $transaction = $loyaltyService->rewardOrder(
                $order
            );

            if ($transaction) {

                Log::info(
                    'GESTPHAR loyalty reward recorded',
                    [
                        'order_id' => $orderId,
                        'transaction_id' => $transaction->id,
                    ]
                );
            }

        } catch (\Throwable $e) {

            // Une erreur de fidélité ne doit jamais
            // annuler un paiement réellement confirmé.

            Log::error(
                'GESTPHAR loyalty reward failed',
                [
                    'order_id' => $orderId,
                    'exception' => get_class($e),
                ]
            );
        }
    }

    // ============================================
    // ENVOI DE LA CONFIRMATION PAR E-MAIL
    // ============================================

    private function sendConfirmation(
        int $orderId
    ): void {

        try {

            if (
                Setting::get(
                    'notify_activation',
                    'true'
                ) !== 'true'
            ) {
                return;
            }

            $order = Order::with([
                'license',
                'user',
            ])->find($orderId);

            if (
                !$order
                || !$order->isPaid()
                || !$order->license
            ) {
                return;
            }

            $locale = $order->user?->locale
                ?? config('app.locale', 'fr');

            $locale = in_array(
                $locale,
                ['fr', 'en'],
                true
            ) ? $locale : 'fr';

            Mail::to($order->email)

                ->locale($locale)

                ->send(
                    new OrderConfirmation($order)
                );

        } catch (\Throwable $e) {

            Log::warning(
                'SimplyPaye confirmation email failed',
                [
                    'order_id' => $orderId,
                    'exception' => get_class($e),
                ]
            );
        }
    }
}