<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\BlockedMachine;
use App\Models\User;
use App\Services\CustomerService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViewBlockedMachines extends Page implements HasTable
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
            'Stations bloquées',
            'Blocked workstations'
        ) . ' — ' . $this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return self::tr(
            'Historique des blocages et déblocages des stations du client.',
            'History of workstation blocking and unlocking.'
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
    // TABLEAU DES STATIONS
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
                    ->blockedMachinesQuery($customer)
                    ->with('license.order');

            })

            ->defaultSort('blocked_at', 'desc')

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
                        'Commande',
                        'Order'
                    ))
                    ->searchable()
                    ->placeholder('—'),

                // Identifiant de machine masque.

                TextColumn::make('masked_machine')
                    ->label(self::tr(
                        'Station',
                        'Workstation'
                    ))
                    ->state(function (
                        BlockedMachine $record
                    ): string {

                        $machine = (string) $record->machine_id;

                        if ($machine === '') {
                            return '—';
                        }

                        if (mb_strlen($machine) <= 4) {
                            return '••••';
                        }

                        return '••••-'
                            . mb_substr($machine, -4);

                    }),

                TextColumn::make('blocking_status')
                    ->label(self::tr(
                        'Statut',
                        'Status'
                    ))
                    ->state(fn (BlockedMachine $record) =>
                        $record->unlocked_at === null
                            ? self::tr('Bloquée', 'Blocked')
                            : self::tr('Débloquée', 'Unlocked')
                    )
                    ->badge()
                    ->color(fn (BlockedMachine $record) =>
                        $record->unlocked_at === null
                            ? 'danger'
                            : 'success'
                    ),

                TextColumn::make('reason')
                    ->label(self::tr(
                        'Motif du blocage',
                        'Blocking reason'
                    ))
                    ->limit(80)
                    ->wrap()
                    ->placeholder('—'),

                TextColumn::make('blocked_at')
                    ->label(self::tr(
                        'Date du blocage',
                        'Blocking date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('unlocked_at')
                    ->label(self::tr(
                        'Date du déblocage',
                        'Unlocking date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label(self::tr(
                        'Enregistrement',
                        'Registration'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                SelectFilter::make('blocking_status')
                    ->label(self::tr(
                        'Statut du blocage',
                        'Blocking status'
                    ))
                    ->options([

                        'blocked' => self::tr(
                            'Stations bloquées',
                            'Blocked workstations'
                        ),

                        'unlocked' => self::tr(
                            'Stations débloquées',
                            'Unlocked workstations'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match ($data['value'] ?? null) {

                            'blocked' =>
                                $query->whereNull('unlocked_at'),

                            'unlocked' =>
                                $query->whereNotNull('unlocked_at'),

                            default => $query,

                        };

                    }),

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
                'Aucune station bloquée',
                'No blocked workstations'
            ))

            ->emptyStateDescription(self::tr(
                'Aucun historique de blocage pour ce client.',
                'No workstation blocking history for this customer.'
            ))

            ->emptyStateIcon('heroicon-o-computer-desktop');
    }
}