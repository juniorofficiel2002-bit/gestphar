<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SimplyPayeService
{
    // ============================================
    // CONFIGURATION DU FOURNISSEUR
    // ============================================

    public function mode(): string
    {
        return (string) config(
            'services.simplypaye.mode',
            'sandbox'
        );
    }

    public function isProduction(): bool
    {
        return $this->mode() === 'production';
    }

    public function baseUrl(): string
    {
        $url = rtrim(
            (string) config(
                'services.simplypaye.base_url'
            ),
            '/'
        );

        if (str_ends_with($url, '/api')) {
            $url = substr($url, 0, -4);
        }

        return $url;
    }

    private function apiKey(): string
    {
        return trim(
            (string) config(
                'services.simplypaye.api_key'
            )
        );
    }

    private function merchantCode(): string
    {
        return trim(
            (string) config(
                'services.simplypaye.merchant_code'
            )
        );
    }

    private function webhookSecret(): string
    {
        return (string) config(
            'services.simplypaye.webhook_secret'
        );
    }

    // ============================================
    // DEVISES AUTORISEES
    // ============================================

    public function supportedCurrencies(): array
    {
        return ['CDF', 'USD'];
    }

    public function supportsCurrency(
        string $currency
    ): bool {

        return in_array(

            $currency,

            $this->supportedCurrencies(),

            true

        );
    }

    // ============================================
    // MOYENS DE PAIEMENT
    // ============================================

    public function mobileMoneyEnabled(): bool
    {
        return (bool) config(

            'services.simplypaye.mobile_money_enabled',

            true

        );
    }

    public function cardEnabled(): bool
    {
        return (bool) config(

            'services.simplypaye.card_enabled',

            false

        );
    }

    // ============================================
    // VERIFICATION DE L'ADRESSE API
    // ============================================

    public function validBaseUrl(): bool
    {
        return $this->baseUrl()
            === 'https://api-simply-pay.net';
    }

    // ============================================
    // VERIFICATION DE LA CONFIGURATION
    // ============================================

    public function isConfigured(): bool
    {
        return in_array(

            $this->mode(),

            ['sandbox', 'production'],

            true

        )

            && $this->validBaseUrl()

            && $this->apiKey() !== ''

            && $this->merchantCode() !== ''

            && trim($this->webhookSecret()) !== '';
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {

            throw new RuntimeException(
                'SIMPLYPAYE_CONFIGURATION_INVALID'
            );
        }
    }

    // ============================================
    // ADRESSE DU WEBHOOK
    // ============================================

    public function webhookUrl(): string
    {
        $configured = trim(
            (string) config(
                'services.simplypaye.webhook_url',
                ''
            )
        );

        if ($configured !== '') {
            return $configured;
        }

        return route('webhook.simplypaye');
    }

    public function validWebhookUrl(): bool
    {
        try {

            $url = $this->webhookUrl();

            return filter_var(
                $url,
                FILTER_VALIDATE_URL
            ) !== false

                && parse_url(
                    $url,
                    PHP_URL_SCHEME
                ) === 'https';

        } catch (Throwable) {

            return false;
        }
    }

    // ============================================
    // ENDPOINTS AUTORISES
    // ============================================

    public function mobileMoneyEndpoint(): string
    {
        return $this->isProduction()

            ? '/api/simply-production'

            : '/api/simply-sandbox';
    }

    public function statusEndpoint(
        string $orderNumber
    ): string {

        $orderNumber = trim($orderNumber);

        if (
            $orderNumber === ''

            || strlen($orderNumber) > 255

            || !preg_match(
                '/^[A-Za-z0-9_-]+$/D',
                $orderNumber
            )
        ) {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_INVALID_ORDER_NUMBER'
            );
        }

        return '/api/checkstatus-ordernumber/'
            . rawurlencode($orderNumber);
    }

    // ============================================
    // CLIENT HTTP SECURISE
    // ============================================

    private function client(): PendingRequest
    {
        $this->ensureConfigured();

        return Http::baseUrl(
            $this->baseUrl()
        )

            ->acceptJson()

            ->asJson()

            ->withHeaders([

                'X-API-Key' => $this->apiKey(),

            ])

            ->connectTimeout(

                max(
                    1,
                    min(
                        15,
                        (int) config(
                            'services.simplypaye.connect_timeout',
                            10
                        )
                    )
                )

            )

            ->timeout(

                max(
                    1,
                    min(
                        60,
                        (int) config(
                            'services.simplypaye.timeout',
                            30
                        )
                    )
                )

            )

            ->withOptions([

                'allow_redirects' => false,

                'verify' => true,

            ]);
    }

    // ============================================
    // CLE D'IDEMPOTENCE HISTORIQUE
    // ============================================

    public function idempotencyKey(
        Order $order
    ): string {

        if (
            !is_string($order->reference)

            || trim($order->reference) === ''
        ) {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_INVALID_REFERENCE'
            );
        }

        return 'gestphar-' . hash(

            'sha256',

            implode('|', [

                $this->mode(),

                $this->merchantCode(),

                $order->reference,

            ])

        );
    }

    // ============================================
    // VALIDATION DES CLES D'IDEMPOTENCE
    // ============================================

    public function validIdempotencyKey(
        mixed $key
    ): bool {

        return is_string($key)

            && preg_match(

                '/\A[A-Za-z0-9_-]{1,128}\z/',

                $key

            ) === 1;
    }

    // ============================================
    // RESOLUTION DE LA CLE D'IDEMPOTENCE
    // ============================================

    private function resolveIdempotencyKey(

        Order $order,

        ?string $idempotencyKey = null

    ): string {

        // La cle persistante est prioritaire.
        //
        // La cle historique reste disponible
        // pour les anciens appels compatibles.

        $key = $idempotencyKey
            ?? $this->idempotencyKey($order);

        if (!$this->validIdempotencyKey($key)) {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_INVALID_IDEMPOTENCY_KEY'
            );
        }

        return $key;
    }

    // ============================================
    // VALIDATION DE LA COMMANDE
    // ============================================

    private function validateOrder(
        Order $order
    ): void {

        if ($order->status !== 'pending') {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_ORDER_NOT_PENDING'
            );
        }

        if (!$this->supportsCurrency(
            (string) $order->currency
        )) {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_UNSUPPORTED_CURRENCY'
            );
        }

        if (

            !is_numeric($order->amount)

            || (float) $order->amount < 1

            || (float) $order->amount > 99999999

            || floor((float) $order->amount)
                !== (float) $order->amount

        ) {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_INVALID_AMOUNT'
            );
        }

        if (!preg_match(

            '/^243[0-9]{9}$/D',

            (string) $order->phone

        )) {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_INVALID_PHONE'
            );
        }

        if (!preg_match(

            '/^[A-Za-z0-9_-]{1,100}$/D',

            (string) $order->reference

        )) {

            throw new InvalidArgumentException(
                'SIMPLYPAYE_INVALID_REFERENCE'
            );
        }
    }

    // ============================================
    // CONSTRUCTION DE LA DEMANDE MOBILE MONEY
    // ============================================

    public function mobileMoneyPayload(
        Order $order
    ): array {

        $this->ensureConfigured();

        $this->validateOrder($order);

        if (!$this->validWebhookUrl()) {

            throw new RuntimeException(
                'SIMPLYPAYE_INVALID_WEBHOOK_URL'
            );
        }

        // Structure originale conservee.
        //
        // Aucun changement des noms de champs
        // utilises par l'integration SimplyPaye.

        return [

            'merchantCode' =>
                $this->merchantCode(),

            'phone' =>
                (string) $order->phone,

            'amount' =>
                (string) (int) $order->amount,

            'currency' =>
                (string) $order->currency,

            'reference' =>
                (string) $order->reference,

            'callback_url' =>
                $this->webhookUrl(),

        ];
    }

    // ============================================
    // INITIATION DU PAIEMENT MOBILE MONEY
    // ============================================

    public function initiateMobileMoney(

        Order $order,

        ?string $idempotencyKey = null

    ): array {

        if (!$this->mobileMoneyEnabled()) {

            throw new RuntimeException(
                'SIMPLYPAYE_MOBILE_MONEY_DISABLED'
            );
        }

        // Interdire une initiation en mode production
        // depuis un environnement non commercial.

        if (

            $this->isProduction()

            && !app()->environment('production')

        ) {

            throw new RuntimeException(
                'SIMPLYPAYE_PRODUCTION_ENVIRONMENT_REQUIRED'
            );
        }

        // Une transaction deja identifiee ne doit
        // pas faire l'objet d'une nouvelle initiation.

        if (filled(
            $order->simplypaye_order_number
        )) {

            return [

                'success' => false,

                'status' => 'verification_required',

                'order_number' =>
                    (string) $order
                        ->simplypaye_order_number,

                'reason' =>
                    'TRANSACTION_ALREADY_EXISTS',

                'http_status' => null,

            ];
        }

        // ========================================
        // PREPARATION DE LA DEMANDE
        // ========================================

        $payload = $this->mobileMoneyPayload(
            $order
        );

        // ========================================
        // IDEMPOTENCE FINANCIERE
        // ========================================

        $resolvedIdempotencyKey =
            $this->resolveIdempotencyKey(

                $order,

                $idempotencyKey

            );

        // ========================================
        // COMMUNICATION AVEC SIMPLYPAYE
        // ========================================

        try {

            $response = $this->client()

                ->withHeaders([

                    'Idempotency-Key' =>
                        $resolvedIdempotencyKey,

                ])

                ->post(

                    $this->mobileMoneyEndpoint(),

                    $payload

                );

            // ====================================
            // REPONSE HTTP INCERTAINE
            // ====================================

            if (!$response->successful()) {

                $this->logWarning(

                    'PAYMENT_RESPONSE_UNCERTAIN',

                    $order->reference,

                    $response->status()

                );

                return [

                    'success' => false,

                    'status' =>
                        'verification_required',

                    'order_number' => null,

                    'reason' =>
                        'HTTP_RESPONSE_UNCERTAIN',

                    'http_status' =>
                        $response->status(),

                ];
            }

            // ====================================
            // VALIDATION DE LA REPONSE JSON
            // ====================================

            $data = $response->json();

            if (!is_array($data)) {

                return [

                    'success' => false,

                    'status' =>
                        'verification_required',

                    'order_number' => null,

                    'reason' =>
                        'INVALID_PROVIDER_RESPONSE',

                    'http_status' =>
                        $response->status(),

                ];
            }

            // ====================================
            // EXTRACTION DU NUMERO DE TRANSACTION
            // ====================================

            $orderNumber = $this->extractOrderNumber(
                $data
            );

            if ($orderNumber === null) {

                return [

                    'success' => false,

                    'status' =>
                        'verification_required',

                    'order_number' => null,

                    'reason' =>
                        'ORDER_NUMBER_MISSING',

                    'http_status' =>
                        $response->status(),

                ];
            }

            // ====================================
            // DEMANDE ACCEPTEE
            // ====================================

            /*
             * L'acceptation de la demande ne signifie
             * pas que le paiement est confirme.
             *
             * Aucune licence ne doit etre generee
             * a cette etape.
             *
             * La confirmation commerciale appartient
             * au service financier centralise.
             */

            return [

                'success' => true,

                'status' => 'submitted',

                'order_number' => $orderNumber,

                'reason' => null,

                'http_status' =>
                    $response->status(),

            ];

        } catch (Throwable $exception) {

            // ====================================
            // INTERRUPTION RESEAU OU ERREUR INCERTAINE
            // ====================================

            /*
             * Ne jamais relancer automatiquement
             * un nouveau debit apres une erreur reseau.
             *
             * SimplyPaye peut avoir recu la demande
             * avant l'interruption de la connexion.
             */

            $this->logWarning(

                'PAYMENT_REQUEST_UNCERTAIN',

                $order->reference

            );

            return [

                'success' => false,

                'status' =>
                    'verification_required',

                'order_number' => null,

                'reason' =>
                    'CONNECTION_OR_PROCESSING_ERROR',

                'http_status' => null,

            ];
        }
    }

    // ============================================
    // EXTRACTION DU NUMERO SIMPLYPAYE
    // ============================================

    private function extractOrderNumber(
        array $data
    ): ?string {

        $number = $data['orderNumber'] ?? null;

        if (

            !is_string($number)

            && !is_int($number)

        ) {

            return null;
        }

        $number = trim((string) $number);

        if (

            $number === ''

            || strlen($number) > 255

            || !preg_match(
                '/^[A-Za-z0-9_-]+$/D',
                $number
            )

        ) {

            return null;
        }

        return $number;
    }

    // ============================================
    // CONSULTATION DU STATUT D'UNE TRANSACTION
    // ============================================

    public function checkStatus(
        string $orderNumber
    ): array {

        $this->ensureConfigured();

        $endpoint = $this->statusEndpoint(
            $orderNumber
        );

        try {

            $response = $this->client()

                ->get($endpoint);

            // ====================================
            // REPONSE HTTP INVALIDE
            // ====================================

            if (!$response->successful()) {

                return [

                    'success' => false,

                    'status' => 'unknown',

                    'reason' =>
                        'STATUS_REQUEST_FAILED',

                    'http_status' =>
                        $response->status(),

                    'data' => null,

                ];
            }

            // ====================================
            // VALIDATION JSON
            // ====================================

            $data = $response->json();

            if (!is_array($data)) {

                return [

                    'success' => false,

                    'status' => 'unknown',

                    'reason' =>
                        'INVALID_STATUS_RESPONSE',

                    'http_status' =>
                        $response->status(),

                    'data' => null,

                ];
            }

            // ====================================
            // REPONSE DU PRESTATAIRE
            // ====================================

            /*
             * Le statut commercial doit etre
             * interprete par le service financier.
             *
             * Une reponse HTTP valide ne constitue
             * pas une preuve suffisante de paiement.
             */

            return [

                'success' => true,

                'status' => 'received',

                'reason' => null,

                'http_status' =>
                    $response->status(),

                'data' => $data,

            ];

        } catch (Throwable) {

            return [

                'success' => false,

                'status' => 'unknown',

                'reason' =>
                    'STATUS_CONNECTION_ERROR',

                'http_status' => null,

                'data' => null,

            ];
        }
    }

    // ============================================
    // VERIFICATION DE LA SIGNATURE WEBHOOK
    // ============================================

    public function verifyWebhookSignature(

        string $rawPayload,

        ?string $signature

    ): bool {

        $secret = $this->webhookSecret();

        if (

            trim($secret) === ''

            || $rawPayload === ''

            || strlen($rawPayload) > 65536

            || !is_string($signature)

            || !preg_match(
                '/^sha256=[a-f0-9]{64}$/D',
                $signature
            )

        ) {

            return false;
        }

        $expected = 'sha256=' . hash_hmac(

            'sha256',

            $rawPayload,

            $secret

        );

        return hash_equals(

            $expected,

            $signature

        );
    }

    // ============================================
    // JOURNALISATION SECURISEE
    // ============================================

    private function logWarning(

        string $reason,

        string $reference,

        ?int $httpStatus = null

    ): void {

        try {

            Log::warning(

                'GESTPHAR : paiement SimplyPaye a verifier.',

                [

                    'reason' => $reason,

                    'reference' => $reference,

                    'http_status' => $httpStatus,

                    'mode' => $this->mode(),

                ]

            );

        } catch (Throwable) {

            // Ne pas modifier l'etat commercial
            // en cas d'echec de journalisation.

        }
    }

    // ============================================
    // DIAGNOSTIC SANS APPEL EXTERNE
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'environment' =>
                app()->environment(),

            'mode' =>
                $this->mode(),

            'production_mode' =>
                $this->isProduction(),

            'base_url' =>
                $this->baseUrl(),

            'base_url_valid' =>
                $this->validBaseUrl(),

            'api_key_configured' =>
                $this->apiKey() !== '',

            'merchant_code_configured' =>
                $this->merchantCode() !== '',

            'webhook_secret_configured' =>
                trim($this->webhookSecret()) !== '',

            'webhook_url' =>
                $this->webhookUrl(),

            'webhook_url_valid' =>
                $this->validWebhookUrl(),

            'mobile_money_enabled' =>
                $this->mobileMoneyEnabled(),

            'card_enabled' =>
                $this->cardEnabled(),

            'supported_currencies' =>
                $this->supportedCurrencies(),

            'mobile_money_endpoint' =>
                $this->mobileMoneyEndpoint(),

            'configured' =>
                $this->isConfigured(),

            'ready_for_mobile_money' =>
                $this->isConfigured()

                && $this->mobileMoneyEnabled()

                && $this->validWebhookUrl(),

            'persistent_idempotency_key_supported' =>
                true,

            'legacy_idempotency_key_supported' =>
                true,

            'idempotency_key_validation' =>
                true,

            'maximum_idempotency_key_length' =>
                128,

            'automatic_debit_retry' =>
                false,

            'production_environment_required' =>
                true,

            'tls_verification_enabled' =>
                true,

            'http_redirects_allowed' =>
                false,

            'independent_status_verification_available' =>
                true,

            'direct_financial_confirmation' =>
                false,

            'direct_license_generation' =>
                false,

            'direct_loyalty_reward' =>
                false,

            'direct_email_sending' =>
                false,

        ];
    }
}