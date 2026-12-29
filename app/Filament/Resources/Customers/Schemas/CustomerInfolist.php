<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\User;
use App\Services\CustomerService;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

class CustomerInfolist
{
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
    // STATISTIQUES CENTRALISEES
    // ============================================

    private static function statistics(
        User $record
    ): array {

        $key = 'gestphar.customer.overview.'
            . $record->getKey();

        if (!request()->attributes->has($key)) {

            request()->attributes->set(
                $key,
                app(CustomerService::class)
                    ->customerOverview($record)
            );
        }

        return request()->attributes->get($key);
    }

    private static function value(
        User $record,
        string $key,
        mixed $default = null
    ): mixed {

        return data_get(
            self::statistics($record),
            $key,
            $default
        );
    }

    // ============================================
    // INDICATEURS NUMERIQUES
    // ============================================

    private static function counter(
        string $name,
        string $fr,
        string $en,
        string $path,
        string $color = 'gray'
    ): TextEntry {

        return TextEntry::make($name)

            ->label(self::tr($fr, $en))

            ->state(fn (User $record) =>
                (int) self::value(
                    $record,
                    $path,
                    0
                )
            )

            ->numeric()

            ->badge()

            ->color($color);
    }

    // ============================================
    // INDICATEURS BOOLEENS
    // ============================================

    private static function indicator(
        string $name,
        string $fr,
        string $en,
        string $path
    ): IconEntry {

        return IconEntry::make($name)

            ->label(self::tr($fr, $en))

            ->state(fn (User $record) =>
                (bool) self::value(
                    $record,
                    $path,
                    false
                )
            )

            ->boolean();
    }

    // ============================================
    // INDICATEURS DE DATE
    // ============================================

    private static function dateEntry(
        string $name,
        string $fr,
        string $en,
        string $path
    ): TextEntry {

        return TextEntry::make($name)

            ->label(self::tr($fr, $en))

            ->state(fn (User $record) =>
                self::value($record, $path)
            )

            ->dateTime('d/m/Y H:i')

            ->placeholder('—');
    }

    // ============================================
    // CONFIGURATION PRINCIPALE
    // ============================================

    public static function configure(
        Schema $schema
    ): Schema {

        return $schema->components([

            // ====================================
            // IDENTITE PRINCIPALE
            // ====================================

            Section::make(
                self::tr(
                    'Identité du client',
                    'Customer identity'
                )
            )
                ->icon('heroicon-o-user-circle')

                ->schema([

                    TextEntry::make('id')
                        ->label('ID'),

                    TextEntry::make('name')
                        ->label(self::tr(
                            'Nom complet',
                            'Full name'
                        )),

                    TextEntry::make('email')
                        ->label('Email')
                        ->copyable(),

                    TextEntry::make('phone')
                        ->label(self::tr(
                            'Téléphone',
                            'Phone'
                        ))
                        ->copyable()
                        ->placeholder('—'),

                    TextEntry::make('customer_type')
                        ->label(self::tr(
                            'Classification',
                            'Classification'
                        ))
                        ->state(fn (User $record) =>
                            $record->customerTypeLabel()
                        )
                        ->badge()
                        ->color(fn (User $record) =>
                            $record->customerTypeColor()
                        ),

                    TextEntry::make('created_at')
                        ->label(self::tr(
                            'Date d’inscription',
                            'Registration date'
                        ))
                        ->dateTime('d/m/Y H:i'),

                ])
                ->columns(3)
                ->columnSpanFull(),

            // ====================================
            // ONGLETS DE LA FICHE CLIENT
            // ====================================

            Tabs::make('customer_profile')

                ->tabs([

                    self::overviewTab(),

                    self::commercialTab(),

                    self::licensesTab(),

                    self::installationsTab(),

                    self::errorsTab(),

                    self::securityTab(),

                    self::supportTab(),

                    self::loyaltyTab(),

                    self::communicationTab(),

                ])

                ->columnSpanFull(),

        ]);
    }

    // ============================================
    // 01. VUE GENERALE
    // ============================================

    private static function overviewTab(): Tab
    {
        return Tab::make(
            self::tr(
                'Vue générale',
                'Overview'
            )
        )
            ->icon('heroicon-o-squares-2x2')

            ->schema([

                Section::make(
                    self::tr(
                        'Indicateurs principaux',
                        'Key indicators'
                    )
                )
                    ->schema([

                        self::counter(
                            'overview_orders',
                            'Commandes',
                            'Orders',
                            'commercial.total_orders',
                            'info'
                        ),

                        self::counter(
                            'overview_purchases',
                            'Achats',
                            'Purchases',
                            'commercial.paid_orders',
                            'success'
                        ),

                        self::counter(
                            'overview_licenses',
                            'Licences',
                            'Licenses',
                            'licenses.total_licenses',
                            'primary'
                        ),

                        self::counter(
                            'overview_installations',
                            'Installations',
                            'Installations',
                            'installations.total_installations',
                            'info'
                        ),

                        self::counter(
                            'overview_errors',
                            'Incidents non résolus',
                            'Unresolved incidents',
                            'errors.unresolved_errors',
                            'warning'
                        ),

                        self::counter(
                            'overview_support',
                            'Assistance ouverte',
                            'Open support',
                            'support.open_conversations',
                            'warning'
                        ),

                        self::counter(
                            'overview_loyalty',
                            'Points fidélité',
                            'Loyalty points',
                            'loyalty.points',
                            'success'
                        ),

                        self::counter(
                            'overview_logins',
                            'Connexions',
                            'Logins',
                            'security.total_logins'
                        ),

                    ])
                    ->columns(4),

                Section::make(
                    self::tr(
                        'Dernières activités',
                        'Recent activity'
                    )
                )
                    ->schema([

                        self::dateEntry(
                            'overview_last_order',
                            'Dernière commande payée',
                            'Last paid order',
                            'commercial.last_paid_order_at'
                        ),

                        self::dateEntry(
                            'overview_last_login',
                            'Dernière connexion',
                            'Last login',
                            'security.last_login_at'
                        ),

                        self::dateEntry(
                            'overview_last_installation',
                            'Dernière activité technique',
                            'Last technical activity',
                            'installations.last_seen_at'
                        ),

                        self::dateEntry(
                            'overview_last_error',
                            'Dernier incident',
                            'Last incident',
                            'errors.last_error_at'
                        ),

                        self::dateEntry(
                            'overview_last_support',
                            'Dernier message',
                            'Last message',
                            'support.last_message_at'
                        ),

                        self::dateEntry(
                            'overview_last_loyalty',
                            'Dernière transaction fidélité',
                            'Last loyalty transaction',
                            'loyalty.last_transaction_at'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 02. ACTIVITE COMMERCIALE
    // ============================================

    private static function commercialTab(): Tab
    {
        return Tab::make(
            self::tr(
                'Activité commerciale',
                'Commercial activity'
            )
        )
            ->icon('heroicon-o-shopping-cart')

            ->schema([

                Section::make(
                    self::tr(
                        'Statistiques des commandes',
                        'Order statistics'
                    )
                )
                    ->schema([

                        self::counter(
                            'commercial_total',
                            'Total des commandes',
                            'Total orders',
                            'commercial.total_orders'
                        ),

                        self::counter(
                            'commercial_paid',
                            'Commandes payées',
                            'Paid orders',
                            'commercial.paid_orders',
                            'success'
                        ),

                        self::counter(
                            'commercial_pending',
                            'En attente',
                            'Pending',
                            'commercial.pending_orders',
                            'warning'
                        ),

                        self::counter(
                            'commercial_failed',
                            'Échouées',
                            'Failed',
                            'commercial.failed_orders',
                            'danger'
                        ),

                        self::counter(
                            'commercial_blocked',
                            'Bloquées',
                            'Blocked',
                            'commercial.blocked_orders',
                            'danger'
                        ),

                        self::counter(
                            'commercial_promotions',
                            'Promotions utilisées',
                            'Redeemed promotions',
                            'commercial.redeemed_promotions',
                            'info'
                        ),

                    ])
                    ->columns(3),

                Section::make(
                    self::tr(
                        'Dépenses et réductions',
                        'Spending and discounts'
                    )
                )
                    ->schema([

                        TextEntry::make(
                            'spending_by_currency'
                        )
                            ->label(self::tr(
                                'Dépenses par devise',
                                'Spending by currency'
                            ))
                            ->state(function (User $record) {

                                $rows = self::value(
                                    $record,
                                    'commercial.spending_by_currency',
                                    []
                                );

                                return collect($rows)
                                    ->map(fn ($row) =>
                                        Number::format(
                                            (float) $row['total_amount'],
                                            precision: 2
                                        )
                                        . ' '
                                        . $row['currency']
                                    )
                                    ->all();
                            })
                            ->badge()
                            ->color('success')
                            ->placeholder(self::tr(
                                'Aucun achat',
                                'No purchases'
                            )),

                        TextEntry::make(
                            'discounts_by_currency'
                        )
                            ->label(self::tr(
                                'Réductions par devise',
                                'Discounts by currency'
                            ))
                            ->state(function (User $record) {

                                $rows = self::value(
                                    $record,
                                    'commercial.discounts_by_currency',
                                    []
                                );

                                return collect($rows)
                                    ->map(fn ($row) =>
                                        Number::format(
                                            (float) $row['total_discount'],
                                            precision: 2
                                        )
                                        . ' '
                                        . $row['currency']
                                    )
                                    ->all();
                            })
                            ->badge()
                            ->color('info')
                            ->placeholder('—'),

                        self::dateEntry(
                            'commercial_last_order',
                            'Dernière commande payée',
                            'Last paid order',
                            'commercial.last_paid_order_at'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 03. LICENCES ET STATIONS
    // ============================================

    private static function licensesTab(): Tab
    {
        return Tab::make(
            self::tr('Licences', 'Licenses')
        )
            ->icon('heroicon-o-key')

            ->schema([

                Section::make(
                    self::tr(
                        'Situation des licences',
                        'License status'
                    )
                )
                    ->schema([

                        self::counter(
                            'licenses_total',
                            'Total des licences',
                            'Total licenses',
                            'licenses.total_licenses'
                        ),

                        self::counter(
                            'licenses_active',
                            'Licences actives',
                            'Active licenses',
                            'licenses.active_licenses',
                            'success'
                        ),

                        self::counter(
                            'licenses_blocked',
                            'Licences bloquées',
                            'Blocked licenses',
                            'licenses.blocked_licenses',
                            'danger'
                        ),

                        self::counter(
                            'licenses_activated',
                            'Licences activées',
                            'Activated licenses',
                            'licenses.activated_licenses',
                            'success'
                        ),

                        self::counter(
                            'licenses_unactivated',
                            'Non activées',
                            'Not activated',
                            'licenses.unactivated_licenses',
                            'warning'
                        ),

                        self::counter(
                            'licenses_resets',
                            'Réinitialisations',
                            'Resets',
                            'licenses.total_resets',
                            'info'
                        ),

                    ])
                    ->columns(3),

                Section::make(
                    self::tr(
                        'Gestion des stations',
                        'Workstation management'
                    )
                )
                    ->schema([

                        self::counter(
                            'machines_blocked',
                            'Stations actuellement bloquées',
                            'Currently blocked workstations',
                            'licenses.currently_blocked_machines',
                            'danger'
                        ),

                        self::counter(
                            'machines_history',
                            'Historique des blocages',
                            'Blocking history',
                            'licenses.total_blocked_machine_records',
                            'warning'
                        ),

                        self::counter(
                            'machines_unlocked',
                            'Stations débloquées',
                            'Unlocked workstation records',
                            'licenses.unlocked_machine_records',
                            'success'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 04. INSTALLATIONS
    // ============================================

    private static function installationsTab(): Tab
    {
        return Tab::make(
            self::tr(
                'Installations',
                'Installations'
            )
        )
            ->icon('heroicon-o-computer-desktop')

            ->schema([

                Section::make(
                    self::tr(
                        'Disponibilité des installations',
                        'Installation availability'
                    )
                )
                    ->schema([

                        self::counter(
                            'installations_total',
                            'Total',
                            'Total',
                            'installations.total_installations'
                        ),

                        self::counter(
                            'installations_enabled',
                            'Activées',
                            'Enabled',
                            'installations.enabled_installations',
                            'success'
                        ),

                        self::counter(
                            'installations_disabled',
                            'Désactivées',
                            'Disabled',
                            'installations.disabled_installations',
                            'danger'
                        ),

                        self::counter(
                            'installations_online',
                            'En ligne',
                            'Online',
                            'installations.online_installations',
                            'success'
                        ),

                        self::counter(
                            'installations_offline',
                            'Hors ligne',
                            'Offline',
                            'installations.offline_installations',
                            'gray'
                        ),

                        self::counter(
                            'installations_never_seen',
                            'Jamais connectées',
                            'Never connected',
                            'installations.never_connected_installations',
                            'warning'
                        ),

                    ])
                    ->columns(3),

                Section::make(
                    self::tr(
                        'État technique',
                        'Technical health'
                    )
                )
                    ->schema([

                        self::counter(
                            'installations_healthy',
                            'Opérationnelles',
                            'Healthy',
                            'installations.healthy_installations',
                            'success'
                        ),

                        self::counter(
                            'installations_degraded',
                            'Dégradées',
                            'Degraded',
                            'installations.degraded_installations',
                            'warning'
                        ),

                        self::counter(
                            'installations_critical',
                            'Critiques',
                            'Critical',
                            'installations.critical_installations',
                            'danger'
                        ),

                    ])
                    ->columns(3),

                Section::make(
                    self::tr(
                        'Consentement à la supervision',
                        'Monitoring consent'
                    )
                )
                    ->schema([

                        self::counter(
                            'installations_consent',
                            'Avec consentement',
                            'With consent',
                            'installations.installations_with_consent',
                            'success'
                        ),

                        self::counter(
                            'installations_no_consent',
                            'Sans consentement',
                            'Without consent',
                            'installations.installations_without_consent',
                            'gray'
                        ),

                        self::dateEntry(
                            'installations_last_seen',
                            'Dernière activité',
                            'Last activity',
                            'installations.last_seen_at'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 05. INCIDENTS TECHNIQUES
    // ============================================

    private static function errorsTab(): Tab
    {
        return Tab::make(
            self::tr(
                'Incidents techniques',
                'Technical incidents'
            )
        )
            ->icon('heroicon-o-exclamation-triangle')

            ->schema([

                Section::make(
                    self::tr(
                        'Statistiques des incidents',
                        'Incident statistics'
                    )
                )
                    ->schema([

                        self::counter(
                            'errors_total',
                            'Total des incidents',
                            'Total incidents',
                            'errors.total_errors'
                        ),

                        self::counter(
                            'errors_occurrences',
                            'Occurrences cumulées',
                            'Total occurrences',
                            'errors.total_occurrences',
                            'info'
                        ),

                        self::counter(
                            'errors_unresolved',
                            'Non résolus',
                            'Unresolved',
                            'errors.unresolved_errors',
                            'warning'
                        ),

                        self::counter(
                            'errors_critical',
                            'Critiques non résolus',
                            'Unresolved critical incidents',
                            'errors.critical_unresolved_errors',
                            'danger'
                        ),

                        self::counter(
                            'errors_open',
                            'Ouverts',
                            'Open',
                            'errors.open_errors',
                            'warning'
                        ),

                        self::counter(
                            'errors_investigating',
                            'En cours de traitement',
                            'Investigating',
                            'errors.investigating_errors',
                            'info'
                        ),

                        self::counter(
                            'errors_resolved',
                            'Résolus',
                            'Resolved',
                            'errors.resolved_errors',
                            'success'
                        ),

                        self::counter(
                            'errors_ignored',
                            'Ignorés',
                            'Ignored',
                            'errors.ignored_errors'
                        ),

                        self::dateEntry(
                            'errors_last',
                            'Dernier incident',
                            'Last incident',
                            'errors.last_error_at'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 06. SECURITE
    // ============================================

    private static function securityTab(): Tab
    {
        return Tab::make(
            self::tr('Sécurité', 'Security')
        )
            ->icon('heroicon-o-shield-check')

            ->schema([

                Section::make(
                    self::tr(
                        'Protection du compte',
                        'Account protection'
                    )
                )
                    ->schema([

                        self::indicator(
                            'security_verified',
                            'Email vérifié',
                            'Verified email',
                            'security.email_verified'
                        ),

                        self::indicator(
                            'security_two_factor',
                            'Double authentification',
                            'Two-factor authentication',
                            'security.two_factor_enabled'
                        ),

                        self::dateEntry(
                            'security_verified_at',
                            'Date de vérification',
                            'Verification date',
                            'security.email_verified_at'
                        ),

                    ])
                    ->columns(3),

                Section::make(
                    self::tr(
                        'Activité de connexion',
                        'Login activity'
                    )
                )
                    ->schema([

                        self::counter(
                            'security_logins',
                            'Total des connexions',
                            'Total logins',
                            'security.total_logins',
                            'info'
                        ),

                        self::counter(
                            'security_unusual',
                            'Connexions inhabituelles',
                            'Unusual logins',
                            'security.unusual_logins',
                            'warning'
                        ),

                        self::dateEntry(
                            'security_last_login',
                            'Dernière connexion',
                            'Last login',
                            'security.last_login_at'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 07. ASSISTANCE
    // ============================================

    private static function supportTab(): Tab
    {
        return Tab::make(
            self::tr('Assistance', 'Support')
        )
            ->icon('heroicon-o-chat-bubble-left-right')

            ->schema([

                Section::make(
                    self::tr(
                        'Historique de l’assistance',
                        'Support history'
                    )
                )
                    ->schema([

                        self::counter(
                            'support_total',
                            'Conversations',
                            'Conversations',
                            'support.total_conversations'
                        ),

                        self::counter(
                            'support_open',
                            'Ouvertes',
                            'Open',
                            'support.open_conversations',
                            'warning'
                        ),

                        self::counter(
                            'support_resolved',
                            'Résolues',
                            'Resolved',
                            'support.resolved_conversations',
                            'success'
                        ),

                        self::counter(
                            'support_closed',
                            'Fermées',
                            'Closed',
                            'support.closed_conversations'
                        ),

                        self::dateEntry(
                            'support_last_message',
                            'Dernier message',
                            'Last message',
                            'support.last_message_at'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 08. FIDELITE
    // ============================================

    private static function loyaltyTab(): Tab
    {
        return Tab::make(
            self::tr('Fidélité', 'Loyalty')
        )
            ->icon('heroicon-o-gift')

            ->schema([

                Section::make(
                    self::tr(
                        'Programme de fidélité',
                        'Loyalty program'
                    )
                )
                    ->schema([

                        self::indicator(
                            'loyalty_account',
                            'Compte fidélité',
                            'Loyalty account',
                            'loyalty.has_loyalty_account'
                        ),

                        self::indicator(
                            'loyalty_active',
                            'Compte actif',
                            'Active account',
                            'loyalty.is_active'
                        ),

                        TextEntry::make('loyalty_level')
                            ->label(self::tr(
                                'Niveau',
                                'Tier'
                            ))
                            ->state(function (User $record) {

                                if (!self::value(
                                    $record,
                                    'loyalty.has_loyalty_account',
                                    false
                                )) {
                                    return null;
                                }

                                return self::value(
                                    $record,
                                    'loyalty.level'
                                );
                            })
                            ->formatStateUsing(
                                fn ($state) => match ($state) {

                                    'bronze' => 'Bronze',

                                    'silver' => self::tr(
                                        'Argent',
                                        'Silver'
                                    ),

                                    'gold' => self::tr(
                                        'Or',
                                        'Gold'
                                    ),

                                    'platinum' => self::tr(
                                        'Platine',
                                        'Platinum'
                                    ),

                                    default => $state,

                                }
                            )
                            ->badge()
                            ->color(fn ($state) =>
                                match ($state) {

                                    'bronze' => 'warning',

                                    'silver' => 'gray',

                                    'gold' => 'success',

                                    'platinum' => 'info',

                                    default => 'gray',

                                }
                            )
                            ->placeholder('—'),

                        self::counter(
                            'loyalty_points',
                            'Points disponibles',
                            'Available points',
                            'loyalty.points',
                            'success'
                        ),

                        self::counter(
                            'loyalty_lifetime',
                            'Points cumulés',
                            'Lifetime points',
                            'loyalty.lifetime_points',
                            'info'
                        ),

                        self::counter(
                            'loyalty_transactions',
                            'Transactions',
                            'Transactions',
                            'loyalty.total_transactions'
                        ),

                        self::dateEntry(
                            'loyalty_last_transaction',
                            'Dernière transaction',
                            'Last transaction',
                            'loyalty.last_transaction_at'
                        ),

                    ])
                    ->columns(3),

            ]);
    }

    // ============================================
    // 09. COMMUNICATION
    // ============================================

    private static function communicationTab(): Tab
    {
        return Tab::make(
            self::tr(
                'Communication',
                'Communication'
            )
        )
            ->icon('heroicon-o-megaphone')

            ->schema([

                Section::make(
                    self::tr(
                        'Préférences de communication',
                        'Communication preferences'
                    )
                )
                    ->schema([

                        self::indicator(
                            'communication_consent',
                            'Consentement marketing',
                            'Marketing consent',
                            'communication.marketing_consent'
                        ),

                        self::indicator(
                            'communication_eligible',
                            'Éligible aux campagnes',
                            'Eligible for campaigns',
                            'communication.can_receive_marketing'
                        ),

                        self::indicator(
                            'communication_updates',
                            'Notifications des mises à jour',
                            'Update notifications',
                            'communication.notifications_updates'
                        ),

                        self::dateEntry(
                            'communication_consent_at',
                            'Date du consentement',
                            'Consent date',
                            'communication.marketing_consent_at'
                        ),

                        self::counter(
                            'communication_campaigns',
                            'Campagnes associées',
                            'Associated campaigns',
                            'communication.campaign_recipients',
                            'info'
                        ),

                        TextEntry::make('locale')
                            ->label(self::tr(
                                'Langue préférée',
                                'Preferred language'
                            ))
                            ->formatStateUsing(
                                fn ($state) => match ($state) {

                                    'fr' => 'Français',

                                    'en' => 'English',

                                    default => $state,

                                }
                            )
                            ->badge()
                            ->placeholder('—'),

                        TextEntry::make('theme')
                            ->label(self::tr(
                                'Thème préféré',
                                'Preferred theme'
                            ))
                            ->formatStateUsing(
                                fn ($state) => match ($state) {

                                    'dark' => self::tr(
                                        'Sombre',
                                        'Dark'
                                    ),

                                    'light' => self::tr(
                                        'Clair',
                                        'Light'
                                    ),

                                    'system' => self::tr(
                                        'Système',
                                        'System'
                                    ),

                                    default => $state,

                                }
                            )
                            ->badge()
                            ->placeholder('—'),

                    ])
                    ->columns(3),

            ]);
    }
}