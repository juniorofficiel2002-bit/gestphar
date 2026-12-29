<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use App\Services\CustomerService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViewResetLogs extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource =
        CustomerResource::class;

    protected string $view =
        'filament.resources.customers.pages.customer-history';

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
    // INITIALISATION ET SECURITE
    // ============================================

    public function mount(int|string $record): void
    {
        abort_unless(
            auth()->check()
            && (bool) auth()->user()->is_admin,
            403
        );

        $this->record = $this->resolveRecord($record);

        abort_unless(
            CustomerResource::canView($this->getRecord()),
            403
        );
    }

    public function getTitle(): string
    {
        return self::tr(
            'Historique des réinitialisations',
            'Reset history'
        ) . ' — ' . $this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return self::tr(
            'Historique des réinitialisations des licences du client.',
            'History of customer license resets.'
        );
    }

    // ============================================
    // NAVIGATION
    // ============================================

    protected function getHeaderActions(): array
    {
        return [

            Action::make('back_to_customer')
                ->label(self::tr(
                    'Retour à la fiche client',
                    'Back to customer profile'
                ))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string =>
                    CustomerResource::getUrl('view', [
                        'record' => $this->getRecord(),
                    ])
                ),

        ];
    }

    // ============================================
    // TABLEAU DES REINITIALISATIONS
    // ============================================

    public function table(Table $table): Table
    {
        return $table

            ->query(function (): Builder {

                $customer = $this->getRecord();

                abort_unless(
                    $customer instanceof User,
                    404
                );

                return app(CustomerService::class)
                    ->resetLogsQuery($customer)
                    ->with('license.order');

            })

            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('license_id')
                    ->label(self::tr(
                        'Licence ID',
                        'License ID'
                    ))
                    ->sortable(),

                TextColumn::make('license.order.reference')
                    ->label(self::tr(
                        'Commande associée',
                        'Associated order'
                    ))
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('reset_by')
                    ->label(self::tr(
                        'Réinitialisation effectuée par',
                        'Reset performed by'
                    ))
                    ->searchable()
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                TextColumn::make('ip_address')
                    ->label(self::tr(
                        'Adresse IP',
                        'IP address'
                    ))
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('created_at')
                    ->label(self::tr(
                        'Date de réinitialisation',
                        'Reset date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])

            // ========================================
            // CONSULTATION UNIQUEMENT
            // ========================================

            ->headerActions([])

            ->recordActions([])

            ->toolbarActions([])

            ->paginated([10, 25, 50, 100])

            ->defaultPaginationPageOption(10)

            ->emptyStateHeading(self::tr(
                'Aucune réinitialisation',
                'No resets'
            ))

            ->emptyStateDescription(self::tr(
                'Aucune réinitialisation enregistrée pour ce client.',
                'No license resets have been recorded for this customer.'
            ))

            ->emptyStateIcon('heroicon-o-arrow-path');
    }
}