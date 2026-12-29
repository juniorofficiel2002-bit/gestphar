<?php

namespace App\Filament\Schemas;

use App\Services\SettingsService;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;

class ClientInstallationSettings
{
    private static function tr(
        string $fr,
        string $en
    ): string {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    public static function defaults(): array
    {
        return [
            'desktop_monitoring_enabled' => false,
            'desktop_health_reporting_enabled' => false,
            'desktop_diagnostics_enabled' => false,
            'desktop_report_interval_seconds' => 300,
            'desktop_offline_threshold_minutes' => 15,
            'desktop_report_rate_limit' => 30,
            'desktop_report_rate_window_seconds' => 60,
            'desktop_report_max_size_kb' => 16,
            'desktop_token_lifetime_days' => 30,
        ];
    }

    public static function values(): array
    {
        $settings = app(SettingsService::class);

        $values = [];

        foreach (self::defaults() as $key => $default) {

            $values[$key] = match (true) {

                is_bool($default) =>
                    $settings->boolean($key, $default),

                is_int($default) =>
                    $settings->integer($key, $default),

                default =>
                    $settings->get($key, $default),

            };
        }

        return $values;
    }

    public static function tab(): Tab
    {
        return Tab::make(
            self::tr(
                'Installations clientes',
                'Client installations'
            )
        )
            ->icon('heroicon-o-computer-desktop')

            ->schema([

                self::monitoringSection(),

                self::communicationSection(),

                self::protectionSection(),

                self::authenticationSection(),

            ]);
    }

    private static function monitoringSection(): Section
    {
        return Section::make(
            self::tr(
                'Supervision',
                'Monitoring'
            )
        )
            ->icon('heroicon-o-signal')

            ->schema([

                Toggle::make('desktop_monitoring_enabled')

                    ->label(
                        self::tr(
                            'Activer la supervision',
                            'Enable monitoring'
                        )
                    )

                    ->columnSpanFull(),

                Toggle::make('desktop_health_reporting_enabled')

                    ->label(
                        self::tr(
                            'Rapports de fonctionnement',
                            'Health reports'
                        )
                    )

                    ->helperText(
                        self::tr(
                            'Service non disponible.',
                            'Service unavailable.'
                        )
                    ),

                Toggle::make('desktop_diagnostics_enabled')

                    ->label(
                        self::tr(
                            'Diagnostics techniques',
                            'Technical diagnostics'
                        )
                    )

                    ->helperText(
                        self::tr(
                            'Service non disponible.',
                            'Service unavailable.'
                        )
                    ),

            ])

            ->columns(2);
    }

    private static function communicationSection(): Section
    {
        return Section::make(
            self::tr(
                'Communication',
                'Communication'
            )
        )

            ->icon('heroicon-o-arrow-path')

            ->schema([

                TextInput::make(
                    'desktop_report_interval_seconds'
                )

                    ->label(
                        self::tr(
                            'Intervalle des rapports',
                            'Report interval'
                        )
                    )

                    ->numeric()
                    ->rules(['integer'])
                    ->minValue(10)
                    ->maxValue(86400)
                    ->required()

                    ->suffix(
                        self::tr(
                            'secondes',
                            'seconds'
                        )
                    )

                    ->helperText(
                        self::tr(
                            'Service non disponible.',
                            'Service unavailable.'
                        )
                    ),

                TextInput::make(
                    'desktop_offline_threshold_minutes'
                )

                    ->label(
                        self::tr(
                            'Détection hors ligne',
                            'Offline detection'
                        )
                    )

                    ->numeric()
                    ->rules(['integer'])
                    ->minValue(1)
                    ->maxValue(10080)
                    ->required()
                    ->suffix('min'),

            ])

            ->columns(2);
    }

    private static function protectionSection(): Section
    {
        return Section::make(
            self::tr(
                'Protection',
                'Protection'
            )
        )

            ->icon('heroicon-o-shield-check')

            ->schema([

                TextInput::make(
                    'desktop_report_rate_limit'
                )

                    ->label(
                        self::tr(
                            'Nombre maximal de requêtes',
                            'Maximum requests'
                        )
                    )

                    ->numeric()
                    ->rules(['integer'])
                    ->minValue(1)
                    ->maxValue(600)
                    ->required(),

                TextInput::make(
                    'desktop_report_rate_window_seconds'
                )

                    ->label(
                        self::tr(
                            'Fenêtre de limitation',
                            'Rate limit window'
                        )
                    )

                    ->numeric()
                    ->rules(['integer'])
                    ->minValue(1)
                    ->maxValue(3600)
                    ->required()

                    ->suffix(
                        self::tr(
                            'secondes',
                            'seconds'
                        )
                    ),

                TextInput::make(
                    'desktop_report_max_size_kb'
                )

                    ->label(
                        self::tr(
                            'Taille maximale des rapports',
                            'Maximum report size'
                        )
                    )

                    ->numeric()
                    ->rules(['integer'])
                    ->minValue(1)
                    ->maxValue(256)
                    ->required()

                    ->suffix(
                        self::tr(
                            'Ko',
                            'KB'
                        )
                    ),

            ])

            ->columns(2);
    }

    private static function authenticationSection(): Section
    {
        return Section::make(
            self::tr(
                'Authentification',
                'Authentication'
            )
        )

            ->icon('heroicon-o-key')

            ->schema([

                TextInput::make(
                    'desktop_token_lifetime_days'
                )

                    ->label(
                        self::tr(
                            'Validité des jetons',
                            'Token lifetime'
                        )
                    )

                    ->numeric()
                    ->rules(['integer'])
                    ->minValue(1)
                    ->maxValue(365)
                    ->required()

                    ->suffix(
                        self::tr(
                            'jours',
                            'days'
                        )
                    )

                    ->helperText(
                        self::tr(
                            'Applicable aux nouveaux jetons.',
                            'Applies to new tokens.'
                        )
                    ),

            ])

            ->columns(2);
    }
}