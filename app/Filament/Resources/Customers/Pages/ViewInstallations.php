<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\ClientInstallation;
use App\Models\User;
use App\Services\CustomerService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViewInstallations extends Page implements HasTable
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
    // SECURITE ADMINISTRATIVE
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

    // ============================================
    // TITRE ET DESCRIPTION
    // ============================================

    public function getTitle(): string
    {
        return self::tr(
            'Installations clientes',
            'Customer installations'
        ) . ' — ' . $this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return self::tr(
            'Consultation des installations, de leur disponibilité et de leur dernier état technique connu.',
            'View installations, availability and their last known technical health.'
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
    // ETAT DU JETON
    // ============================================

    private static function tokenStatus(
        ClientInstallation $record
    ): string {

        if ($record->token_revoked_at !== null) {
            return 'revoked';
        }

        if ($record->hasValidToken()) {
            return 'valid';
        }

        if (
            $record->token_expires_at !== null
            && $record->token_expires_at->lessThanOrEqualTo(now())
        ) {
            return 'expired';
        }

        return 'invalid';
    }

    private static function tokenStatuses(): array
    {
        return [

            'valid' => self::tr(
                'Valide',
                'Valid'
            ),

            'expired' => self::tr(
                'Expiré',
                'Expired'
            ),

            'revoked' => self::tr(
                'Révoqué',
                'Revoked'
            ),

            'invalid' => self::tr(
                'Non valide',
                'Invalid'
            ),

        ];
    }

    // ============================================
    // INDICATEURS TECHNIQUES
    // ============================================

    private static function healthColumn(
        string $name,
        string $fr,
        string $en
    ): TextColumn {

        return TextColumn::make($name)

            ->label(self::tr($fr, $en))

            ->state(function (ClientInstallation $record) use ($name) {

                $value = $record->getAttribute($name);

                return match ($value) {

                    true => 'available',

                    false => 'unavailable',

                    default => 'unknown',

                };

            })

            ->formatStateUsing(fn ($state) =>
                match ($state) {

                    'available' => self::tr(
                        'OK',
                        'OK'
                    ),

                    'unavailable' => self::tr(
                        'Échec',
                        'Failed'
                    ),

                    default => self::tr(
                        'Non renseigné',
                        'Not reported'
                    ),

                }
            )

            ->badge()

            ->color(fn ($state) =>
                match ($state) {

                    'available' => 'success',

                    'unavailable' => 'danger',

                    default => 'gray',

                }
            )

            ->toggleable(
                isToggledHiddenByDefault: true
            );
    }

    // ============================================
    // TABLEAU DES INSTALLATIONS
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
                    ->installationsQuery($customer)
                    ->with('license.order');

            })

            ->defaultSort('last_seen_at', 'desc')

            ->columns([

                // ====================================
                // IDENTIFICATION
                // ====================================

                TextColumn::make('reference')
                    ->label(self::tr(
                        'Référence',
                        'Reference'
                    ))
                    ->searchable()
                    ->copyable()
                    ->limit(18)
                    ->toggleable(),

                TextColumn::make('installation_name')
                    ->label(self::tr(
                        'Installation',
                        'Installation'
                    ))
                    ->searchable()
                    ->weight('bold')
                    ->placeholder('—'),

                TextColumn::make('license_id')
                    ->label(self::tr(
                        'Licence ID',
                        'License ID'
                    ))
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('license.order.reference')
                    ->label(self::tr(
                        'Commande',
                        'Order'
                    ))
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // ENVIRONNEMENT LOGICIEL
                // ====================================

                TextColumn::make('application_version')
                    ->label('Version')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('operating_system')
                    ->label(self::tr(
                        'Système',
                        'Operating system'
                    ))
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('architecture')
                    ->label('Architecture')
                    ->badge()
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // DISPONIBILITE
                // ====================================

                TextColumn::make('availability')
                    ->label(self::tr(
                        'Disponibilité',
                        'Availability'
                    ))
                    ->state(function (ClientInstallation $record) {

                        if ($record->isDisabled()) {
                            return 'disabled';
                        }

                        if ($record->last_seen_at === null) {
                            return 'never_connected';
                        }

                        return $record->isOnline()
                            ? 'online'
                            : 'offline';

                    })
                    ->formatStateUsing(fn ($state) =>
                        match ($state) {

                            'online' => self::tr(
                                'En ligne',
                                'Online'
                            ),

                            'offline' => self::tr(
                                'Hors ligne',
                                'Offline'
                            ),

                            'disabled' => self::tr(
                                'Désactivée',
                                'Disabled'
                            ),

                            default => self::tr(
                                'Jamais connectée',
                                'Never connected'
                            ),

                        }
                    )
                    ->badge()
                    ->color(fn ($state) =>
                        match ($state) {

                            'online' => 'success',

                            'disabled' => 'danger',

                            'never_connected' => 'warning',

                            default => 'gray',

                        }
                    ),

                TextColumn::make('effective_health')
                    ->label(self::tr(
                        'État technique',
                        'Technical health'
                    ))
                    ->state(fn (ClientInstallation $record) =>
                        $record->effectiveHealthStatus()
                    )
                    ->formatStateUsing(fn ($state) =>
                        ClientInstallation::statuses()[$state]
                            ?? $state
                    )
                    ->badge()
                    ->color(fn ($state) =>
                        ClientInstallation::statusColors()[$state]
                            ?? 'gray'
                    ),

                // ====================================
                // INDICATEURS DE SANTE
                // ====================================

                self::healthColumn(
                    'database_available',
                    'Base de données',
                    'Database'
                ),

                self::healthColumn(
                    'storage_available',
                    'Stockage',
                    'Storage'
                ),

                self::healthColumn(
                    'network_available',
                    'Réseau',
                    'Network'
                ),

                self::healthColumn(
                    'backup_success',
                    'Sauvegarde',
                    'Backup'
                ),

                self::healthColumn(
                    'sync_success',
                    'Synchronisation',
                    'Synchronization'
                ),

                // ====================================
                // CONSENTEMENT
                // ====================================

                IconColumn::make('monitoring_consent')
                    ->label(self::tr(
                        'Consentement',
                        'Consent'
                    ))
                    ->state(fn (ClientInstallation $record) =>
                        $record->hasMonitoringConsent()
                    )
                    ->boolean(),

                TextColumn::make('monitoring_consent_at')
                    ->label(self::tr(
                        'Consentement accordé le',
                        'Consent granted at'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('monitoring_consent_revoked_at')
                    ->label(self::tr(
                        'Consentement retiré le',
                        'Consent withdrawn at'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // AUTHENTIFICATION
                // ====================================

                IconColumn::make('is_enabled')
                    ->label(self::tr(
                        'Activée',
                        'Enabled'
                    ))
                    ->boolean(),

                TextColumn::make('token_status')
                    ->label(self::tr(
                        'État du jeton',
                        'Token status'
                    ))
                    ->state(fn (ClientInstallation $record) =>
                        self::tokenStatus($record)
                    )
                    ->formatStateUsing(fn ($state) =>
                        self::tokenStatuses()[$state]
                            ?? $state
                    )
                    ->badge()
                    ->color(fn ($state) =>
                        $state === 'valid'
                            ? 'success'
                            : 'danger'
                    )
                    ->toggleable(),

                TextColumn::make('token_expires_at')
                    ->label(self::tr(
                        'Expiration du jeton',
                        'Token expiration'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // HISTORIQUE TECHNIQUE
                // ====================================

                TextColumn::make('last_seen_at')
                    ->label(self::tr(
                        'Dernière activité',
                        'Last activity'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('last_health_report_at')
                    ->label(self::tr(
                        'Dernier rapport de santé',
                        'Last health report'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('last_error_at')
                    ->label(self::tr(
                        'Dernière erreur',
                        'Last error'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('last_backup_at')
                    ->label(self::tr(
                        'Dernière sauvegarde',
                        'Last backup'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('last_sync_at')
                    ->label(self::tr(
                        'Dernière synchronisation',
                        'Last synchronization'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('registered_at')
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

                SelectFilter::make('availability')
                    ->label(self::tr(
                        'Disponibilité',
                        'Availability'
                    ))
                    ->options([

                        'online' => self::tr(
                            'En ligne',
                            'Online'
                        ),

                        'offline' => self::tr(
                            'Hors ligne',
                            'Offline'
                        ),

                        'never_connected' => self::tr(
                            'Jamais connectées',
                            'Never connected'
                        ),

                        'disabled' => self::tr(
                            'Désactivées',
                            'Disabled'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match ($data['value'] ?? null) {

                            'online' =>
                                $query->online(),

                            'offline' =>
                                $query->offline(),

                            'never_connected' =>
                                $query->enabled()
                                    ->whereNull('last_seen_at'),

                            'disabled' =>
                                $query->disabled(),

                            default => $query,

                        };

                    }),

                SelectFilter::make('technical_health')
                    ->label(self::tr(
                        'État technique',
                        'Technical health'
                    ))
                    ->options(ClientInstallation::statuses())
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match ($data['value'] ?? null) {

                            'healthy' =>
                                $query->healthy(),

                            'degraded' =>
                                $query->degraded(),

                            'critical' =>
                                $query->critical(),

                            'offline' =>
                                $query->offline(),

                            'disabled' =>
                                $query->disabled(),

                            'unknown' =>
                                $query->enabled()
                                    ->where(function (Builder $query) {

                                        $query
                                            ->whereNull('last_seen_at')
                                            ->orWhere(function (Builder $query) {

                                                $query->online()
                                                    ->where(function (Builder $query) {

                                                        $query
                                                            ->whereNull('health_status')
                                                            ->orWhere('health_status', 'unknown');

                                                    });

                                            });

                                    }),

                            default => $query,

                        };

                    }),

                SelectFilter::make('consent_status')
                    ->label(self::tr(
                        'Consentement',
                        'Consent'
                    ))
                    ->options([

                        'granted' => self::tr(
                            'Accordé',
                            'Granted'
                        ),

                        'not_granted' => self::tr(
                            'Non accordé',
                            'Not granted'
                        ),

                        'withdrawn' => self::tr(
                            'Retiré',
                            'Withdrawn'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match ($data['value'] ?? null) {

                            'granted' =>
                                $query
                                    ->whereNotNull('monitoring_consent_at')
                                    ->whereNull('monitoring_consent_revoked_at'),

                            'not_granted' =>
                                $query
                                    ->whereNull('monitoring_consent_at')
                                    ->whereNull('monitoring_consent_revoked_at'),

                            'withdrawn' =>
                                $query
                                    ->whereNotNull('monitoring_consent_revoked_at'),

                            default => $query,

                        };

                    }),

                SelectFilter::make('application_version')
                    ->label('Version')
                    ->options(fn (): array =>
                        app(CustomerService::class)
                            ->installationsQuery($this->getRecord())
                            ->whereNotNull('application_version')
                            ->distinct()
                            ->orderBy('application_version')
                            ->pluck(
                                'application_version',
                                'application_version'
                            )
                            ->all()
                    ),

                SelectFilter::make('operating_system')
                    ->label(self::tr(
                        'Système',
                        'Operating system'
                    ))
                    ->options(fn (): array =>
                        app(CustomerService::class)
                            ->installationsQuery($this->getRecord())
                            ->whereNotNull('operating_system')
                            ->distinct()
                            ->orderBy('operating_system')
                            ->pluck(
                                'operating_system',
                                'operating_system'
                            )
                            ->all()
                    ),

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
                'Aucune installation',
                'No installations'
            ))

            ->emptyStateDescription(self::tr(
                'Aucune installation cliente enregistrée.',
                'No customer installations have been registered.'
            ))

            ->emptyStateIcon(
                'heroicon-o-computer-desktop'
            );
    }
}