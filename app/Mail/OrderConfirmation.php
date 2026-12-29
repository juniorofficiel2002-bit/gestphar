<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Setting;
use App\Services\LicenseGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use RuntimeException;

class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    // ============================================
    // CONFIGURATION
    // ============================================

    public const LINK_VALIDITY_DAYS = 7;

    public const SUPPORTED_LOCALES = [
        'fr',
        'en',
    ];

    // ============================================
    // DONNEES INTERNES
    // ============================================

    protected Order $order;

    protected string $mailLocale;

    // ============================================
    // CONSTRUCTEUR
    // ============================================

    public function __construct(
        Order $order,
        ?string $locale = null
    ) {

        if (
            !$order->exists
            || $order->getKey() === null
        ) {

            throw new InvalidArgumentException(
                'MAIL_ORDER_NOT_FOUND'
            );
        }

        $this->order = $order;

        $preferredLocale = $locale
            ?? $order->notificationLocale();

        $this->mailLocale = in_array(

            $preferredLocale,

            self::SUPPORTED_LOCALES,

            true

        ) ? $preferredLocale : 'fr';

        $this->locale(
            $this->mailLocale
        );
    }

    // ============================================
    // LANGUE
    // ============================================

    public function mailLocale(): string
    {
        return $this->mailLocale;
    }

    public function isFrench(): bool
    {
        return $this->mailLocale === 'fr';
    }

    private function translate(
        string $french,
        string $english
    ): string {

        return $this->isFrench()

            ? $french

            : $english;
    }

    // ============================================
    // OBJET DE L'E-MAIL
    // ============================================

    public function envelope(): Envelope
    {
        return new Envelope(

            subject: $this->translate(

                'GESTPHAR - Confirmation de votre commande ',

                'GESTPHAR - Your order confirmation '

            ) . $this->order->reference

        );
    }

    // ============================================
    // RECHARGER ET VERIFIER LA COMMANDE
    // ============================================

    private function resolveOrder(): Order
    {
        $order = Order::query()

            ->with([
                'user',
                'license',
                'purchaseLoyaltyTransaction',
            ])

            ->findOrFail(
                $this->order->getKey()
            );

        if (!$order->isPaid()) {

            throw new RuntimeException(
                'MAIL_ORDER_NOT_PAID'
            );
        }

        if (!$order->hasRecordedConfirmation()) {

            throw new RuntimeException(
                'MAIL_CONFIRMATION_REQUIRED'
            );
        }

        if ($order->isManuallyConfirmed()) {

            if (
                $order->confirmed_by === null

                || blank(
                    $order->confirmation_reason
                )
            ) {

                throw new RuntimeException(
                    'MAIL_INVALID_MANUAL_CONFIRMATION'
                );
            }

        } elseif (
            !$order->hasVerifiedProviderPayment()
        ) {

            throw new RuntimeException(
                'MAIL_PROVIDER_VERIFICATION_REQUIRED'
            );
        }

        if (!$order->hasSupportedCurrency()) {

            throw new RuntimeException(
                'MAIL_INVALID_CURRENCY'
            );
        }

        if (
            filter_var(
                $order->email,
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {

            throw new RuntimeException(
                'MAIL_INVALID_RECIPIENT'
            );
        }

        if ($order->license === null) {

            throw new RuntimeException(
                'MAIL_LICENSE_NOT_FOUND'
            );
        }

        if (
            !app(LicenseGeneratorService::class)

                ->validFormat(
                    $order->license->license_key
                )
        ) {

            throw new RuntimeException(
                'MAIL_INVALID_LICENSE'
            );
        }

        return $order;
    }

    // ============================================
    // VERIFICATION DES URL
    // ============================================

    private function validateUrl(
        string $url
    ): string {

        $parts = parse_url($url);

        $configuredHost = parse_url(

            (string) config('app.url'),

            PHP_URL_HOST

        );

        if (

            $parts === false

            || empty($parts['host'])

            || !is_string($configuredHost)

            || strtolower($parts['host'])
                !== strtolower($configuredHost)

            || isset($parts['user'])

            || isset($parts['pass'])

        ) {

            throw new RuntimeException(
                'MAIL_UNTRUSTED_URL'
            );
        }

        if (
            app()->environment('production')

            && ($parts['scheme'] ?? null) !== 'https'
        ) {

            throw new RuntimeException(
                'MAIL_HTTPS_REQUIRED'
            );
        }

        if (!in_array(

            $parts['scheme'] ?? null,

            ['http', 'https'],

            true

        )) {

            throw new RuntimeException(
                'MAIL_INVALID_URL_SCHEME'
            );
        }

        return $url;
    }

    // ============================================
    // ROUTES FACULTATIVES
    // ============================================

    private function optionalRoute(
        string $name
    ): ?string {

        if (!Route::has($name)) {

            return null;
        }

        return $this->validateUrl(
            route($name)
        );
    }

    // ============================================
    // POINTS DE FIDELITE REELLEMENT ATTRIBUES
    // ============================================

    private function resolveLoyaltyPoints(
        Order $order
    ): int {

        $transaction =
            $order->purchaseLoyaltyTransaction;

        if ($transaction === null) {

            return 0;
        }

        return max(
            0,
            (int) $transaction->points
        );
    }

    // ============================================
    // FORMATAGE DES MONTANTS
    // ============================================

    private function formatAmount(
        mixed $amount,
        string $currency
    ): string {

        $amount = (float) $amount;

        $decimals =

            $currency === 'USD'

            || floor($amount) !== $amount

                ? 2

                : 0;

        return number_format(

            $amount,

            $decimals,

            $this->isFrench() ? ',' : '.',

            $this->isFrench() ? ' ' : ','

        ) . ' ' . $currency;
    }

    // ============================================
    // INFORMATIONS COMMERCIALES
    // ============================================

    private function resolveSiteName(): string
    {
        $name = trim(
            (string) Setting::get(
                'site_name',
                'GESTPHAR'
            )
        );

        return $name !== ''

            ? $name

            : 'GESTPHAR';
    }

    private function resolveSupportEmail(): ?string
    {
        $email = trim(
            (string) Setting::get(
                'support_email',
                ''
            )
        );

        return filter_var(

            $email,

            FILTER_VALIDATE_EMAIL

        ) !== false

            ? $email

            : null;
    }

    // ============================================
    // CONTENU DE L'E-MAIL
    // ============================================

    public function content(): Content
    {
        $order = $this->resolveOrder();

        $expiresAt = now()->addDays(
            self::LINK_VALIDITY_DAYS
        );

        // Lien signe vers la commande.

        $secureOrderUrl = $this->validateUrl(

            URL::temporarySignedRoute(

                'checkout.success',

                $expiresAt,

                [

                    'reference' =>
                        $order->reference,

                ]

            )

        );

        // Donnees strictement necessaires
        // a la presentation de l'e-mail.

        return new Content(

            view: 'emails.order-confirmation',

            with: [

                'mailLocale' =>
                    $this->mailLocale,

                'isFrench' =>
                    $this->isFrench(),

                'siteName' =>
                    $this->resolveSiteName(),

                'customerName' =>
                    $order->user?->name,

                'orderReference' =>
                    $order->reference,

                'orderDate' =>
                    $order->created_at,

                'confirmationDate' =>
                    $order->confirmed_at,

                'currency' =>
                    $order->currency,

                'formattedAmount' =>
                    $this->formatAmount(

                        $order->amount,

                        $order->currency

                    ),

                'hasPromotion' =>
                    $order->hasPromotion(),

                'promotionCode' =>
                    $order->promotion_code,

                'formattedOriginal' =>
                    $this->formatAmount(

                        $order->original_amount
                            ?? $order->amount,

                        $order->currency

                    ),

                'formattedDiscount' =>
                    $this->formatAmount(

                        $order->discount_amount ?? 0,

                        $order->currency

                    ),

                'discountPercentage' =>
                    $order->getDiscountPercentage(),

                'licenseKey' =>
                    $order->license->license_key,

                'loyaltyPoints' =>
                    $this->resolveLoyaltyPoints(
                        $order
                    ),

                'secureOrderUrl' =>
                    $secureOrderUrl,

                'linkExpiresAt' =>
                    $expiresAt,

                'dashboardUrl' =>
                    $this->optionalRoute(
                        'dashboard'
                    ),

                'recoveryUrl' =>
                    $this->optionalRoute(
                        'recovery.index'
                    ),

                'resetUrl' =>
                    $this->optionalRoute(
                        'reset.index'
                    ),

                'supportUrl' =>
                    $this->optionalRoute(
                        'support.index'
                    ),

                'homeUrl' =>
                    $this->optionalRoute(
                        'home'
                    ),

                'supportEmail' =>
                    $this->resolveSupportEmail(),

                'supportPhone' =>
                    Setting::get(
                        'support_phone',
                        ''
                    ),

                'logoPath' =>
                    public_path(
                        'images/logo.png'
                    ),

            ]

        );
    }

    // ============================================
    // PIECES JOINTES
    // ============================================

    public function attachments(): array
    {
        return [];
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public static function configurationStatus(): array
    {
        return [

            'template' =>
                'emails.order-confirmation',

            'supported_locales' =>
                self::SUPPORTED_LOCALES,

            'default_locale' =>
                'fr',

            'signed_link_validity_days' =>
                self::LINK_VALIDITY_DAYS,

            'paid_order_required' =>
                true,

            'recorded_confirmation_required' =>
                true,

            'manual_confirmation_supported' =>
                true,

            'simplypaye_confirmation_supported' =>
                true,

            'license_required' =>
                true,

            'actual_loyalty_points_only' =>
                true,

            'provider_transaction_number_exposed' =>
                false,

            'production_https_required' =>
                true,

            'url_host_validation' =>
                true,

            'logo_available' =>
                is_readable(
                    public_path('images/logo.png')
                ),

        ];
    }
}