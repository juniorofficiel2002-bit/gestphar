<?php

namespace App\Services;

use Illuminate\Http\Request;
use JsonException;

class PaymentWebhookSecurityService
{
    public const MAX_BODY_BYTES = 16384;

    public const MAX_JSON_DEPTH = 16;

    public function __construct(
        private readonly SimplyPayeService $provider
    ) {
    }

    // ============================================
    // FORMAT DE RESULTAT
    // ============================================

    private function result(
        bool $valid,
        string $code,
        int $httpStatus,
        ?array $payload = null
    ): array {

        return [

            'valid' => $valid,

            'code' => $code,

            'http_status' => $httpStatus,

            'payload' => $payload,

        ];
    }

    // ============================================
    // VALIDATION DE LA METHODE HTTP
    // ============================================

    public function validMethod(
        Request $request
    ): bool {

        return $request->isMethod('POST');
    }

    // ============================================
    // VALIDATION HTTPS
    // ============================================

    public function validTransport(
        Request $request
    ): bool {

        if (!app()->environment('production')) {
            return true;
        }

        return $request->isSecure();
    }

    // ============================================
    // VALIDATION DU TYPE DE CONTENU
    // ============================================

    public function validContentType(
        Request $request
    ): bool {

        $contentType = strtolower(

            trim(

                explode(

                    ';',

                    (string) $request->header(
                        'Content-Type',
                        ''
                    )

                )[0]

            )

        );

        return $contentType === 'application/json';
    }

    // ============================================
    // VALIDATION DE LA TAILLE
    // ============================================

    public function validBodySize(
        string $body
    ): bool {

        $length = strlen($body);

        return

            $length > 0

            && $length <= self::MAX_BODY_BYTES;
    }

    // ============================================
    // VALIDATION DE LA SIGNATURE
    // ============================================

    public function validSignatureFormat(
        mixed $signature
    ): bool {

        if (!is_string($signature)) {
            return false;
        }

        return preg_match(

            '/\A(?:sha256=)?[a-fA-F0-9]{64}\z/',

            $signature

        ) === 1;
    }

    public function verifySignature(
        string $body,
        mixed $signature
    ): bool {

        if (!$this->validBodySize($body)) {
            return false;
        }

        if (!$this->validSignatureFormat($signature)) {
            return false;
        }

        return $this->provider
            ->verifyWebhookSignature(
                $body,
                $signature
            );
    }

    // ============================================
    // DECODAGE JSON
    // ============================================

    public function decodePayload(
        string $body
    ): ?array {

        if (!$this->validBodySize($body)) {
            return null;
        }

        if (!str_starts_with(
            ltrim($body),
            '{'
        )) {

            return null;
        }

        try {

            $payload = json_decode(

                $body,

                true,

                self::MAX_JSON_DEPTH,

                JSON_THROW_ON_ERROR
                    | JSON_BIGINT_AS_STRING

            );

            if (
                !is_array($payload)
                || empty($payload)
            ) {

                return null;
            }

            return $payload;

        } catch (JsonException) {

            return null;
        }
    }

    // ============================================
    // EMPREINTE DE LA REQUETE
    // ============================================

    public function fingerprint(
        string $body
    ): ?string {

        if (!$this->validBodySize($body)) {
            return null;
        }

        return hash(
            'sha256',
            'gestphar:simplypaye:webhook:v1:' . $body
        );
    }

    // ============================================
    // VALIDATION COMPLETE
    // ============================================

    public function validate(
        Request $request,
        mixed $signature
    ): array {

        if (!$this->validMethod($request)) {

            return $this->result(
                false,
                'WEBHOOK_METHOD_NOT_ALLOWED',
                405
            );
        }

        if (!$this->validTransport($request)) {

            return $this->result(
                false,
                'WEBHOOK_HTTPS_REQUIRED',
                403
            );
        }

        if (!$this->validContentType($request)) {

            return $this->result(
                false,
                'WEBHOOK_CONTENT_TYPE_INVALID',
                415
            );
        }

        $body = $request->getContent();

        if (!$this->validBodySize($body)) {

            return $this->result(
                false,
                'WEBHOOK_BODY_SIZE_INVALID',
                413
            );
        }

        if (!$this->verifySignature(
            $body,
            $signature
        )) {

            return $this->result(
                false,
                'WEBHOOK_AUTHENTICATION_FAILED',
                401
            );
        }

        $payload = $this->decodePayload($body);

        if ($payload === null) {

            return $this->result(
                false,
                'WEBHOOK_JSON_INVALID',
                400
            );
        }

        return $this->result(

            true,

            'WEBHOOK_AUTHENTICATED',

            200,

            $payload

        );
    }

    // ============================================
    // DIAGNOSTIC
    // ============================================

    public function configurationStatus(): array
    {
        return [

            'service_available' => true,

            'post_required' => true,

            'https_required_in_production' => true,

            'json_required' => true,

            'maximum_body_bytes' =>
                self::MAX_BODY_BYTES,

            'maximum_json_depth' =>
                self::MAX_JSON_DEPTH,

            'signature_required' => true,

            'signature_algorithm' => 'HMAC-SHA256',

            'raw_body_signature_verification' => true,

            'request_fingerprint_available' => true,

            'financial_confirmation_performed' => false,

            'external_request_performed' => false,

        ];
    }
}