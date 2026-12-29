<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReportApplicationErrorRequest;
use App\Models\ApplicationError;
use App\Models\ClientInstallation;
use App\Services\ApplicationErrorService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class ClientErrorController extends Controller
{
    public function __construct(
        private readonly ApplicationErrorService $errors
    ) {
    }

    // ============================================
    // RECEPTION DES RAPPORTS TECHNIQUES
    // ============================================

    public function store(
        ReportApplicationErrorRequest $request
    ): JsonResponse {

        $installation = $request->installation();

        $data = $request->technicalData();

        // Verification du catalogue technique.

        $allowedCodes = config(
            'monitoring.error_codes.' . $data['category'],
            []
        );

        if (!in_array(
            $data['error_code'],
            $allowedCodes,
            true
        )) {

            return $this->failure(
                'UNSUPPORTED_ERROR_CODE',
                422
            );
        }

        try {

            return DB::transaction(function () use (
                $installation,
                $data,
                $request
            ): JsonResponse {

                // Verrouillage de l'installation.

                $installation = ClientInstallation::query()
                    ->with('license.order')
                    ->lockForUpdate()
                    ->findOrFail($installation->id);

                // Verification des autorisations.

                if (
                    !$installation->matchesToken(
                        (string) $request->bearerToken()
                    )
                    || !$installation->canReportErrors()
                ) {

                    return $this->failure(
                        'REPORTING_NOT_AUTHORIZED',
                        403
                    );
                }

                // Protection contre les doublons.

                $existing = DB::table('client_error_reports')

                    ->where(
                        'client_installation_id',
                        $installation->id
                    )

                    ->where(
                        'report_id',
                        $data['report_id']
                    )

                    ->first();

                if ($existing) {

                    return $this->success([

                        'duplicate' => true,

                        'report_id' => $data['report_id'],

                    ]);
                }

                // Identification du client.

                $license = $installation->license;

                $order = $license?->order;

                if (!$license || !$order) {

                    return $this->failure(
                        'INSTALLATION_UNAUTHORIZED',
                        403
                    );
                }

                // Collecte avec resultat detaille.

                $result = $this->errors->recordWithResult([

                    'source' =>
                        ApplicationError::SOURCE_DESKTOP,

                    'level' =>
                        $data['level'],

                    'category' =>
                        $data['category'],

                    'error_code' =>
                        $data['error_code'],

                    'title' =>
                        $data['error_code'],

                    'application_version' =>
                        $data['application_version'],

                    'environment' =>
                        'desktop',

                    'user_id' =>
                        $order->user_id,

                    'license_id' =>
                        $license->id,

                    'installation_reference' =>
                        $installation->reference,

                    'metadata' =>
                        $data['metadata'] ?? [],

                ]);

                // Verification du resultat.

                $filtered = $result['status']
                    === ApplicationErrorService::RESULT_FILTERED;

                $recorded = $result['status']
                    === ApplicationErrorService::RESULT_RECORDED;

                $error = $result['error'];

                if (
                    !$filtered
                    && (
                        !$recorded
                        || !($error instanceof ApplicationError)
                    )
                ) {

                    throw new \RuntimeException(
                        'TECHNICAL_REPORT_COLLECTION_FAILED'
                    );
                }

                // Memorisation du rapport.

                DB::table('client_error_reports')->insert([

                    'client_installation_id' =>
                        $installation->id,

                    'application_error_id' =>
                        $error?->id,

                    'report_id' =>
                        $data['report_id'],

                    'occurred_at' =>
                        CarbonImmutable::parse(
                            $data['occurred_at']
                        )->utc(),

                    'received_at' => now(),

                    'created_at' => now(),

                    'updated_at' => now(),

                ]);

                // Actualisation de l'installation.

                $installation->forceFill([

                    'application_version' =>
                        $data['application_version'],

                    'last_seen_at' =>
                        now(),

                    'last_error_at' =>
                        now(),

                ])->save();

                // Rapport volontairement filtre.

                if ($filtered) {

                    return $this->success([

                        'duplicate' => false,

                        'filtered' => true,

                        'recorded' => false,

                        'reason' => $result['reason'],

                        'report_id' => $data['report_id'],

                        'received_at' =>
                            now()->toIso8601String(),

                    ]);
                }

                // Rapport enregistre.

                return $this->success([

                    'duplicate' => false,

                    'filtered' => false,

                    'recorded' => true,

                    'report_id' =>
                        $data['report_id'],

                    'error_reference' =>
                        $error->reference,

                    'received_at' =>
                        now()->toIso8601String(),

                ], 201);

            }, 3);

        } catch (Throwable $exception) {

            error_log(
                '[GESTPHAR] Client error report failed: '
                . get_class($exception)
            );

            return $this->failure(
                'REPORT_SERVICE_UNAVAILABLE',
                503
            );
        }
    }

    // ============================================
    // REPONSE POSITIVE
    // ============================================

    private function success(
        array $data,
        int $status = 200
    ): JsonResponse {

        return response()->json([

            'success' => true,

            ...$data,

        ], $status)

            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }

    // ============================================
    // REPONSE D'ERREUR
    // ============================================

    private function failure(
        string $code,
        int $status
    ): JsonResponse {

        return response()->json([

            'success' => false,

            'error' => [

                'code' => $code,

            ],

        ], $status)

            ->header(
                'Cache-Control',
                'no-store, private'
            );
    }
}