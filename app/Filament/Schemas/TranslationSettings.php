<?php

namespace App\Filament\Schemas;

use App\Services\TranslationSettingsService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;

class TranslationSettings
{
    // ============================================
    // VALEURS INITIALES
    // ============================================

    public static function defaults(): array
    {
        return TranslationSettingsService::defaults();
    }

    // ============================================
    // CHARGEMENT DES PARAMETRES
    // ============================================

    public static function values(): array
    {
        return app(
            TranslationSettingsService::class
        )->values();
    }

    // ============================================
    // INTERFACE ADMINISTRATIVE
    // ============================================

    public static function tab(): Tab
    {
        $settings = app(
            TranslationSettingsService::class
        );

        $limits = TranslationSettingsService::limits();

        return Tab::make(
            tr('Langues et traductions')
        )

            ->icon('heroicon-o-language')

            ->schema([

                // ====================================
                // ACTIVATION DU MOTEUR
                // ====================================

                Section::make(
                    tr('Traduction automatique')
                )

                    ->icon('heroicon-o-language')

                    ->description(
                        tr(
                            'Configurez la traduction automatique des contenus français de GESTPHAR.'
                        )
                    )

                    ->schema([

                        Toggle::make(
                            'translation_enabled'
                        )

                            ->label(
                                tr('Activer la traduction automatique')
                            )

                            ->helperText(

                                $settings->serverEnabled()

                                    ? tr(
                                        'Autorise la génération automatique des traductions manquantes.'
                                    )

                                    : tr(
                                        'La traduction externe est actuellement désactivée par la configuration du serveur.'
                                    )

                            )

                            ->columnSpanFull(),

                        Toggle::make(
                            'translation_async'
                        )

                            ->label(
                                tr('Traduction en arrière-plan')
                            )

                            ->helperText(
                                tr(
                                    'Évite de ralentir les pages pendant la génération des traductions.'
                                )
                            ),

                        Toggle::make(
                            'translation_log_failures'
                        )

                            ->label(
                                tr('Journaliser les échecs')
                            )

                            ->helperText(
                                tr(
                                    'Enregistre les erreurs techniques du fournisseur de traduction.'
                                )
                            ),

                    ])

                    ->columns(2),

                // ====================================
                // QUOTAS QUOTIDIENS
                // ====================================

                Section::make(
                    tr('Quotas de traduction')
                )

                    ->icon('heroicon-o-chart-bar')

                    ->description(
                        tr(
                            'Limitez la consommation du fournisseur externe afin de maîtriser les dépenses.'
                        )
                    )

                    ->schema([

                        TextInput::make(
                            'translation_daily_character_limit'
                        )

                            ->label(
                                tr('Caractères autorisés par jour')
                            )

                            ->numeric()

                            ->rules(['integer'])

                            ->minValue(0)

                            ->maxValue(
                                $limits['characters']
                            )

                            ->required()

                            ->helperText(
                                tr(
                                    'Une valeur de zéro interdit tout nouvel appel de traduction.'
                                )
                            ),

                        TextInput::make(
                            'translation_daily_request_limit'
                        )

                            ->label(
                                tr('Requêtes autorisées par jour')
                            )

                            ->numeric()

                            ->rules(['integer'])

                            ->minValue(0)

                            ->maxValue(
                                $limits['requests']
                            )

                            ->required(),

                        TextInput::make(
                            'translation_max_text_length'
                        )

                            ->label(
                                tr('Longueur maximale d’un texte')
                            )

                            ->numeric()

                            ->rules(['integer'])

                            ->minValue(1)

                            ->maxValue(
                                $limits['text_length']
                            )

                            ->suffix(
                                tr('caractères')
                            )

                            ->required()

                            ->columnSpanFull(),

                    ])

                    ->columns(2),

                // ====================================
                // SECURITE
                // ====================================

                Section::make(
                    tr('Sécurité du moteur de traduction')
                )

                    ->icon('heroicon-o-shield-check')

                    ->description(
                        tr(
                            'La clé API reste protégée dans la configuration du serveur. Les corrections manuelles sont conservées et le français reste la langue de secours.'
                        )
                    )

                    ->schema([])

                    ->columnSpanFull(),

            ]);
    }
}