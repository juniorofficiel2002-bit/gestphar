<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Support\FeedbackNavigation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class ListReviews extends ListRecords
{
    protected static string $resource =
        ReviewResource::class;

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
                        ? 'New review'
                        : 'Nouvel avis'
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
                    'active' => 'reviews',
                ])

                ->columnSpanFull(),

            ...$schema->getComponents(),

        ]);
    }
}