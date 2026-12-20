<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use Illuminate\Support\Str;

class LicenseGeneratorService
{
    /**
     * Génère une clé de licence unique au format GEST-XXXXXXXXXX
     */
    public function generate(): string
    {
        do {
            $key = 'GEST-' . strtoupper(Str::random(10));
        } while (License::where('license_key', $key)->exists());

        return $key;
    }

    /**
     * Crée une licence liée à une commande
     */
    public function createForOrder(Order $order): License
    {
        // Si une licence existe déjà pour cette commande, on la retourne
        if ($order->license) {
            return $order->license;
        }

        return License::create([
            'order_id' => $order->id,
            'license_key' => $this->generate(),
            'reset_count' => 0,
            'max_resets' => 3,
        ]);
    }
}