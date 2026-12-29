<?php

namespace App\Filament\Resources\Translations\Tables;

use App\Models\Translation;
use App\Services\TranslationPlaceholderService;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TranslationsTable
{
    public static function configure(
        Table $table
    ): Table {

        return $table

            ->defaultSort('updated_at', 'desc')

            ->columns([

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('source_text')
                    ->label(tr('Texte français'))
                    ->searchable()
                    ->limit(100)
                    ->wrap()
                    ->weight('bold'),

                TextColumn::make('translated_text')
                    ->label(tr('Texte traduit'))
                    ->searchable()
                    ->limit(100)
                    ->wrap(),

                TextColumn::make('source_locale')
                    ->label(tr('Langue source'))
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) =>
                            config(
                                "translation.supported_locales.$state",
                                $state
                            )
                    )
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('target_locale')
                    ->label(tr('Langue cible'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(
                        fn ($state) =>
                            config(
                                "translation.supported_locales.$state",
                                $state
                            )
                    )
                    ->sortable(),

                TextColumn::make('provider')
                    ->label(tr('Fournisseur'))
                    ->badge()
                    ->formatStateUsing(
                        fn ($state) => match ($state) {

                            'google' => 'Google',

                            'manual' => tr('Manuel'),

                            default => $state ?? '—',

                        }
                    )
                    ->color(
                        fn ($state) =>
                            $state === 'manual'
                                ? 'success'
                                : 'info'
                    ),

                TextColumn::make('translation_type')
                    ->label(tr('Type'))
                    ->state(
                        fn (Translation $record): string =>
                            $record->is_manual
                                ? tr('Manuelle')
                                : tr('Automatique')
                    )
                    ->badge()
                    ->color(
                        fn (Translation $record): string =>
                            $record->is_manual
                                ? 'success'
                                : 'gray'
                    ),

                IconColumn::make('placeholders_valid')
                    ->label(tr('Intégrité'))
                    ->state(
                        fn (Translation $record): bool =>
                            app(
                                TranslationPlaceholderService::class
                            )->validate(
                                $record->source_text,
                                $record->translated_text
                            )
                    )
                    ->boolean(),

                TextColumn::make('translated_at')
                    ->label(tr('Date de traduction'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('updated_at')
                    ->label(tr('Dernière modification'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

            ])

            // ========================================
            // FILTRES
            // ========================================

            ->filters([

                SelectFilter::make('target_locale')
                    ->label(tr('Langue cible'))
                    ->options(
                        collect(
                            config(
                                'translation.supported_locales',
                                []
                            )
                        )
                            ->except([
                                config(
                                    'translation.source_locale',
                                    'fr'
                                ),
                            ])
                            ->all()
                    ),

                SelectFilter::make('provider')
                    ->label(tr('Fournisseur'))
                    ->options([

                        'google' => 'Google',

                        'manual' => tr('Manuel'),

                    ]),

                TernaryFilter::make('is_manual')
                    ->label(tr('Type de traduction'))
                    ->placeholder(tr('Toutes les traductions'))
                    ->trueLabel(tr('Traductions manuelles'))
                    ->falseLabel(tr('Traductions automatiques')),

            ])

            // ========================================
            // ACTIONS
            // ========================================

            ->headerActions([])

            ->recordActions([

                ViewAction::make()
                    ->label(tr('Consulter')),

                EditAction::make()
                    ->label(tr('Corriger')),

            ])

            ->toolbarActions([])

            // ========================================
            // PAGINATION
            // ========================================

            ->paginated([10, 25, 50, 100])

            ->defaultPaginationPageOption(25)

            // ========================================
            // ETAT VIDE
            // ========================================

            ->emptyStateHeading(
                tr('Aucune traduction enregistrée')
            )

            ->emptyStateDescription(
                tr('Les traductions générées automatiquement apparaîtront ici.')
            )

            ->emptyStateIcon('heroicon-o-language');
    }
}