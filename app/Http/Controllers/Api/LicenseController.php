<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlockedMachine;
use App\Models\License;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LicenseController extends Controller
{
    /**
     * Vérifier et activer une licence GESTPHAR.
     */
    public function verify(Request $request)
    {
        $locale = $request->input(
            'locale',
            app()->getLocale()
        );

        $isFrench = $locale !== 'en';

        // ============================================
        // VALIDATION DES INFORMATIONS
        // ============================================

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

        if ($code === '' || $machineId === '') {

            return response()->json([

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
            ) {

                // ====================================
                // RECHERCHE DE LA LICENCE
                // ====================================

                $license = License::where(
                    'license_key',
                    $code
                )->first();

                if (!$license) {

                    return response()->json([

                        'success' => false,

                        'message' => $isFrench
                            ? 'Code de licence introuvable.'
                            : 'License key not found.',

                    ], 404);
                }

                // Verrouiller la commande associée.

                $order = Order::whereKey(
                    $license->order_id
                )
                    ->lockForUpdate()
                    ->first();

                // Recharger et verrouiller la licence.

                $license = License::whereKey(
                    $license->id
                )
                    ->where('license_key', $code)
                    ->lockForUpdate()
                    ->first();

                if (!$license || !$order) {

                    return response()->json([

                        'success' => false,

                        'message' => $isFrench
                            ? 'Licence invalide.'
                            : 'Invalid license.',

                    ], 404);
                }

                // ====================================
                // VÉRIFICATION DU STATUT
                // ====================================

                if ($order->status === 'blocked') {

                    return response()->json([

                        'success' => false,

                        'blocked' => true,

                        'message' => $isFrench
                            ? 'Cette licence est bloquée. Veuillez contacter le support GESTPHAR.'
                            : 'This license is blocked. Please contact GESTPHAR support.',

                    ], 403);
                }

                if (!$order->isPaid()) {

                    return response()->json([

                        'success' => false,

                        'message' => $isFrench
                            ? 'Cette licence ne dispose pas d’un paiement confirmé.'
                            : 'This license does not have a confirmed payment.',

                    ], 403);
                }

                // ====================================
                // VÉRIFICATION DE LA STATION BLOQUÉE
                // ====================================

                $machineBlocked = BlockedMachine::where(
                    'license_id',
                    $license->id
                )
                    ->where('machine_id', $machineId)
                    ->whereNull('unlocked_at')
                    ->exists();

                if ($machineBlocked) {

                    return response()->json([

                        'success' => false,

                        'blocked' => true,

                        'message' => $isFrench
                            ? 'Cette station est bloquée. Veuillez contacter l’administrateur GESTPHAR.'
                            : 'This workstation is blocked. Please contact the GESTPHAR administrator.',

                    ], 403);
                }

                // ====================================
                // PREMIÈRE ACTIVATION
                // ====================================

                if ($license->machine_id === null) {

                    $activated = License::whereKey(
                        $license->id
                    )
                        ->where('license_key', $code)
                        ->whereNull('machine_id')
                        ->update([

                            'machine_id' => $machineId,

                            'activated_at' => now(),

                        ]);

                    if ($activated === 1) {

                        return response()->json([

                            'success' => true,

                            'message' => $isFrench
                                ? 'Licence activée avec succès sur ce PC.'
                                : 'License successfully activated on this computer.',

                            'licence' => [

                                'code' => $license->license_key,

                                'email' => $order->email,

                            ],

                        ]);
                    }

                    $license->refresh();
                }

                // ====================================
                // RÉINSTALLATION SUR LA MÊME STATION
                // ====================================

                if (
                    $license->machine_id === $machineId &&
                    $license->license_key === $code
                ) {

                    return response()->json([

                        'success' => true,

                        'message' => $isFrench
                            ? 'Licence déjà active sur ce PC.'
                            : 'License already active on this computer.',

                        'licence' => [

                            'code' => $license->license_key,

                            'email' => $order->email,

                        ],

                    ]);
                }

                // ====================================
                // TENTATIVE SUR UNE AUTRE STATION
                // ====================================

                return response()->json([

                    'success' => false,

                    'message' => $isFrench
                        ? 'Cette licence est déjà activée sur un autre ordinateur. Veuillez la réinitialiser sur notre site ou contacter le support.'
                        : 'This license is already activated on another computer. Please reset it on our website or contact support.',

                ], 403);

            }, 3);

        } catch (\Exception $e) {

            // Ne jamais enregistrer les clés de licence
            // ou les identifiants des stations dans les logs.

            Log::error(
                'GESTPHAR license verification failed',
                [
                    'exception' => get_class($e),
                ]
            );

            return response()->json([

                'success' => false,

                'message' => $isFrench
                    ? 'Le service de vérification est temporairement indisponible. Veuillez réessayer.'
                    : 'The verification service is temporarily unavailable. Please try again.',

            ], 503);
        }
    }
}