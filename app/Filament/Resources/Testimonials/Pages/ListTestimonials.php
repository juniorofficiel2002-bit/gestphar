<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Support\FeedbackNavigation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class ListTestimonials extends ListRecords
{
    protected static string $resource =
        TestimonialResource::class;

    // ============================================
    // TITRE
    // ============================================

    public function getTitle(): string|Htmlable
    {
        return FeedbackNavigation::title();
    }

    // ============================================
    // ACTIONS
    // ============================================

    protected function getHeaderActions(): array
    {
        return [

            CreateAction::make()

                ->label(
                    app()->getLocale() === 'en'
                        ? 'New testimonial'
                        : 'Nouveau témoignage'
                ),

        ];
    }

    // ============================================
    // CONTENU DE LA PAGE
    // ============================================

    public function content(Schema $schema): Schema
    {
        $schema = parent::content($schema);

        return $schema->components([

            View::make(
                'components.gestphar-feedback-tabs'
            )

                ->viewData([
                    'active' => 'testimonials',
                ])

                ->columnSpanFull(),

            ...$schema->getComponents(),

        ]);
    }
}