<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Support\TrashAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditTestimonial extends EditRecord
{
    protected static string $resource =
        TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [

            ViewAction::make(),

            TrashAction::make()

                ->successRedirectUrl(
                    fn (): string =>
                        TestimonialResource::getUrl('index')
                ),

        ];
    }
}