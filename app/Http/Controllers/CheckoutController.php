<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PromotionCode;
use App\Models\PromotionRedemption;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    // ============================================
    // PAGE DE FINALISATION DE L'ACHAT
    // ============================================

    public function index()
    {
        $user = auth()->user();

        $features = Setting::localizedList(
            'checkout_features',
            [
                __('messages.checkout_feature_offline'),
                __('messages.checkout_feature_stock'),
                __('messages.checkout_feature_sales'),
                __('messages.checkout_feature_alerts'),
                __('messages.checkout_feature_invoice'),
                __('messages.checkout_feature_backup'),
                __('messages.checkout_feature_users'),
            ]
        );

        return view('checkout.index', [

            'siteName' => Setting::get(
                'site_name',
                'GESTPHAR'
            ),

            'priceCdf' => Setting::get(
                'price_cdf',
                '500000'
            ),

            'priceUsd' => Setting::get(
                'price_usd',
                '180'
            ),

            'defaultCurrency' => $this->defaultCurrency(),

            'features' => $features,

            'licenseTitle' => Setting::localized(
                'checkout_license_title',
                __('messages.checkout_license_title')
            ),

            'customerEmail' => $user?->email ?? '',

            'customerPhone' => $user?->phone ?? '',

            'productVersion' => Setting::get(
                'product_version',
                '5.0.1'
            ),

            'promotionsEnabled' => $this->promotionsEnabled(),

        ]);
    }

    // ============================================
    // TRAITEMENT DU PAIEMENT
    // ============================================

    public function process(Request $request)
    {
        $isFrench = app()->getLocale() !== 'en';

        // ========================================
        // VALIDATION DES INFORMATIONS
        // ========================================

        $request->merge([

            'currency' => $request->input('currency')
                ?: $this->defaultCurrency(),

        ]);

        $validated = $request->validate([

            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'phone' => [
                'required',
                'string',
                'max:20',
            ],

            'currency' => [
                'required',
                'in:CDF,USD',
            ],

            'promotion_code' => [
                'nullable',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],

        ], [

            'email.required' => $isFrench
                ? 'Veuillez saisir votre adresse e-mail.'
                : 'Please enter your email address.',

            'email.email' => $isFrench
                ? 'Veuillez saisir une adresse e-mail valide.'
                : 'Please enter a valid email address.',

            'phone.required' => $isFrench
                ? 'Veuillez saisir votre numéro de téléphone.'
                : 'Please enter your phone number.',

            'phone.max' => $isFrench
                ? 'Le numéro de téléphone est trop long.'
                : 'The phone number is too long.',

            'currency.in' => $isFrench
                ? 'Veuillez sélectionner une devise valide.'
                : 'Please select a valid currency.',

            'promotion_code.regex' => $isFrench
                ? 'Le format du code promotionnel est invalide.'
                : 'The promotion code format is invalid.',

            'promotion_code.max' => $isFrench
                ? 'Le code promotionnel est trop long.'
                : 'The promotion code is too long.',

        ]);

        $user = $request->user();

        $email = strtolower(
            trim($validated['email'])
        );

        $phoneNumber = $this->normalizePhone(
            $validated['phone']
        );

        $currency = $validated['currency'];

        $promotionCode = strtoupper(
            trim($validated['promotion_code'] ?? '')
        );

        // ========================================
        // PROTECTION DU COMPTE CLIENT
        // ========================================

        if (
            $user
            && $email !== strtolower(trim($user->email))
        ) {

            return back()
                ->withInput()
                ->withErrors([

                    'email' => $isFrench

                        ? 'Veuillez utiliser l’adresse e-mail associée à votre compte.'

                        : 'Please use the email address associated with your account.',

                ]);
        }

        // ========================================
        // VALIDATION DU NUMÉRO MOBILE MONEY
        // ========================================

        if (!preg_match('/^243[0-9]{9}$/', $phoneNumber)) {

            return back()
                ->withInput()
                ->withErrors([

                    'phone' => $isFrench

                        ? 'Veuillez saisir un numéro de téléphone congolais valide.'

                        : 'Please enter a valid Congolese phone number.',

                ]);
        }

        // ========================================
        // LIMITATION DES TENTATIVES
        // ========================================

        $rateLimitKey = 'gestphar-checkout:' . hash(

            'sha256',

            $request->ip() . '|' . $phoneNumber

        );

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {

            return back()
                ->withInput()
                ->withErrors([

                    'payment' => $isFrench

                        ? 'Trop de tentatives. Veuillez patienter avant de réessayer.'

                        : 'Too many attempts. Please wait before trying again.',

                ]);
        }

        RateLimiter::hit($rateLimitKey, 600);

        // ========================================
        // VÉRIFICATION DU PRIX CÔTÉ SERVEUR
        // ========================================

        $configuredPrice = $currency === 'USD'

            ? Setting::get('price_usd', '180')

            : Setting::get('price_cdf', '500000');

        if (
            !is_numeric($configuredPrice)
            || (float) $configuredPrice < 1
            || (float) $configuredPrice > 99999999
            || floor((float) $configuredPrice)
                !== (float) $configuredPrice
        ) {

            Log::error('Invalid GESTPHAR checkout price', [

                'currency' => $currency,

            ]);

            return back()
                ->withInput()
                ->withErrors([

                    'payment' => $isFrench

                        ? 'Le tarif est temporairement indisponible.'

                        : 'The price is temporarily unavailable.',

                ]);
        }

        $originalAmount = (int) $configuredPrice;

        // ========================================
        // VÉRIFICATION DU MODULE PROMOTIONNEL
        // ========================================

        if (
            $promotionCode !== ''
            && !$this->promotionsEnabled()
        ) {

            return back()
                ->withInput()
                ->withErrors([

                    'promotion_code' => $isFrench

                        ? 'Les codes promotionnels sont actuellement indisponibles.'

                        : 'Promotion codes are currently unavailable.',

                ]);
        }

        // ========================================
        // CONFIGURATION SIMPLYPAYE
        // ========================================

        $mode = config(
            'services.simplypaye.mode',
            'sandbox'
        );

        $baseUrl = rtrim(
            (string) config('services.simplypaye.base_url'),
            '/'
        );

        $apiKey = config(
            'services.simplypaye.api_key'
        );

        $merchantCode = config(
            'services.simplypaye.merchant_code'
        );

        $webhookSecret = config(
            'services.simplypaye.webhook_secret'
        );

        $callbackUrl = route('webhook.simplypaye');

        if (
            !in_array($mode, ['production', 'sandbox'], true)
            || !filter_var($baseUrl, FILTER_VALIDATE_URL)
            || parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
            || blank($apiKey)
            || blank($merchantCode)
            || blank($webhookSecret)
            || !filter_var($callbackUrl, FILTER_VALIDATE_URL)
            || parse_url($callbackUrl, PHP_URL_SCHEME) !== 'https'
        ) {

            Log::error(
                'GESTPHAR payment configuration incomplete.'
            );

            return back()
                ->withInput()
                ->withErrors([

                    'payment' => $isFrench

                        ? 'Le service de paiement est temporairement indisponible.'

                        : 'The payment service is temporarily unavailable.',

                ]);
        }

        // ========================================
        // PROTECTION CONTRE LES PAIEMENTS SIMULTANÉS
        // ========================================

        $lockKey = 'gestphar-payment:' . hash(
            'sha256',
            $phoneNumber
        );

        $lock = Cache::lock(
            $lockKey,
            120
        );

        if (!$lock->get()) {

            return back()
                ->withInput()
                ->withErrors([

                    'payment' => $isFrench

                        ? 'Une demande de paiement est déjà en cours. Veuillez patienter.'

                        : 'A payment request is already in progress. Please wait.',

                ]);
        }

        $promotionLock = null;

        try {

            // ====================================
            // RECHERCHE D'UNE COMMANDE EXISTANTE
            // ====================================

            $recentOrder = Order::where(
                'phone',
                $phoneNumber
            )
                ->where(function ($query) {

                    $query->where('status', 'pending')

                        ->orWhere(function ($paidQuery) {

                            $paidQuery
                                ->where('status', 'paid')
                                ->where(
                                    'created_at',
                                    '>=',
                                    now()->subMinutes(10)
                                );

                        });

                })
                ->latest()
                ->first();

            if ($recentOrder) {

                return $this->existingOrderResponse(
                    $request,
                    $recentOrder,
                    $isFrench
                );
            }

            // ====================================
            // VERROU DU CODE PROMOTIONNEL
            // ====================================

            if ($promotionCode !== '') {

                $promotionLock = Cache::lock(

                    'gestphar-promotion:' . hash(
                        'sha256',
                        $promotionCode
                    ),

                    120

                );

                if (!$promotionLock->get()) {

                    return back()
                        ->withInput()
                        ->withErrors([

                            'promotion_code' => $isFrench

                                ? 'Ce code est en cours de traitement. Veuillez réessayer.'

                                : 'This code is being processed. Please try again.',

                        ]);
                }
            }

            // ====================================
            // CRÉATION ATOMIQUE DE LA COMMANDE
            // ET RÉSERVATION DE LA PROMOTION
            // ====================================

            try {

                $order = DB::transaction(function () use (

                    $user,
                    $email,
                    $phoneNumber,
                    $currency,
                    $originalAmount,
                    $promotionCode,
                    $isFrench

                ) {

                    $promotion = null;

                    $discountAmount = 0;

                    $finalAmount = $originalAmount;

                    if ($promotionCode !== '') {

                        if (!$this->promotionsEnabled()) {

                            $this->promotionError(

                                $isFrench,

                                'Les promotions sont désactivées.',

                                'Promotions are disabled.'

                            );
                        }

                        $promotion = PromotionCode::where(

                            'code',

                            $promotionCode

                        )
                            ->lockForUpdate()
                            ->first();

                        // ========================
                        // VALIDITÉ DE LA PROMOTION
                        // ========================

                        if (
                            !$promotion
                            || !$promotion->isAvailable()
                        ) {

                            $this->promotionError(

                                $isFrench,

                                'Ce code promotionnel est invalide ou indisponible.',

                                'This promotion code is invalid or unavailable.'

                            );
                        }

                        // ========================
                        // VÉRIFICATION DE LA DEVISE
                        // ========================

                        if (
                            !$promotion->supportsCurrency(
                                $currency
                            )
                        ) {

                            $this->promotionError(

                                $isFrench,

                                'Ce code ne peut pas être utilisé avec cette devise.',

                                'This code cannot be used with this currency.'

                            );
                        }

                        // ========================
                        // MONTANT MINIMUM
                        // ========================

                        if (
                            $promotion->minimum_amount !== null

                            && $originalAmount
                                < (float) $promotion->minimum_amount
                        ) {

                            $this->promotionError(

                                $isFrench,

                                'Le montant minimum requis pour cette promotion n’est pas atteint.',

                                'The minimum amount required for this promotion has not been reached.'

                            );
                        }

                        // ========================
                        // LIMITE GLOBALE
                        // ========================

                        if (
                            $promotion->max_uses !== null

                            && $promotion
                                ->activeRedemptions()
                                ->count()
                                >= $promotion->max_uses
                        ) {

                            $this->promotionError(

                                $isFrench,

                                'Ce code promotionnel a atteint sa limite d’utilisation.',

                                'This promotion code has reached its usage limit.'

                            );
                        }

                        // ========================
                        // LIMITE PAR CLIENT
                        // ========================

                        if (
                            $promotion->max_uses_per_customer
                            !== null
                        ) {

                            $customerUses = $promotion
                                ->activeRedemptions()

                                ->where(function ($query) use (

                                    $user,
                                    $email,
                                    $phoneNumber

                                ) {

                                    $query->where(

                                        'customer_email',

                                        $email

                                    )

                                        ->orWhere(

                                            'customer_phone',

                                            $phoneNumber

                                        );

                                    if ($user) {

                                        $query->orWhere(

                                            'user_id',

                                            $user->id

                                        );
                                    }

                                })

                                ->count();

                            if (
                                $customerUses
                                >= $promotion->max_uses_per_customer
                            ) {

                                $this->promotionError(

                                    $isFrench,

                                    'Vous avez atteint la limite d’utilisation de ce code promotionnel.',

                                    'You have reached the usage limit for this promotion code.'

                                );
                            }
                        }

                        // ========================
                        // CALCUL DE LA RÉDUCTION
                        // ========================

                        try {

                            $discountAmount =
                                $promotion->calculateDiscount(

                                    $originalAmount,

                                    $currency

                                );

                        } catch (\DomainException $e) {

                            $this->promotionError(

                                $isFrench,

                                'Cette promotion ne peut pas être appliquée à votre commande.',

                                'This promotion cannot be applied to your order.'

                            );
                        }

                        $finalAmount =
                            $originalAmount - $discountAmount;

                        if (
                            $discountAmount < 1
                            || $finalAmount < 1
                            || $finalAmount >= $originalAmount
                        ) {

                            $this->promotionError(

                                $isFrench,

                                'Le montant final de la promotion est invalide.',

                                'The final promotion amount is invalid.'

                            );
                        }
                    }

                    // ============================
                    // RÉFÉRENCE UNIQUE
                    // ============================

                    do {

                        $reference = 'INV-' . strtoupper(

                            Str::random(24)

                        );

                    } while (

                        Order::where(
                            'reference',
                            $reference
                        )->exists()

                    );

                    // ============================
                    // ENREGISTREMENT DE LA COMMANDE
                    // ============================

                    $order = Order::create([

                        'reference' => $reference,

                        'user_id' => $user?->id,

                        'email' => $email,

                        'phone' => $phoneNumber,

                        'currency' => $currency,

                        'amount' => $finalAmount,

                        'original_amount' => $originalAmount,

                        'discount_amount' => $discountAmount,

                        'promotion_code_id' => $promotion?->id,

                        'promotion_code' => $promotion?->code,

                        'status' => 'pending',

                    ]);

                    // ============================
                    // RÉSERVATION DE LA PROMOTION
                    // ============================

                    if ($promotion) {

                        PromotionRedemption::create([

                            'promotion_code_id' => $promotion->id,

                            'order_id' => $order->id,

                            'user_id' => $user?->id,

                            'customer_email' => $email,

                            'customer_phone' => $phoneNumber,

                            'currency' => $currency,

                            'original_amount' => $originalAmount,

                            'discount_amount' => $discountAmount,

                            'final_amount' => $finalAmount,

                            'status' => PromotionRedemption::RESERVED,

                            'reserved_at' => now(),

                        ]);
                    }

                    return $order;

                }, 3);

            } finally {

                if ($promotionLock) {

                    $promotionLock->release();

                    $promotionLock = null;

                }
            }

            // ====================================
            // AUTORISATION DU NAVIGATEUR
            // ====================================

            $request->session()->put(

                'authorized_orders.' . $order->id,

                now()->addMinutes(30)->timestamp

            );

            // ====================================
            // DEMANDE DE PAIEMENT SIMPLYPAYE
            // ====================================

            $endpoint = $mode === 'production'

                ? '/api/simply-production'

                : '/api/simply-sandbox';

            try {

                $response = Http::connectTimeout(10)

                    ->timeout(30)

                    ->withOptions([
                        'allow_redirects' => false,
                    ])

                    ->withHeaders([

                        'X-API-Key' => $apiKey,

                        'Content-Type' => 'application/json',

                        'Accept' => 'application/json',

                    ])

                    ->post($baseUrl . $endpoint, [

                        'merchantCode' => $merchantCode,

                        'phone' => $order->phone,

                        'amount' => (string) (int) $order->amount,

                        'currency' => $order->currency,

                        'reference' => $order->reference,

                        'callback_url' => $callbackUrl,

                    ]);

                // ================================
                // RÉPONSE HTTP INCERTAINE
                // ================================

                if (!$response->successful()) {

                    Log::warning(

                        'SimplyPaye response requires verification',

                        [

                            'reference' => $order->reference,

                            'http_status' => $response->status(),

                        ]

                    );

                    return $this->pendingResponse(

                        $order,

                        $isFrench

                    );
                }

                // ================================
                // RÉFÉRENCE SIMPLYPAYE
                // ================================

                $data = $response->json();

                $orderNumber = is_array($data)

                    ? ($data['orderNumber'] ?? null)

                    : null;

                if (
                    (is_string($orderNumber) || is_int($orderNumber))

                    && filled((string) $orderNumber)

                    && strlen((string) $orderNumber) <= 255
                ) {

                    $order->update([

                        'simplypaye_order_number' =>
                            (string) $orderNumber,

                    ]);
                }

                // ================================
                // ATTENTE DE CONFIRMATION
                // ================================

                return redirect()

                    ->route('checkout.success', [

                        'reference' => $order->reference,

                    ])

                    ->with(

                        'info',

                        $isFrench

                            ? 'Votre demande de paiement a été transmise. Vérifiez votre téléphone.'

                            : 'Your payment request has been submitted. Check your phone.'

                    );

            } catch (\Throwable $e) {

                // Ne pas annuler automatiquement
                // une transaction au résultat incertain.
                //
                // Ne pas libérer automatiquement
                // la réservation promotionnelle.

                Log::warning(

                    'GESTPHAR payment requires verification',

                    [

                        'reference' => $order->reference,

                        'exception' => get_class($e),

                    ]

                );

                return $this->pendingResponse(

                    $order,

                    $isFrench

                );
            }

        } catch (ValidationException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error(

                'GESTPHAR checkout processing failed',

                [

                    'exception' => get_class($e),

                ]

            );

            return back()

                ->withInput()

                ->withErrors([

                    'payment' => $isFrench

                        ? 'Impossible de traiter votre commande pour le moment. Vérifiez vos commandes avant de réessayer.'

                        : 'Unable to process your order at this time. Check your orders before trying again.',

                ]);

        } finally {

            if ($promotionLock) {

                $promotionLock->release();

            }

            $lock->release();

        }
    }

    // ============================================
    // COMMANDE EXISTANTE
    // ============================================

    private function existingOrderResponse(

        Request $request,

        Order $order,

        bool $isFrench

    ) {

        $user = $request->user();

        $isOwner = $user

            && $order->user_id !== null

            && (string) $order->user_id
                === (string) $user->id;

        $sessionAccess = (int) $request->session()

            ->get(

                'authorized_orders.' . $order->id,

                0

            ) > now()->timestamp;

        if ($isOwner || $sessionAccess) {

            return redirect()

                ->route('checkout.success', [

                    'reference' => $order->reference,

                ])

                ->with(

                    'info',

                    $isFrench

                        ? 'Une commande existe déjà. Vérifiez son statut avant de payer à nouveau.'

                        : 'An order already exists. Check its status before paying again.'

                );
        }

        return back()

            ->withInput()

            ->withErrors([

                'payment' => $isFrench

                    ? 'Une demande de paiement doit être vérifiée avant de poursuivre. Veuillez contacter le support si nécessaire.'

                    : 'A payment request must be checked before continuing. Please contact support if necessary.',

            ]);
    }

    // ============================================
    // ACTIVATION DES PROMOTIONS
    // ============================================

    private function promotionsEnabled(): bool
    {
        return Setting::get(

            'promotions_enabled',

            'false'

        ) === 'true'

            && config(

                'services.simplypaye.promotions_verified',

                false

            ) === true;
    }

    // ============================================
    // ERREUR PROMOTIONNELLE
    // ============================================

    private function promotionError(

        bool $isFrench,

        string $frenchMessage,

        string $englishMessage

    ): never {

        throw ValidationException::withMessages([

            'promotion_code' => $isFrench

                ? $frenchMessage

                : $englishMessage,

        ]);
    }

    // ============================================
    // DEVISE PAR DÉFAUT
    // ============================================

    private function defaultCurrency(): string
    {
        $currency = Setting::get(

            'default_currency',

            'CDF'

        );

        return in_array(

            $currency,

            ['CDF', 'USD'],

            true

        ) ? $currency : 'CDF';
    }

    // ============================================
    // NORMALISATION DU NUMÉRO CONGOLAIS
    // ============================================

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace(

            '/[^0-9]/',

            '',

            $phone

        );

        if (str_starts_with($phone, '00243')) {

            $phone = substr($phone, 2);

        }

        if (str_starts_with($phone, '0')) {

            $phone = substr($phone, 1);

        }

        if (!str_starts_with($phone, '243')) {

            $phone = '243' . $phone;

        }

        return $phone;
    }

    // ============================================
    // PAIEMENT EN ATTENTE DE CONFIRMATION
    // ============================================

    private function pendingResponse(

        Order $order,

        bool $isFrench

    ) {

        return redirect()

            ->route('checkout.success', [

                'reference' => $order->reference,

            ])

            ->with(

                'info',

                $isFrench

                    ? 'La confirmation du paiement est en attente. Vérifiez votre téléphone et votre historique Mobile Money avant de réessayer.'

                    : 'Payment confirmation is pending. Check your phone and Mobile Money transaction history before trying again.'

            );
    }
}