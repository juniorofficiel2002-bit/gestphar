<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\LicenseGeneratorService;

class OrderObserver
{
    /**
     * Lorsqu'une commande est créée.
     */
    public function created(Order $order): void
    {
        if ($order->isPaid()) {

            $this->ensureLicenseExists($order);

        }
    }

    /**
     * Lorsqu'une commande est modifiée.
     */
    public function updated(Order $order): void
    {
        if (
            $order->wasChanged('status') &&
            $order->isPaid()
        ) {

            $this->ensureLicenseExists($order);

        }
    }

    /**
     * Vérifier et générer la licence si nécessaire.
     */
    private function ensureLicenseExists(Order $order): void
    {
        app(LicenseGeneratorService::class)
            ->createForOrder($order);
    }
}