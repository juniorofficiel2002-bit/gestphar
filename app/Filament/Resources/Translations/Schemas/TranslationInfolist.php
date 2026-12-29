<?php

namespace App\Filament\Resources\Translations\Schemas;

use App\Models\Translation;
use App\Services\TranslationPlaceholderService;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TranslationInfolist
{
    public static function configure(
        Schema $schema
    ): Schema {

        return $schema->components([

            // ====================================
            // INFORMATIONS GENERALES
            // ====================================

            Section::make(
                tr('Informations de traduction')
            )
                ->icon('heroicon-o-language')

                ->schema([

                    TextEntry::make('id')
                        ->label('ID'),

                    TextEntry::make('source_locale')
                        ->label(tr('Langue source'))
                        ->badge(),

                    TextEntry::make('target_locale')
                        ->label(tr('Langue cible'))
                        ->badge()
                        ->color('info'),

                    TextEntry::make('provider')
                        ->label(tr('Fournisseur'))
                        ->badge()
                        ->formatStateUsing(
                            fn ($state) => match ($state) {

                                'google' => 'Google',

                                'manual' => tr('Manuel'),

                                default => $state ?? '—',

                            }
                        ),

                    IconEntry::make('is_manual')
                        ->label(tr('Correction manuelle'))
                        ->boolean(),

                    TextEntry::make('translated_at')
                        ->label(tr('Date de traduction'))
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('—'),

                ])
                ->columns(3)
                ->columnSpanFull(),

            // ====================================
            // TEXTES
            // ====================================

            Section::make(
                tr('Comparaison des textes')
            )
                ->icon('heroicon-o-document-duplicate')

                ->schema([

                    TextEntry::make('source_text')
                        ->label(tr('Texte français'))
                        ->copyable()
                        ->columnSpanFull(),

                    TextEntry::make('translated_text')
                        ->label(tr('Texte traduit'))
                        ->copyable()
                        ->columnSpanFull(),

                ])
                ->columnSpanFull(),

            // ====================================
            // INTEGRITE
            // ====================================

            Section::make(
                tr('Intégrité de la traduction')
            )
                ->icon('heroicon-o-shield-check')

                ->schema([

                    IconEntry::make('placeholders_valid')
                        ->label(tr('Variables conservées'))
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

                    TextEntry::make('source_characters')
                        ->label(tr('Caractères du texte original'))
                        ->state(
                            fn (Translation $record): int =>
                                mb_strlen($record->source_text)
                        )
                        ->numeric(),

                    TextEntry::make('translated_characters')
                        ->label(tr('Caractères du texte traduit'))
                        ->state(
                            fn (Translation $record): int =>
                                mb_strlen($record->translated_text)
                        )
                        ->numeric(),

                    TextEntry::make('source_hash')
                        ->label(tr('Empreinte du texte original'))
                        ->copyable()
                        ->columnSpanFull(),

                    TextEntry::make('created_at')
                        ->label(tr('Date de création'))
                        ->dateTime('d/m/Y H:i'),

                    TextEntry::make('updated_at')
                        ->label(tr('Dernière modification'))
                        ->dateTime('d/m/Y H:i'),

                ])
                ->columns(3)
                ->columnSpanFull(),

        ]);
    }
}