<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientInstallation;
use App\Services\ClientAuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClientConsentController extends Controller
{
    public function __construct(
        private readonly ClientAuthenticationService $authentication
    ) {
    }

    /**
     * Enregistrer le consentement explicite du client.
     */
    public function grant(Request $request): JsonResponse
    {
        $request->validate([
            'consent' => ['required', 'accepted'],
        ]);

        [$reference, $token] = $this->credentials(
            $request
        );

        $this->authentication->grantConsent(
            $reference,
            $token
        );

        return response()->json([

            'success' => true,

            'monitoring_consent' => true,

        ])->header(
            'Cache-Control',
            'no-store, private'
        );
    }

    /**
     * Retirer le consentement a la supervision.
     *
     * Cette operation reste accessible lorsque
     * la supervision generale est desactivee.
     */
    public function revoke(Request $request): JsonResponse
    {
        [$reference, $token] = $this->credentials(
            $request
        );

        DB::transaction(function () use (
            $reference,
            $token
        ): void {

            $installation = ClientInstallation::query()
                ->where('reference', $reference)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $installation
                && hash_equals(
                    (string) $installation->token_hash,
                    hash('sha256', $token)
                ),
                401
            );

            if (
                $installation
                    ->monitoring_consent_revoked_at !== null
            ) {
                return;
            }

            $installation->forceFill([

                'monitoring_consent_revoked_at' => now(),

                'token_revoked_at' => now(),

            ])->save();

            \App\Models\AuditLog::query()->forceCreate([

                'user_id' => null,

                'action' => 'installation.consent_revoked',

                'subject_type' => 'ClientInstallation',

                'subject_id' => $installation->id,

                'description' =>
                    'Consentement a la supervision retire.',

                'metadata' => [
                    'installation_reference' =>
                        $installation->reference,
                ],

                'ip_address' => request()->ip(),

            ]);

        }, 3);

        return response()->json([

            'success' => true,

            'monitoring_consent' => false,

        ])->header(
            'Cache-Control',
            'no-store, private'
        );
    }

    /**
     * Recuperer les identifiants de supervision.
     */
    private function credentials(
        Request $request
    ): array {

        $reference = $request->header(
            'X-Installation-Reference'
        );

        $token = $request->bearerToken();

        abort_unless(

            is_string($reference)

            && Str::isUuid($reference)

            && is_string($token)

            && preg_match(
                '/^[a-f0-9]{64}$/D',
                $token
            ),

            401
        );

        return [$reference, $token];
    }
}