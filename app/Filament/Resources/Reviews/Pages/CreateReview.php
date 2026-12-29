<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Order;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateReview extends CreateRecord
{
    protected static string $resource =
        ReviewResource::class;

    // ============================================
    // VALIDATION DE LA COMMANDE
    // ============================================

    protected function mutateFormDataBeforeCreate(
        array $data
    ): array {

        $order = Order::query()

            ->eligibleForReview()

            ->find($data['order_id'] ?? null);

        if (!$order) {

            throw ValidationException::withMessages([

                'data.order_id' =>

                    app()->getLocale() === 'en'

                        ? 'This order is not eligible for a review.'

                        : 'Cette commande ne permet pas de créer un avis.',

            ]);
        }

        // Association obligatoire côté serveur.

        $data['order_id'] = $order->getKey();

        $data['user_id'] = $order->user_id;

        return $data;
    }
}