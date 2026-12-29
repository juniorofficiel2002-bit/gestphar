<?php

namespace App\Filament\Support;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\Testimonials\TestimonialResource;

final class FeedbackNavigation
{
    public static function title(): string
    {
        return app()->getLocale() === 'en'
            ? 'Reviews and testimonials'
            : 'Avis et témoignages';
    }

    public static function tabs(): array
    {
        $english = app()->getLocale() === 'en';

        $tabs = [];

        if (ReviewResource::canAccess()) {

            $tabs[] = [

                'key' => 'reviews',

                'label' => $english
                    ? 'Customer reviews'
                    : 'Avis clients',

                'icon' => 'heroicon-o-star',

                'url' => ReviewResource::getUrl('index'),

            ];
        }

        if (TestimonialResource::canAccess()) {

            $tabs[] = [

                'key' => 'testimonials',

                'label' => $english
                    ? 'Testimonials'
                    : 'Témoignages',

                'icon' =>
                    'heroicon-o-chat-bubble-bottom-center-text',

                'url' =>
                    TestimonialResource::getUrl('index'),

            ];
        }

        return $tabs;
    }
}