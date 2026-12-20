<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function verify(Request $request)
    {
        // 1. Validation de la requête entrante
        $validated = $request->validate([
            'code' => 'required|string',
            'machineId' => 'required|string',
        ]);

        $code = strtoupper(trim($validated['code']));
        $machineId = trim($validated['machineId']);

        // 2. Recherche de la licence
        $license = License::where('license_key', $code)->first();

        if (!$license) {
            return response()->json([
                'success' => false,
                'message' => 'Code de licence introuvable.'
            ], 404);
        }

        // 3. Vérification du statut de la commande associée
        if ($license->order->status !== 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Cette licence n\'est pas encore active (paiement en attente).'
            ], 403);
        }

        // 4. Vérification de la machine
        if ($license->machine_id === null) {
            // Première activation : on lie le PC
            $license->update([
                'machine_id' => $machineId,
                'activated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Licence activée avec succès sur ce PC.',
                'licence' => [
                    'code' => $license->license_key,
                    'email' => $license->order->email,
                ]
            ]);
        } elseif ($license->machine_id === $machineId) {
            // Réinstallation sur le même PC
            return response()->json([
                'success' => true,
                'message' => 'Licence déjà active sur ce PC.',
            ]);
        } else {
            // Tentative sur un autre PC
            return response()->json([
                'success' => false,
                'message' => 'Cette licence est déjà activée sur un autre ordinateur. Veuillez la réinitialiser sur notre site.'
            ], 403);
        }
    }
}