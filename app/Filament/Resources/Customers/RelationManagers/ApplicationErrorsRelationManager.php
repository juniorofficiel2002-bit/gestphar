<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\ApplicationError;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ApplicationErrorsRelationManager extends RelationManager
{
    protected static string $relationship =
        'applicationErrors';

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

    public static function getTitle(
        Model $ownerRecord,
        string $pageClass
    ): string {

        return self::tr(
            'Incidents techniques',
            'Technical incidents'
        );
    }

    // ============================================
    // SECURITE
    // ============================================

    public static function canViewForRecord(
        Model $ownerRecord,
        string $pageClass
    ): bool {

        return auth()->check()

            && (bool) auth()->user()->is_admin

            && $ownerRecord instanceof User

            && !$ownerRecord->is_admin;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    // ============================================
    // TABLEAU DES INCIDENTS
    // ============================================

    public function table(Table $table): Table
    {
        return $table

            ->recordTitleAttribute('reference')

            ->modifyQueryUsing(function (Builder $query): Builder {

                abort_unless(
                    self::canViewForRecord(
                        $this->getOwnerRecord(),
                        $this->getPageClass()
                    ),
                    403
                );

                return $query->with([

                    'assignedAdministrator',

                    'resolvedBy',

                ]);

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

                TextColumn::make('title')
                    ->label(self::tr(
                        'Incident',
                        'Incident'
                    ))
                    ->searchable()
                    ->wrap()
                    ->limit(80)
                    ->weight('bold'),

                // ====================================
                // CLASSIFICATION
                // ====================================

                TextColumn::make('source')
                    ->label(self::tr(
                        'Origine',
                        'Source'
                    ))
                    ->badge()
                    ->formatStateUsing(
                        fn (ApplicationError $record) =>
                            $record->sourceLabel()
                    ),

                TextColumn::make('level')
                    ->label(self::tr(
                        'Gravité',
                        'Severity'
                    ))
                    ->badge()
                    ->formatStateUsing(
                        fn (ApplicationError $record) =>
                            $record->levelLabel()
                    )
                    ->color(
                        fn (ApplicationError $record) =>
                            $record->levelColor()
                    ),

                TextColumn::make('category')
                    ->label(self::tr(
                        'Catégorie',
                        'Category'
                    ))
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('error_code')
                    ->label(self::tr(
                        'Code erreur',
                        'Error code'
                    ))
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                // ====================================
                // STATUT
                // ====================================

                TextColumn::make('status')
                    ->label(self::tr(
                        'Statut',
                        'Status'
                    ))
                    ->badge()
                    ->formatStateUsing(
                        fn (ApplicationError $record) =>
                            $record->statusLabel()
                    )
                    ->color(
                        fn (ApplicationError $record) =>
                            $record->statusColor()
                    ),

                TextColumn::make('occurrences')
                    ->label('Occurrences')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) =>
                        (int) $state > 1
                            ? 'warning'
                            : 'gray'
                    ),

                // ====================================
                // ENVIRONNEMENT
                // ====================================

                TextColumn::make('application_version')
                    ->label('Version')
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('license_id')
                    ->label(self::tr(
                        'Licence ID',
                        'License ID'
                    ))
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('installation_reference')
                    ->label('Installation')
                    ->placeholder('—')
                    ->limit(18)
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                // ====================================
                // HISTORIQUE
                // ====================================

                TextColumn::make('first_seen_at')
                    ->label(self::tr(
                        'Première occurrence',
                        'First occurrence'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('last_seen_at')
                    ->label(self::tr(
                        'Dernière occurrence',
                        'Last occurrence'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                // ====================================
                // TRAITEMENT ADMINISTRATIF
                // ====================================

                TextColumn::make('assignedAdministrator.name')
                    ->label(self::tr(
                        'Responsable',
                        'Assigned administrator'
                    ))
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('resolvedBy.name')
                    ->label(self::tr(
                        'Traité par',
                        'Handled by'
                    ))
                    ->placeholder('—')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('resolved_at')
                    ->label(self::tr(
                        'Date de résolution',
                        'Resolution date'
                    ))
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                SelectFilter::make('source')
                    ->label(self::tr(
                        'Origine',
                        'Source'
                    ))
                    ->options(
                        ApplicationError::sources()
                    ),

                SelectFilter::make('level')
                    ->label(self::tr(
                        'Gravité',
                        'Severity'
                    ))
                    ->options(
                        ApplicationError::levels()
                    ),

                SelectFilter::make('status')
                    ->label(self::tr(
                        'Statut',
                        'Status'
                    ))
                    ->options(
                        ApplicationError::statuses()
                    ),

                SelectFilter::make('incident_priority')
                    ->label(self::tr(
                        'Priorité',
                        'Priority'
                    ))
                    ->options([

                        'unresolved' => self::tr(
                            'Non résolus',
                            'Unresolved'
                        ),

                        'critical' => self::tr(
                            'Critiques',
                            'Critical'
                        ),

                        'critical_unresolved' => self::tr(
                            'Critiques non résolus',
                            'Unresolved critical incidents'
                        ),

                        'resolved' => self::tr(
                            'Résolus',
                            'Resolved'
                        ),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        return match ($data['value'] ?? null) {

                            'unresolved' =>
                                $query->unresolved(),

                            'critical' =>
                                $query->critical(),

                            'critical_unresolved' =>
                                $query->critical()
                                    ->unresolved(),

                            'resolved' =>
                                $query->resolved(),

                            default => $query,

                        };

                    }),

                SelectFilter::make('category')
                    ->label(self::tr(
                        'Catégorie',
                        'Category'
                    ))
                    ->options(fn (): array =>
                        $this->getOwnerRecord()
                            ->applicationErrors()
                            ->whereNotNull('category')
                            ->distinct()
                            ->orderBy('category')
                            ->pluck('category', 'category')
                            ->all()
                    ),

                SelectFilter::make('application_version')
                    ->label('Version')
                    ->options(fn (): array =>
                        $this->getOwnerRecord()
                            ->applicationErrors()
                            ->whereNotNull('application_version')
                            ->distinct()
                            ->orderBy('application_version')
                            ->pluck(
                                'application_version',
                                'application_version'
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
                'Aucun incident technique',
                'No technical incidents'
            ))

            ->emptyStateDescription(self::tr(
                'Aucun incident technique associé à ce client.',
                'No technical incidents associated with this customer.'
            ))

            ->emptyStateIcon(
                'heroicon-o-shield-check'
            );
    }
}