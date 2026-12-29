<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewCustomer extends ViewRecord
{
    protected static string $resource =
        CustomerResource::class;

    // ============================================
    // TRADUCTIONS
    // ============================================

    private static function tr(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    // ============================================
    // TITRE
    // ============================================

    public function getTitle(): string
    {
        return self::tr(
            'Fiche client',
            'Customer profile'
        ) . ' — ' . $this->getRecord()->name;
    }

    // ============================================
    // DESCRIPTION
    // ============================================

    public function getSubheading(): ?string
    {
        return self::tr(
            'Vue centralisée des activités commerciales, techniques et administratives du client.',
            'Centralized view of customer commercial, technical and administrative activities.'
        );
    }

    // ============================================
    // ACTIONS DE NAVIGATION
    // ============================================

    protected function getHeaderActions(): array
    {
        return [

            // Installations clientes.

            Action::make('installations')
                ->label(self::tr(
                    'Installations clientes',
                    'Customer installations'
                ))
                ->icon('heroicon-o-computer-desktop')
                ->color('primary')
                ->url(fn (): string =>
                    CustomerResource::getUrl(
                        'installations',
                        [
                            'record' => $this->getRecord(),
                        ]
                    )
                ),

            // Stations bloquees.

            Action::make('blocked_machines')
                ->label(self::tr(
                    'Stations bloquées',
                    'Blocked workstations'
                ))
                ->icon('heroicon-o-lock-closed')
                ->color('warning')
                ->url(fn (): string =>
                    CustomerResource::getUrl(
                        'blocked-machines',
                        [
                            'record' => $this->getRecord(),
                        ]
                    )
                ),

            // Historique des reinitialisations.

            Action::make('reset_logs')
                ->label(self::tr(
                    'Réinitialisations',
                    'Reset history'
                ))
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->url(fn (): string =>
                    CustomerResource::getUrl(
                        'reset-logs',
                        [
                            'record' => $this->getRecord(),
                        ]
                    )
                ),

            // Retour a l'annuaire.

            Action::make('back_to_customers')
                ->label(self::tr(
                    'Retour aux clients',
                    'Back to customers'
                ))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string =>
                    CustomerResource::getUrl('index')
                ),

        ];
    }
}