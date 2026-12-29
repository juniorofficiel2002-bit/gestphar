<?php

namespace App\Filament\Resources\Translations\Schemas;

use App\Models\Translation;
use App\Services\TranslationPlaceholderService;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TranslationForm
{
    public static function configure(
        Schema $schema
    ): Schema {

        return $schema->components([

            // ====================================
            // TEXTE ORIGINAL
            // ====================================

            Section::make(
                tr('Texte original')
            )
                ->icon('heroicon-o-document-text')

                ->description(
                    tr('Le texte français original ne peut pas être modifié.')
                )

                ->schema([

                    TextInput::make('source_locale')
                        ->label(tr('Langue source'))
                        ->disabled()
                        ->dehydrated(false),

                    TextInput::make('target_locale')
                        ->label(tr('Langue cible'))
                        ->disabled()
                        ->dehydrated(false),

                    Textarea::make('source_text')
                        ->label(tr('Texte français'))
                        ->rows(6)
                        ->disabled()
                        ->dehydrated(false)
                        ->columnSpanFull(),

                ])
                ->columns(2)
                ->columnSpanFull(),

            // ====================================
            // CORRECTION MANUELLE
            // ====================================

            Section::make(
                tr('Correction manuelle')
            )
                ->icon('heroicon-o-pencil-square')

                ->description(
                    tr('Une correction manuelle est prioritaire sur la traduction automatique.')
                )

                ->schema([

                    Textarea::make('translated_text')
                        ->label(tr('Texte traduit'))
                        ->required()
                        ->rows(8)
                        ->maxLength(
                            (int) config(
                                'translation.max_text_length',
                                5000
                            ) * 3
                        )
                        ->helperText(
                            fn (?Translation $record): string =>
                                self::placeholderHelp($record)
                        )
                        ->columnSpanFull(),

                ])
                ->columnSpanFull(),

        ]);
    }

    private static function placeholderHelp(
        ?Translation $record
    ): string {

        if ($record === null) {
            return '';
        }

        $variables = app(
            TranslationPlaceholderService::class
        )->extract($record->source_text);

        if ($variables === []) {
            return tr('Aucune variable à conserver.');
        }

        return tr(
            'Variables obligatoires à conserver : :variables',
            [
                'variables' => implode(
                    ', ',
                    array_unique($variables)
                ),
            ]
        );
    }
}