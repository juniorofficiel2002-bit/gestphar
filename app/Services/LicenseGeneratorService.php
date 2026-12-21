<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LicenseGeneratorService
{
    /**
     * Générer une clé de licence unique.
     *
     * Format : GEST-XXXXXXXXXX
     */
    public function generate(): string
    {
        do {
            $key = 'GEST-' . strtoupper(Str::random(10));

        } while (
            License::where('license_key', $key)->exists()
        );

        return $key;
    }

    /**
     * Créer une licence pour une commande payée.
     *
     * Une commande ne doit posséder qu'une seule licence.
     */
    public function createForOrder(Order $order): License
    {
        return DB::transaction(function () use ($order) {

            // Recharger et verrouiller la commande.
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Vérifier le statut réel de la commande.
            if (!$lockedOrder->isPaid()) {

                throw ValidationException::withMessages([
                    'order' => app()->getLocale() === 'en'
                        ? 'A license can only be generated for a paid order.'
                        : 'Une licence ne peut être générée que pour une commande payée.',
                ]);
            }

            // Vérifier directement dans la base de données.
            $existingLicense = License::where(
                'order_id',
                $lockedOrder->id
            )->first();

            // Ne jamais remplacer une licence existante
            // lors d'une nouvelle confirmation de paiement.
            if ($existingLicense) {
                return $existingLicense;
            }

            // Créer la licence initiale.
            return License::create([

                'order_id' => $lockedOrder->id,

                'license_key' => $this->generate(),

                'machine_id' => null,

                'reset_count' => 0,

                'max_resets' => 3,

                'last_reset_at' => null,

                'activated_at' => null,

            ]);

        }, 3);
    }
}