<?php

namespace App\Filament\Schemas;

use App\Models\ApplicationError;
use App\Services\SettingsService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;

class MonitoringSettings
{
    // ============================================
    // TRADUCTION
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
    // VALEURS INITIALES
    // ============================================

    public static function defaults(): array
    {
        return [

            // Collecte generale.

            'error_logging_enabled' => true,

            'error_logging_client_enabled' => true,

            'error_logging_admin_enabled' => true,

            'error_logging_desktop_enabled' => false,

            'error_logging_api_enabled' => true,

            'error_logging_system_enabled' => true,

            'error_logging_minimum_level' =>
                ApplicationError::LEVEL_ERROR,

            'error_reopen_resolved' => true,

            // Conservation des journaux.

            'error_retention_enabled' => false,

            'error_retention_days' => 90,

            // Alertes techniques.

            'error_alerts_enabled' => false,

            'error_alert_threshold' => 10,

            'error_alert_cooldown_minutes' => 60,

            'error_alert_scan_interval_minutes' => 1,

            'error_retention_scan_interval_minutes' => 60,

            // Tableau de bord.

            'error_dashboard_refresh_seconds' => 0,

        ];
    }

    // ============================================
    // CHARGEMENT DES PARAMETRES
    // ============================================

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

    // ============================================
    // INTERFACE ADMINISTRATIVE
    // ============================================

    public static function tab(): Tab
    {
        return Tab::make(
            self::tr(
                'Supervision',
                'Monitoring'
            )
        )
            ->icon('heroicon-o-signal')
            ->schema([

                // =====================================
                // 01. COLLECTE GENERALE
                // =====================================

                Section::make(
                    self::tr(
                        'Centre de journalisation',
                        'Logging center'
                    )
                )
                    ->icon('heroicon-o-document-chart-bar')

                    ->description(
                        self::tr(
                            'Contrôlez la collecte et le traitement des incidents techniques de GESTPHAR.',
                            'Control the collection and processing of GESTPHAR technical incidents.'
                        )
                    )

                    ->schema([

                        Toggle::make(
                            'error_logging_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Activer le centre de logs',
                                    'Enable error center'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Active la collecte personnalisée sans désactiver les journaux natifs Laravel.',
                                    'Enables custom collection without disabling native Laravel logs.'
                                )
                            )
                            ->columnSpanFull(),

                        Select::make(
                            'error_logging_minimum_level'
                        )
                            ->label(
                                self::tr(
                                    'Niveau minimal de gravité',
                                    'Minimum severity level'
                                )
                            )
                            ->options(
                                ApplicationError::levels()
                            )
                            ->helperText(
                                self::tr(
                                    'Seuls les incidents atteignant ce niveau ou un niveau supérieur seront enregistrés.',
                                    'Only incidents at or above this severity level will be recorded.'
                                )
                            )
                            ->required(),

                        Toggle::make(
                            'error_reopen_resolved'
                        )
                            ->label(
                                self::tr(
                                    'Réouverture automatique',
                                    'Automatically reopen'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Réouvre automatiquement un incident résolu lorsqu’il réapparaît.',
                                    'Automatically reopens a resolved incident when it occurs again.'
                                )
                            ),

                    ])
                    ->columns(2),

                // =====================================
                // 02. SOURCES SURVEILLEES
                // =====================================

                Section::make(
                    self::tr(
                        'Sources surveillées',
                        'Monitored sources'
                    )
                )
                    ->icon('heroicon-o-server-stack')

                    ->description(
                        self::tr(
                            'Sélectionnez les composants dont les erreurs doivent être collectées.',
                            'Select the components whose errors should be collected.'
                        )
                    )

                    ->schema([

                        Toggle::make(
                            'error_logging_client_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Site client',
                                    'Client website'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Collecte les incidents du site public et de l’espace utilisateur.',
                                    'Collects public website and customer area incidents.'
                                )
                            ),

                        Toggle::make(
                            'error_logging_admin_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Administration',
                                    'Administration'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Collecte les incidents du panneau administratif.',
                                    'Collects administration panel incidents.'
                                )
                            ),

                        Toggle::make(
                            'error_logging_desktop_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Logiciels installés',
                                    'Desktop applications'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Autorise les rapports des installations authentifiées et consentantes.',
                                    'Allows reports from authenticated and consenting installations.'
                                )
                            ),

                        Toggle::make(
                            'error_logging_api_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Services API',
                                    'API services'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Collecte les incidents techniques des interfaces API.',
                                    'Collects technical incidents from API interfaces.'
                                )
                            ),

                        Toggle::make(
                            'error_logging_system_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Système et serveur',
                                    'System and server'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Collecte les incidents des commandes et tâches système.',
                                    'Collects incidents from system commands and tasks.'
                                )
                            ),

                    ])
                    ->columns(2),

                // =====================================
                // 03. ALERTES TECHNIQUES
                // =====================================

                Section::make(
                    self::tr(
                        'Alertes techniques',
                        'Technical alerts'
                    )
                )
                    ->icon('heroicon-o-bell-alert')

                    ->description(
                        self::tr(
                            'Configurez les notifications internes destinées aux administrateurs.',
                            'Configure internal notifications for administrators.'
                        )
                    )

                    ->schema([

                        Toggle::make(
                            'error_alerts_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Activer les alertes techniques',
                                    'Enable technical alerts'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Notifie les administrateurs lorsqu’un incident critique ou récurrent nécessite une intervention.',
                                    'Notifies administrators when a critical or recurring incident requires attention.'
                                )
                            )
                            ->columnSpanFull(),

                        TextInput::make('error_alert_scan_interval_minutes')
                            ->label(self::tr(
                                'Frequence de verification des alertes',
                                'Alert scan interval'
                            ))
                            ->numeric()
                            ->rules(['integer'])
                            ->minValue(1)
                            ->maxValue(60)
                            ->suffix('min')
                            ->required(),

                        TextInput::make(
                            'error_alert_threshold'
                        )
                            ->label(
                                self::tr(
                                    'Seuil de déclenchement',
                                    'Alert threshold'
                                )
                            )
                            ->numeric()
                            ->rules(['integer'])
                            ->minValue(1)
                            ->maxValue(1000000)
                            ->suffix('occurrences')
                            ->required()
                            ->helperText(
                                self::tr(
                                    'Nombre d’occurrences avant le déclenchement d’une alerte de récurrence.',
                                    'Number of occurrences before triggering a recurring incident alert.'
                                )
                            ),

                        TextInput::make(
                            'error_alert_cooldown_minutes'
                        )
                            ->label(
                                self::tr(
                                    'Intervalle entre les alertes',
                                    'Alert cooldown'
                                )
                            )
                            ->numeric()
                            ->rules(['integer'])
                            ->minValue(1)
                            ->maxValue(10080)
                            ->suffix('min')
                            ->required()
                            ->helperText(
                                self::tr(
                                    'Délai minimal avant une nouvelle notification concernant le même incident.',
                                    'Minimum delay before another notification about the same incident.'
                                )
                            ),

                    ])
                    ->columns(2),

                // =====================================
                // 04. CONSERVATION DES JOURNAUX
                // =====================================

                Section::make(
                    self::tr(
                        'Conservation des journaux',
                        'Log retention'
                    )
                )
                    ->icon('heroicon-o-archive-box')

                    ->description(
                        self::tr(
                            'Maîtrisez la taille de la base de données et la conservation des incidents techniques.',
                            'Manage database size and technical incident retention.'
                        )
                    )

                    ->schema([

                        Toggle::make(
                            'error_retention_enabled'
                        )
                            ->label(
                                self::tr(
                                    'Activer la purge automatique',
                                    'Enable automatic cleanup'
                                )
                            )
                            ->helperText(
                                self::tr(
                                    'Autorise la suppression définitive des anciens incidents résolus ou ignorés après expiration du délai de conservation.',
                                    'Allows permanent deletion of old resolved or ignored incidents after the retention period expires.'
                                )
                            )
                            ->columnSpanFull(),

                        TextInput::make('error_retention_scan_interval_minutes')
                            ->label(self::tr(
                                'Frequence de verification de la conservation',
                                'Retention scan interval'
                            ))
                            ->numeric()
                            ->rules(['integer'])
                            ->minValue(60)
                            ->maxValue(10080)
                            ->suffix('min')
                            ->required(),

                        TextInput::make(
                            'error_retention_days'
                        )
                            ->label(
                                self::tr(
                                    'Durée de conservation',
                                    'Retention period'
                                )
                            )
                            ->numeric()
                            ->rules(['integer'])
                            ->minValue(1)
                            ->maxValue(3650)
                            ->suffix(
                                self::tr(
                                    'jours',
                                    'days'
                                )
                            )
                            ->required()
                            ->helperText(
                                self::tr(
                                    'Durée minimale de conservation des incidents clôturés avant leur suppression automatique.',
                                    'Minimum retention period for closed incidents before automatic deletion.'
                                )
                            ),

                    ])
                    ->columns(2),

                // =====================================
                // 05. TABLEAU DE BORD
                // =====================================

                Section::make(
                    self::tr(
                        'Tableau de bord',
                        'Dashboard'
                    )
                )
                    ->icon('heroicon-o-chart-bar')

                    ->description(
                        self::tr(
                            'Configurez l’actualisation des statistiques du centre de logs.',
                            'Configure the refresh interval of error center statistics.'
                        )
                    )

                    ->schema([

                        TextInput::make(
                            'error_dashboard_refresh_seconds'
                        )
                            ->label(
                                self::tr(
                                    'Fréquence d’actualisation',
                                    'Refresh interval'
                                )
                            )
                            ->numeric()
                            ->rules([
                                'integer',
                                fn (): \Closure => function (
                                    string $attribute,
                                    mixed $value,
                                    \Closure $fail
                                ): void {

                                    if (
                                        (int) $value > 0
                                        && (int) $value < 5
                                    ) {
                                        $fail(
                                            self::tr(
                                                'Saisissez 0 ou une durée d’au moins 5 secondes.',
                                                'Enter 0 or a duration of at least 5 seconds.'
                                            )
                                        );
                                    }
                                },
                            ])
                            ->minValue(0)
                            ->maxValue(3600)
                            ->suffix(
                                self::tr(
                                    'secondes',
                                    'seconds'
                                )
                            )
                            ->required()
                            ->helperText(
                                self::tr(
                                    '0 désactive l’actualisation automatique. Une valeur supérieure ou égale à 5 définit son intervalle.',
                                    '0 disables automatic refresh. A value of 5 or greater defines its interval.'
                                )
                            ),

                    ]),

            ]);
    }
}