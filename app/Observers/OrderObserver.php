<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\LicenseGeneratorService;

class OrderObserver
{
    public function updated(Order $order): void
    {
        // Si le statut vient de passer à "paid" et qu'aucune licence n'existe
        if ($order->wasChanged('status') && $order->status === 'paid' && !$order->license) {
            app(LicenseGeneratorService::class)->createForOrder($order);
        }
    }
}