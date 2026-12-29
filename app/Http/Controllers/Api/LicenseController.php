<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class LicenseController extends Controller
{
    // ============================================
    // REPONSE JSON SECURISEE
    // ============================================

    private function respond(
        array $data,
        int $status = 200
    ): JsonResponse {

        return response()

            ->json($data, $status)

            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            )

            ->header(
                'Pragma',
                'no-cache'
            )

            ->header(
                'X-Content-Type-Options',
                'nosniff'
            );
    }

    // ============================================
    // VERIFICATION ET ACTIVATION DE LA LICENCE
    // ============================================

    public function verify(
        Request $request
    ): JsonResponse {

        $locale = $request->input(
            'locale',
            app()->getLocale()
        );

        $isFrench = $locale !== 'en';

        // ========================================
        // VALIDATION DES INFORMATIONS
        // ========================================

        $validated = $request->validate([

            'code' => [

                'required',

                'string',

                'max:100',

            ],

            'machineId' => [

                'required',

                'string',

                'max:255',

            ],

            'locale' => [

                'nullable',

                'in:fr,en',

            ],

        ]);

        $code = strtoupper(
            trim($validated['code'])
        );

        $machineId = trim(
            $validated['machineId']
        );

        if (

            $code === ''

            || $machineId === ''

            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $code
            )

            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $machineId
            )

        ) {

            return $this->respond([

                'success' => false,

                'message' => $isFrench

                    ? 'Informations de licence invalides.'

                    : 'Invalid license information.',

            ], 422);
        }

        try {

            return DB::transaction(function () use (

                $code,

                $machineId,

                $isFrench

            ): JsonResponse {

                // ====================================
                // RECHERCHE DE LA LICENCE
                // ====================================

                $license = License::query()

                    ->where(
                        'license_key',
                        $code
                    )

                    ->first();

                if (!$license) {

                    return $this->respond([

                        'success' => false,

                        'message' => $isFrench

                            ? 'Code de licence introuvable.'

                            : 'License key not found.',

                    ], 404);
                }

                // ====================================
                // VERROUILLAGE DE LA COMMANDE
                // ====================================

                $order = Order::query()

                    ->whereKey(
                        $license->order_id
                    )

                    ->lockForUpdate()

                    ->first();

                if (!$order) {

                    return $this->respond([

                        'success' => false,

                        'message' => $isFrench

                            ? 'Licence invalide.'

                            : 'Invalid license.',

                    ], 404);
                }

                // ====================================
                // VERROUILLAGE DE LA LICENCE
                // ====================================

                $license = License::query()

                    ->whereKey(
                        $license->getKey()
                    )

                    ->where(
                        'order_id',
                        $order->getKey()
                    )

                    ->where(
                        'license_key',
                        $code
                    )

                    ->lockForUpdate()

                    ->first();

                if (

                    !$license

                    || $license->license_key !== $code

                ) {

                    return $this->respond([

                        'success' => false,

                        'message' => $isFrench

                            ? 'Licence invalide.'

                            : 'Invalid license.',

                    ], 404);
                }

                // Utiliser la commande deja verrouillee.

                $license->setRelation(
                    'order',
                    $order
                );

                // ====================================
                // BLOCAGE GLOBAL
                // ====================================

                if ($license->isBlocked()) {

                    return $this->respond([

                        'success' => false,

                        'blocked' => true,

                        'message' => $isFrench

                            ? 'Cette licence est bloquée. Veuillez contacter le support GESTPHAR.'

                            : 'This license is blocked. Please contact GESTPHAR support.',

                    ], 403);
                }

                // ====================================
                // VERIFICATION DU PAIEMENT
                // ====================================

                if ($license->isExpired()) {
                    return $this->respond(['success' => false, 'message' => $isFrench ? 'Licence expirée.' : 'License expired.'], 403);
                }

                if (!$license->isActive()) {

                    return $this->respond([

                        'success' => false,

                        'message' => $isFrench

                            ? 'Cette licence ne dispose pas d’un paiement confirmé.'

                            : 'This license does not have a confirmed payment.',

                    ], 403);
                }

                // ====================================
                // VERIFICATION DE LA STATION
                // ====================================

                if (
                    $license->isMachineBlocked(
                        $machineId
                    )
                ) {

                    return $this->respond([

                        'success' => false,

                        'blocked' => true,

                        'message' => $isFrench

                            ? 'Cette station est bloquée. Veuillez contacter l’administrateur GESTPHAR.'

                            : 'This workstation is blocked. Please contact the GESTPHAR administrator.',

                    ], 403);
                }

                // ====================================
                // PREMIERE ACTIVATION
                // ====================================

                if ($license->machine_id === null) {

                    $activated = License::query()

                        ->whereKey(
                            $license->getKey()
                        )

                        ->where(
                            'order_id',
                            $order->getKey()
                        )

                        ->where(
                            'license_key',
                            $code
                        )

                        ->whereNull(
                            'machine_id'
                        )

                        ->update([

                            'machine_id' =>
                                $machineId,

                            'activated_at' =>
                                now(),

                        ]);

                    if ($activated === 1) {

                        return $this->respond([

                            'success' => true,

                            'message' => $isFrench

                                ? 'Licence activée avec succès sur ce PC.'

                                : 'License successfully activated on this computer.',

                            'licence' => [

                                'code' =>
                                    $license->license_key,

                                'email' =>
                                    $order->email,

                            ],

                        ]);
                    }

                    $license->refresh();
                }

                // ====================================
                // REINSTALLATION SUR LA MEME STATION
                // ====================================

                if (

                    $license->machine_id === $machineId

                    && $license->license_key === $code

                ) {

                    return $this->respond([

                        'success' => true,

                        'message' => $isFrench

                            ? 'Licence déjà active sur ce PC.'

                            : 'License already active on this computer.',

                        'licence' => [

                            'code' =>
                                $license->license_key,

                            'email' =>
                                $order->email,

                        ],

                    ]);
                }

                // ====================================
                // TENTATIVE SUR UNE AUTRE STATION
                // ====================================

                return $this->respond([

                    'success' => false,

                    'message' => $isFrench

                        ? 'Cette licence est déjà activée sur un autre ordinateur. Veuillez la réinitialiser sur notre site ou contacter le support.'

                        : 'This license is already activated on another computer. Please reset it on our website or contact support.',

                ], 403);

            }, 3);

        } catch (Throwable $exception) {

            // Ne jamais enregistrer les cles
            // ou les identifiants des stations.

            Log::error(

                'GESTPHAR license verification failed',

                [

                    'exception' =>
                        get_class($exception),

                ]

            );

            return $this->respond([

                'success' => false,

                'message' => $isFrench

                    ? 'Le service de vérification est temporairement indisponible. Veuillez réessayer.'

                    : 'The verification service is temporarily unavailable. Please try again.',

            ], 503);
        }
    }
}