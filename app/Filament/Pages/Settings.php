<?php

namespace App\Filament\Pages;

use App\Models\Release;
use App\Models\Setting;

use App\Services\SettingsService;
use App\Services\LoyaltyService;
use App\Services\TranslationSettingsService;

use App\Filament\Schemas\MonitoringSettings;
use App\Filament\Schemas\ClientInstallationSettings;
use App\Filament\Schemas\TranslationSettings;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;

use Filament\Notifications\Notification;
use Filament\Pages\Page;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;

class Settings extends Page implements HasForms
{

    protected static ?int $navigationSort = 10;


    public static function getNavigationGroup(): ?string
    {
        return \App\Filament\Support\AdminNavigation::label(
            \App\Filament\Support\AdminNavigation::CONFIGURATION
        );
    }

    use InteractsWithForms;

    // ============================================
    // CONFIGURATION DE LA PAGE
    // ============================================

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-cog-6-tooth';

    protected static ?string $slug =
        'parametres-admin';

    protected string $view =
        'filament.pages.settings';

    public ?array $data = [];

    #[Locked]
    public string $editingLocale = 'fr';

    #[Locked]
    public array $initialData = [];

    // ============================================
    // LIMITES COMMERCIALES
    // ============================================

    private const MIN_PRICE = 1;

    private const MAX_PRICE = 99999999;

    private const DEFAULT_PRICE_CDF = '500000';

    private const DEFAULT_PRICE_USD = '180';

    // ============================================
    // PARAMETRES MULTILINGUES
    // ============================================

    private const LOCALIZED_KEYS = [

        'home_title',

        'home_subtitle',

        'home_description',
        'home_feat_offline_title',
        'home_feat_offline_desc',
        'home_feat_secure_title',
        'home_feat_secure_desc',
        'home_feat_complete_title',
        'home_feat_complete_desc',
        'home_hero_btn',


        'product_title',

        'product_description',

        'checkout_license_title',

        'checkout_features',

        'maintenance_message',

    ];

    // ============================================
    // PARAMETRES DE NOTIFICATION
    // ============================================

    private const NOTIFICATION_KEYS = [

        'notify_new_version',

        'notify_reset',

        'notify_activation',

        'notify_block',

        'notify_unblock',

        'notify_new_features',

    ];

    // ============================================
    // PARAMETRES COMMUNS
    // ============================================

    private const SHARED_KEYS = [

        'site_name',
        'site_logo_url',
        'site_favicon_url',

        'support_email',

        'support_phone',

        'product_version',

        'default_price',

        'price_cdf',

        'price_usd',
        'price_week_usd',
        'price_week_cdf',
        'price_month_usd',
        'price_month_cdf',
        'license_week_days',
        'license_month_days',
        'license_year_days',
        'pricing_exchange_rate',
        'pricing_cdf_rounding',



        'default_currency',

        'maintenance_mode',

        'promotions_enabled',

        'marketing_enabled',

        'loyalty_enabled',

        'loyalty_purchase_points',

    ];

    // ============================================
    // NAVIGATION
    // ============================================

    public static function getNavigationLabel(): string
    {
        return tr('Paramètres');
    }

    public function getTitle(): string
    {
        return tr('Centre de configuration');
    }

    // ============================================
    // AUTORISATION ADMINISTRATIVE
    // ============================================

    public static function canAccess(): bool
    {
        return auth()->check()

            && (bool) auth()->user()->is_admin;
    }

    protected function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    // ============================================
    // LANGUE ACTIVE
    // ============================================

    private static function label(
        string $fr,
        string $en
    ): string {

        return app()->getLocale() === 'en'

            ? $en

            : $fr;
    }

    protected function currentLocale(): string
    {
        return app()->getLocale() === 'en'

            ? 'en'

            : 'fr';
    }

    protected function languageDescription(): string
    {
        return $this->editingLocale === 'en'

            ? 'You are editing the English content.'

            : 'Vous modifiez actuellement le contenu français.';
    }

    // ============================================
    // INITIALISATION
    // ============================================

    public function mount(): void
    {
        abort_unless(
            static::canAccess(),
            403
        );

        $this->editingLocale =
            $this->currentLocale();

        $this->loadSettings();
    }

    // ============================================
    // CHARGEMENT DES PARAMETRES
    // ============================================

    protected function loadSettings(): void
    {
        $settings = $this->settings();

        $data = [

            ...MonitoringSettings::values(),

            ...ClientInstallationSettings::values(),

            ...TranslationSettings::values(),

            // ====================================
            // INFORMATIONS GENERALES
            // ====================================

            'site_name' => $settings->get(
                'site_name',
                'GESTPHAR'
            ),

            'site_logo_url' => $settings->get('site_logo_url'),
            'site_favicon_url' => $settings->get('site_favicon_url'),

            'support_email' => $settings->get(
                'support_email'
            ),

            'support_phone' => $settings->get(
                'support_phone'
            ),

            // ====================================
            // LOGICIEL
            // ====================================

            'product_version' => $settings->get(
                'product_version',
                '5.0.1'
            ),

            // ====================================
            // TARIFICATION
            // ====================================

            'default_price' => $settings->get(
                'default_price'
            ),

            'price_cdf' => $settings->get(

                'price_cdf',

                self::DEFAULT_PRICE_CDF

            ),

            'price_usd' => $settings->get(

                'price_usd',

                self::DEFAULT_PRICE_USD

            ),

            'license_week_days' => $settings->get('license_week_days', '7'),
            'license_month_days' => $settings->get('license_month_days', '30'),
            'license_year_days' => $settings->get('license_year_days', '365'),
            'pricing_exchange_rate' => $settings->get('pricing_exchange_rate', '0'),
            'pricing_cdf_rounding' => $settings->get('pricing_cdf_rounding', '1'),
            'price_week_usd' => $settings->get('price_week_usd', '0'),
            'price_week_cdf' => $settings->get('price_week_cdf', '0'),
            'price_month_usd' => $settings->get('price_month_usd', '0'),
            'price_month_cdf' => $settings->get('price_month_cdf', '0'),
            'default_currency' => $settings->get(

                'default_currency',

                'CDF'

            ),

            // ====================================
            // MAINTENANCE
            // ====================================

            'maintenance_mode' => $settings->boolean(

                'maintenance_mode',

                false

            ),

            // ====================================
            // PROMOTIONS
            // ====================================

            'promotions_enabled' => $settings->boolean(

                'promotions_enabled',

                false

            ),

            // ====================================
            // MARKETING
            // ====================================

            'marketing_enabled' => $settings->boolean(

                'marketing_enabled',

                false

            ),

            // ====================================
            // FIDELITE
            // ====================================

            'loyalty_enabled' => $settings->boolean(

                'loyalty_enabled',

                false

            ),

            'loyalty_purchase_points' => $settings->get(

                'loyalty_purchase_points',

                (string) LoyaltyService::DEFAULT_PURCHASE_POINTS

            ),

        ];

        // ========================================
        // CONTENUS MULTILINGUES
        // ========================================

        foreach (self::LOCALIZED_KEYS as $key) {

            $localizedKey =
                $key . '_' . $this->editingLocale;

            $value = $settings->get(
                $localizedKey
            );

            if (

                $value === null

                && $this->editingLocale === 'fr'

            ) {

                $value = $settings->get(
                    $key,
                    ''
                );
            }

            $data[$key] = $value ?? '';
        }

        // ========================================
        // NOTIFICATIONS
        // ========================================

        foreach (self::NOTIFICATION_KEYS as $key) {

            $data[$key] = $settings->boolean(

                $key,

                true

            );
        }

        $this->form->fill(array_intersect_key($data, array_flip($this->sectionKeys())));

        $this->initialData = $this->data ?? [];
    }

    // ============================================
    // FORMULAIRE PRINCIPAL
    // ============================================

    #[Locked]
    public string $activeSection = 'general';

    #[Locked]
    public array $saveSummary = [];

    public function sections(): array
    {
        return [
            'general' => [self::label('Général', 'General'), 'heroicon-o-cog-6-tooth', 'gray'],
            'home' => [self::label('Accueil', 'Home'), 'heroicon-o-home', 'blue'],
            'product' => [self::label('Logiciel', 'Software'), 'heroicon-o-computer-desktop', 'purple'],
            'features' => [self::label('Fonctionnalités', 'Features'), 'heroicon-o-list-bullet', 'indigo'],
            'pricing' => [self::label('Tarification', 'Pricing'), 'heroicon-o-banknotes', 'green'],
            'commercial' => [self::label('Commerce', 'Commerce'), 'heroicon-o-shopping-bag', 'orange'],
            'notifications' => [self::label('Notifications', 'Notifications'), 'heroicon-o-bell', 'red'],
            'maintenance' => [self::label('Maintenance', 'Maintenance'), 'heroicon-o-wrench-screwdriver', 'gray'],
            'monitoring' => [self::label('Supervision', 'Monitoring'), 'heroicon-o-signal', 'blue'],
            'installations' => [self::label('Installations clientes', 'Client installations'), 'heroicon-o-computer-desktop', 'teal'],
            'translations' => [self::label('Langues et traductions', 'Languages and translations'), 'heroicon-o-language', 'purple'],
        ];
    }

    protected function sectionKeys(): array
    {
        return match ($this->activeSection) {
            'general' => ['site_name', 'support_email', 'support_phone', 'site_logo_url', 'site_favicon_url'],
            'home' => ['home_title', 'home_subtitle', 'home_description', 'home_feat_offline_title', 'home_feat_offline_desc', 'home_feat_secure_title', 'home_feat_secure_desc', 'home_feat_complete_title', 'home_feat_complete_desc', 'home_hero_btn'],
            'product' => ['product_version', 'product_title', 'product_description'],
            'features' => ['checkout_license_title', 'checkout_features'],
            'pricing' => ['default_price', 'price_cdf', 'price_usd', 'default_currency', 'price_week_usd', 'price_week_cdf', 'price_month_usd', 'price_month_cdf', 'license_week_days', 'license_month_days', 'license_year_days', 'pricing_exchange_rate', 'pricing_cdf_rounding'],
            'commercial' => ['promotions_enabled', 'marketing_enabled', 'loyalty_enabled', 'loyalty_purchase_points'],
            'notifications' => self::NOTIFICATION_KEYS,
            'maintenance' => ['maintenance_mode', 'maintenance_message'],
            'monitoring' => array_keys(MonitoringSettings::defaults()),
            'installations' => array_keys(ClientInstallationSettings::defaults()),
            'translations' => array_keys(TranslationSettings::defaults()),
        };
    }

    public function selectSection(string $section): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(array_key_exists($section, $this->sections()), 404);
        $this->activeSection = $section;
        $this->form($this->form);
        $this->saveSummary = [];
        $this->resetValidation();
        $this->loadSettings();
    }

    public function form(Schema $schema): Schema
    {
        $tab = match ($this->activeSection) {
            'general' => $this->generalTab(),
            'home' => $this->homeTab(),
            'product' => $this->productTab(),
            'features' => $this->featuresTab(),
            'pricing' => $this->pricingTab(),
            'commercial' => $this->commercialTab(),
            'notifications' => $this->notificationsTab(),
            'maintenance' => $this->maintenanceTab(),
            'monitoring' => MonitoringSettings::tab(),
            'installations' => ClientInstallationSettings::tab(),
            'translations' => TranslationSettings::tab(),
        };

        return $schema
            ->components([
                Tabs::make('gestphar-active-section')
                    ->tabs([$tab])
                    ->contained(false)
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    // ============================================
    // 01. PARAMETRES GENERAUX
    // ============================================

    protected function generalTab(): Tab
    {
        return Tab::make(

            self::label(
                'Général',
                'General'
            )

        )

            ->icon('heroicon-o-cog-6-tooth')

            ->schema([

                Section::make(

                    self::label(
                        'Identité de GESTPHAR',
                        'GESTPHAR identity'
                    )

                )

                    ->schema([

                        TextInput::make('site_name')

                            ->label(

                                self::label(
                                    'Nom du site',
                                    'Website name'
                                )

                            )

                            ->required()

                            ->maxLength(255),

                        \Filament\Forms\Components\FileUpload::make('site_logo_url_upload')
                            ->label('Logo (R2)')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(2048)->storeFiles(false),

                        TextInput::make('site_logo_url')
                            ->label(self::label('Logo du portail (URL HTTPS)', 'Portal logo (HTTPS URL)'))
                            ->rules(['nullable', 'regex:/^(https:\/\/|gp-brand:[a-f0-9]{32}\.(png|jpg|webp)$)/i'])->maxLength(2048),

                        \Filament\Forms\Components\FileUpload::make('site_favicon_url_upload')
                            ->label('Favicon (R2)')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->maxSize(2048)->storeFiles(false),

                        TextInput::make('site_favicon_url')
                            ->label(self::label('Favicon (URL HTTPS)', 'Favicon (HTTPS URL)'))
                            ->rules(['nullable', 'regex:/^(https:\/\/|gp-brand:[a-f0-9]{32}\.(png|jpg|webp)$)/i'])->maxLength(2048),

                        TextInput::make('support_email')

                            ->label(

                                self::label(
                                    'Adresse e-mail du support',
                                    'Support email address'
                                )

                            )

                            ->email()

                            ->required()

                            ->maxLength(254),

                        TextInput::make('support_phone')

                            ->label(

                                self::label(
                                    'Téléphone du support',
                                    'Support phone number'
                                )

                            )

                            ->tel()

                            ->maxLength(30),

                    ])

                    ->columns(['default' => 1, 'lg' => 2]),

            ]);
    }

    // ============================================
    // 02. PAGE D'ACCUEIL
    // ============================================

    protected function homeTab(): Tab
    {
        return Tab::make(

            self::label(
                'Accueil',
                'Home'
            )

        )

            ->icon('heroicon-o-home')

            ->schema([

                Section::make(

                    self::label(
                        'Présentation de la page d’accueil',
                        'Homepage presentation'
                    )

                )

                    ->description(
                        $this->languageDescription()
                    )

                    ->schema([

                        TextInput::make('home_title')

                            ->label(

                                self::label(
                                    'Titre principal',
                                    'Main title'
                                )

                            )

                            ->maxLength(255),

                        TextInput::make('home_subtitle')

                            ->label(

                                self::label(
                                    'Sous-titre',
                                    'Subtitle'
                                )

                            )

                            ->maxLength(500),

                        Textarea::make('home_description')

                            ->label(

                                self::label(
                                    'Description',
                                    'Description'
                                )

                            )

                            ->rows(5)

                            ->maxLength(10000)

                            ->columnSpanFull(),

                        TextInput::make('home_feat_offline_title')
                            ->label('Titre hors ligne / Offline title')
                            ->maxLength(120),

                        Textarea::make('home_feat_offline_desc')
                            ->label('Description hors ligne / Offline description')
                            ->maxLength(2000),

                        TextInput::make('home_feat_secure_title')
                            ->label('Titre securite / Security title')
                            ->maxLength(120),

                        Textarea::make('home_feat_secure_desc')
                            ->label('Description securite / Security description')
                            ->maxLength(2000),

                        TextInput::make('home_feat_complete_title')
                            ->label('Titre fonctionnalites / Features title')
                            ->maxLength(120),

                        Textarea::make('home_feat_complete_desc')
                            ->label('Description fonctionnalites / Features description')
                            ->maxLength(2000),

                        TextInput::make('home_hero_btn')
                            ->label('Bouton principal / Main button')
                            ->maxLength(120),

                    ])

                    ->columns(['default' => 1, 'lg' => 2]),

            ]);
    }

    // ============================================
    // 03. LOGICIEL
    // ============================================

    protected function productTab(): Tab
    {
        return Tab::make(

            self::label(
                'Logiciel',
                'Software'
            )

        )

            ->icon('heroicon-o-computer-desktop')

            ->schema([

                Section::make(

                    self::label(
                        'Version du logiciel',
                        'Software version'
                    )

                )

                    ->schema([

                        TextInput::make('product_version')

                            ->label(

                                self::label(
                                    'Version actuelle',
                                    'Current version'
                                )

                            )

                            ->required()

                            ->maxLength(50)

                            ->rule(

                                fn (): \Closure => function (
                                    string $attribute,
                                    mixed $value,
                                    \Closure $fail
                                ): void {

                                    if (

                                        !is_string($value)

                                        || !Release::validVersion(
                                            $value
                                        )

                                    ) {

                                        $fail(

                                            self::label(
                                                'Numéro de version invalide.',
                                                'Invalid version number.'
                                            )

                                        );
                                    }
                                }
                            )

                            ->helperText(

                                self::label(
                                    'Version affichée sur le site. Les installateurs restent gérés dans les versions.',
                                    'Version displayed on the website. Installers remain managed in Releases.'
                                )

                            ),

                    ]),

                Section::make(

                    self::label(
                        'Présentation du logiciel',
                        'Software presentation'
                    )

                )

                    ->description(
                        $this->languageDescription()
                    )

                    ->schema([

                        TextInput::make('product_title')

                            ->label(

                                self::label(
                                    'Titre du logiciel',
                                    'Software title'
                                )

                            )

                            ->maxLength(255),

                        Textarea::make('product_description')

                            ->label(

                                self::label(
                                    'Description',
                                    'Description'
                                )

                            )

                            ->rows(6)

                            ->maxLength(20000),

                    ]),

            ]);
    }

    // ============================================
    // 04. FONCTIONNALITES
    // ============================================

    protected function featuresTab(): Tab
    {
        return Tab::make(

            self::label(
                'Fonctionnalités',
                'Features'
            )

        )

            ->icon('heroicon-o-list-bullet')

            ->schema([

                Section::make(

                    self::label(
                        'Présentation commerciale',
                        'Commercial presentation'
                    )

                )

                    ->description(
                        $this->languageDescription()
                    )

                    ->schema([

                        TextInput::make(
                            'checkout_license_title'
                        )

                            ->label(

                                self::label(
                                    'Intitulé de la licence',
                                    'License title'
                                )

                            )

                            ->maxLength(255),

                        Textarea::make(
                            'checkout_features'
                        )

                            ->label(

                                self::label(
                                    'Fonctionnalités',
                                    'Features'
                                )

                            )

                            ->helperText(

                                self::label(
                                    'Une fonctionnalité par ligne.',
                                    'One feature per line.'
                                )

                            )

                            ->rows(12)

                            ->maxLength(20000),

                    ]),

            ]);
    }

    // ============================================
    // 05. TARIFICATION
    // ============================================

    protected function pricingTab(): Tab
    {
        return Tab::make(

            self::label(
                'Tarification',
                'Pricing'
            )

        )

            ->icon('heroicon-o-banknotes')

            ->schema([

                Section::make(

                    self::label(
                        'Tarifs des licences',
                        'License prices'
                    )

                )

                    ->description(

                        self::label(
                            'Les modifications concernent les prochains achats. Les commandes existantes conservent leurs montants.',
                            'Changes apply to future purchases. Existing orders retain their amounts.'
                        )

                    )

                    ->schema([

                        TextInput::make('license_week_days')->label('Durée semaine / Week days')->numeric()->rule('integer')->required()->minValue(1)->maxValue(3650),
                        TextInput::make('license_month_days')->label('Durée mois / Month days')->numeric()->rule('integer')->required()->minValue(1)->maxValue(3650),
                        TextInput::make('license_year_days')->label('Durée année / Year days')->numeric()->rule('integer')->required()->minValue(1)->maxValue(3650),
                        TextInput::make('pricing_exchange_rate')->label('CDF pour 1 USD (0 = prix CDF manuel) / CDF per USD (0 = manual)')->numeric()->rule('integer')->required()->minValue(0)->maxValue(100000),
                        TextInput::make('pricing_cdf_rounding')->label('Pas d’arrondi CDF / CDF rounding step')->numeric()->rule('integer')->required()->minValue(1)->maxValue(100000),
                        TextInput::make('price_week_usd')->label(self::label('Semaine USD (0 = indisponible)', 'Week USD (0 = unavailable)'))->numeric()->rule('integer')->required()->minValue(0)->maxValue(99999999),
                        TextInput::make('price_week_cdf')->label(self::label('Semaine CDF (0 = indisponible)', 'Week CDF (0 = unavailable)'))->numeric()->rule('integer')->required()->minValue(0)->maxValue(99999999),
                        TextInput::make('price_month_usd')->label(self::label('Mois USD (0 = indisponible)', 'Month USD (0 = unavailable)'))->numeric()->rule('integer')->required()->minValue(0)->maxValue(99999999),
                        TextInput::make('price_month_cdf')->label(self::label('Mois CDF (0 = indisponible)', 'Month CDF (0 = unavailable)'))->numeric()->rule('integer')->required()->minValue(0)->maxValue(99999999),
                        TextInput::make('price_cdf')

                            ->label(

                                self::label(
                                    'Prix en CDF',
                                    'Price in CDF'
                                )

                            )

                            ->numeric()

                            ->required()

                            ->minValue(
                                self::MIN_PRICE
                            )

                            ->maxValue(
                                self::MAX_PRICE
                            )

                            ->suffix('CDF'),

                        TextInput::make('price_usd')

                            ->label(

                                self::label(
                                    'Prix en USD',
                                    'Price in USD'
                                )

                            )

                            ->numeric()

                            ->required()

                            ->minValue(
                                self::MIN_PRICE
                            )

                            ->maxValue(
                                self::MAX_PRICE
                            )

                            ->suffix('USD'),

                        Select::make('default_currency')

                            ->label(

                                self::label(
                                    'Devise par défaut',
                                    'Default currency'
                                )

                            )

                            ->options([

                                'CDF' => 'CDF',

                                'USD' => 'USD',

                            ])

                            ->required(),

                    ])

                    ->columns(['default' => 1, 'xl' => 3]),

                Section::make(

                    self::label(
                        'Compatibilité historique',
                        'Legacy compatibility'
                    )

                )

                    ->schema([

                        TextInput::make('default_price')

                            ->label(

                                self::label(
                                    'Ancien prix par défaut',
                                    'Legacy default price'
                                )

                            )

                            ->numeric()

                            ->minValue(0)

                            ->maxValue(
                                self::MAX_PRICE
                            )

                            ->nullable(),

                    ]),

            ]);
    }

    // ============================================
    // 06. PARAMETRES COMMERCIAUX
    // ============================================

    protected function commercialTab(): Tab
    {
        return Tab::make(

            self::label(
                'Commerce',
                'Commerce'
            )

        )

            ->icon('heroicon-o-shopping-bag')

            ->schema([

                // =================================
                // PROMOTIONS
                // =================================

                Section::make(

                    self::label(
                        'Promotions',
                        'Promotions'
                    )

                )

                    ->schema([

                        Toggle::make('promotions_enabled')

                            ->label(

                                self::label(
                                    'Activer les promotions',
                                    'Enable promotions'
                                )

                            )

                            ->helperText(

                                self::label(
                                    'Autorise les codes promotionnels existants lors du paiement.',
                                    'Allows existing promotion codes during checkout.'
                                )

                            ),

                    ]),

                // =================================
                // FIDELITE
                // =================================

                Section::make(

                    self::label(
                        'Programme de fidélité',
                        'Loyalty program'
                    )

                )

                    ->schema([

                        Toggle::make('loyalty_enabled')

                            ->label(

                                self::label(
                                    'Activer le programme de fidélité',
                                    'Enable loyalty program'
                                )

                            )

                            ->helperText(

                                self::label(
                                    'Autorise les récompenses pour les achats admissibles et confirmés.',
                                    'Allows rewards for eligible confirmed purchases.'
                                )

                            ),

                        TextInput::make(
                            'loyalty_purchase_points'
                        )

                            ->label(

                                self::label(
                                    'Points attribués par achat',
                                    'Points awarded per purchase'
                                )

                            )

                            ->numeric()

                            ->rules(['integer'])

                            ->required()

                            ->minValue(
                                LoyaltyService::MIN_PURCHASE_POINTS
                            )

                            ->maxValue(
                                LoyaltyService::MAX_PURCHASE_POINTS
                            )

                            ->helperText(

                                self::label(

                                    'Valeur par défaut : '
                                    . LoyaltyService::DEFAULT_PURCHASE_POINTS
                                    . ' points.',

                                    'Default value: '
                                    . LoyaltyService::DEFAULT_PURCHASE_POINTS
                                    . ' points.'

                                )

                            ),

                    ])

                    ->columns(['default' => 1, 'lg' => 2]),

                // =================================
                // MARKETING
                // =================================

                Section::make(

                    self::label(
                        'Communications commerciales',
                        'Marketing communications'
                    )

                )

                    ->schema([

                        Toggle::make('marketing_enabled')

                            ->label(

                                self::label(
                                    'Activer les campagnes commerciales',
                                    'Enable marketing campaigns'
                                )

                            )

                            ->helperText(

                                self::label(
                                    'Les campagnes restent soumises au consentement des clients et aux protections existantes.',
                                    'Campaigns remain subject to customer consent and existing security protections.'
                                )

                            ),

                    ]),

            ]);
    }

    // ============================================
    // 07. NOTIFICATIONS
    // ============================================

    protected function notificationsTab(): Tab
    {
        return Tab::make(

            self::label(
                'Notifications',
                'Notifications'
            )

        )

            ->icon('heroicon-o-bell')

            ->schema([

                // =================================
                // MISES A JOUR
                // =================================

                Section::make(

                    self::label(
                        'Notifications de mises à jour',
                        'Update notifications'
                    )

                )

                    ->description(

                        self::label(
                            'Préférences globales. Leur envoi automatique reste soumis au raccordement du service de notification.',
                            'Global preferences. Automatic delivery requires the notification service to be connected.'
                        )

                    )

                    ->schema([

                        Toggle::make('notify_new_version')

                            ->label(

                                self::label(
                                    'Nouvelle version disponible',
                                    'New version available'
                                )

                            ),

                        Toggle::make('notify_new_features')

                            ->label(

                                self::label(
                                    'Nouvelles fonctionnalités',
                                    'New features'
                                )

                            ),

                    ])

                    ->columns(['default' => 1, 'lg' => 2]),

                // =================================
                // LICENCES
                // =================================

                Section::make(

                    self::label(
                        'Notifications de licences',
                        'License notifications'
                    )

                )

                    ->schema([

                        Toggle::make('notify_activation')

                            ->label(

                                self::label(
                                    'Activation de licence',
                                    'License activation'
                                )

                            ),

                        Toggle::make('notify_reset')

                            ->label(

                                self::label(
                                    'Réinitialisation de licence',
                                    'License reset'
                                )

                            ),

                        Toggle::make('notify_block')

                            ->label(

                                self::label(
                                    'Blocage de licence',
                                    'License blocking'
                                )

                            ),

                        Toggle::make('notify_unblock')

                            ->label(

                                self::label(
                                    'Déblocage de licence',
                                    'License unblocking'
                                )

                            ),

                    ])

                    ->columns(['default' => 1, 'lg' => 2]),

            ]);
    }

    // ============================================
    // 08. MAINTENANCE
    // ============================================

    protected function maintenanceTab(): Tab
    {
        return Tab::make(

            self::label(
                'Maintenance',
                'Maintenance'
            )

        )

            ->icon('heroicon-o-wrench-screwdriver')

            ->schema([

                Section::make(

                    self::label(
                        'Disponibilité du site',
                        'Website availability'
                    )

                )

                    ->schema([

                        Toggle::make('maintenance_mode')

                            ->label(

                                self::label(
                                    'Activer le mode maintenance',
                                    'Enable maintenance mode'
                                )

                            )

                            ->helperText(

                                self::label(
                                    'Applique les règles de maintenance existantes.',
                                    'Applies the existing maintenance rules.'
                                )

                            ),

                    ]),

                Section::make(

                    self::label(
                        'Message de maintenance',
                        'Maintenance message'
                    )

                )

                    ->description(
                        $this->languageDescription()
                    )

                    ->schema([

                        Textarea::make(
                            'maintenance_message'
                        )

                            ->label(

                                self::label(
                                    'Message',
                                    'Message'
                                )

                            )

                            ->rows(5)

                            ->maxLength(10000),

                    ]),

            ]);
    }

    // ============================================
    // PARAMETRES AUTORISES
    // ============================================

    protected function allowedKeys(): array
    {
        return array_values(

            array_unique([

                ...self::SHARED_KEYS,

                ...self::LOCALIZED_KEYS,

                ...self::NOTIFICATION_KEYS,

                ...array_keys(
                    MonitoringSettings::defaults()
                ),

                ...array_keys(
                    ClientInstallationSettings::defaults()
                ),

                ...array_keys(
                    TranslationSettings::defaults()
                ),

            ])

        );
    }

    // ============================================
    // NORMALISATION DES FONCTIONNALITES
    // ============================================

    protected function normalizeFeatures(
        ?string $value
    ): array {

        $items = preg_split(

            '/\r\n|\r|\n/',

            $value ?? ''

        );

        if ($items === false) {

            return [];
        }

        return array_values(

            array_filter(

                array_map(
                    'trim',
                    $items
                ),

                fn ($item) => $item !== ''

            )

        );
    }

    // ============================================
    // COMPARAISON DES VALEURS
    // ============================================

    protected function comparableValue(
        mixed $value
    ): mixed {

        if ($value === null) {

            return '';
        }

        return Setting::normalizeValue(
            $value
        );
    }

    // ============================================
    // IDENTIFICATION DES MODIFICATIONS
    // ============================================

    protected function changedSettings(
        array $data
    ): array {

        $changes = [];

        foreach ($data as $key => $value) {

            $previous = $this->initialData[$key]
                ?? null;

            if (

                $this->comparableValue($previous)

                === $this->comparableValue($value)

            ) {

                continue;
            }

            $changes[$key] = $value;
        }

        return $changes;
    }

    // ============================================
    // ENREGISTREMENT DES PARAMETRES
    // ============================================

    public function save(): void
    {
        // ========================================
        // 01. AUTORISATION
        // ========================================

        abort_unless(
            static::canAccess(),
            403
        );

        // ========================================
        // 02. PROTECTION DE LA LANGUE
        // ========================================

        if (

            !in_array(

                $this->editingLocale,

                ['fr', 'en'],

                true

            )

            || $this->editingLocale
                !== $this->currentLocale()

        ) {

            Notification::make()

                ->title(

                    self::label(
                        'La langue a changé',
                        'Language has changed'
                    )

                )

                ->body(

                    self::label(
                        'Actualisez la page avant de poursuivre.',
                        'Refresh the page before continuing.'
                    )

                )

                ->warning()

                ->send();

            return;
        }

        // ========================================
        // 03. VALIDATION DU FORMULAIRE
        // ========================================

        $data = $this->form->getState();

        if ($this->activeSection === 'general') {
            try {
                foreach (['site_logo_url', 'site_favicon_url'] as $key) {
                    $file = $data[$key . '_upload'] ?? null;
                    if (!$file) continue;
                    if (!$file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
                        throw new \RuntimeException('Invalid upload');
                    }
                    $mime = $file->getMimeType();
                    $ext = ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$mime] ?? null;
                    if (!$ext || $file->getSize() > 2097152 || !@getimagesize($file->getRealPath())) {
                        throw new \RuntimeException('Invalid image');
                    }
                    $name = bin2hex(random_bytes(16)) . '.' . $ext;
                    $path = $file->storeAs('branding', $name, ['disk'=>'r2','visibility'=>'private']);
                    if ($path !== 'branding/' . $name) throw new \RuntimeException('R2 upload failed');
                    $data[$key] = 'gp-brand:' . $name;
                }
            } catch (\Throwable $e) {
                report($e);
                Notification::make()->title(self::label('Importation R2 impossible', 'R2 upload failed'))->danger()->send();
                return;
            }
        }


        $data = array_intersect_key(

            $data,

            array_flip(
                $this->sectionKeys()
            )

        );

        // ========================================
        // 04. VALIDATION COMMERCIALE
        // ========================================

        // The active Filament schema validates its own fields.
        if ($this->activeSection === 'translations') {
            $data = app(TranslationSettingsService::class)->validate($data);
        }

        // ========================================
        // 06. IDENTIFIER LES VALEURS MODIFIEES
        // ========================================

        $changes = $this->changedSettings(
            $data
        );

        if ($changes === []) {

            Notification::make()

                ->title(

                    self::label(
                        'Aucune modification',
                        'No changes'
                    )

                )

                ->info()

                ->send();

            return;
        }

        // ========================================
        // 07. NORMALISATION DES FONCTIONNALITES
        // ========================================

        if (

            array_key_exists(
                'checkout_features',
                $changes
            )

        ) {

            $features = $this->normalizeFeatures(

                $changes['checkout_features']
                    ?? ''

            );

            $changes['checkout_features'] = implode(

                PHP_EOL,

                $features

            );
        }

        // ========================================
        // 08. COMPATIBILITE HISTORIQUE
        // ========================================

        if (

            array_key_exists(
                'default_price',
                $changes
            )

            && blank($changes['default_price'])

        ) {

            unset(
                $changes['default_price']
            );
        }

        // ========================================
        // 09. ENREGISTREMENT MULTILINGUE
        // ========================================

        $payload = $changes;

        foreach (self::LOCALIZED_KEYS as $key) {

            unset(
                $payload[$key]
            );

            if (

                !array_key_exists(
                    $key,
                    $changes
                )

            ) {

                continue;
            }

            $value = $changes[$key] ?? '';

            $localizedKey =

                $key

                . '_'

                . $this->editingLocale;

            $payload[$localizedKey] = $value;

            // Maintenir les anciennes cles
            // francaises pour la compatibilite.

            if ($this->editingLocale === 'fr') {

                $payload[$key] = $value;
            }
        }

        // ========================================
        // 10. VERIFICATION DU CONTENU
        // ========================================

        if ($payload === []) {

            Notification::make()

                ->title(

                    self::label(
                        'Aucune modification enregistrable',
                        'No changes to save'
                    )

                )

                ->info()

                ->send();

            return;
        }

        // ========================================
        // 11. SAUVEGARDE TRANSACTIONNELLE
        // ========================================

        try {

            $this->settings()->setMany(
                $payload
            );

        } catch (\Throwable $exception) {

            report($exception);

            Notification::make()

                ->title(

                    self::label(
                        'Échec de sauvegarde',
                        'Save failed'
                    )

                )

                ->body(

                    self::label(
                        'Les paramètres n’ont pas pu être enregistrés.',
                        'The settings could not be saved.'
                    )

                )

                ->danger()

                ->send();

            return;
        }

        // ========================================
        // 12. ACTUALISATION DU FORMULAIRE
        // ========================================

        $previous = $this->initialData;
        $this->loadSettings();
        $this->saveSummary = [];
        foreach ($changes as $key => $value) {
            $actual = $this->initialData[$key] ?? null;
            if ($this->comparableValue($previous[$key] ?? null) !== $this->comparableValue($actual)) {
                $this->saveSummary[$key] = ['old' => $previous[$key] ?? null, 'new' => $actual];
            }
        }

        // ========================================
        // 13. CONFIRMATION
        // ========================================

        Notification::make()

            ->title(

                self::label(
                    'Paramètres enregistrés',
                    'Settings saved'
                )

            )

            ->body(

                self::label(
                    'Les modifications ont été enregistrées avec succès.',
                    'Your changes have been saved successfully.'
                )

            )

            ->success()

            ->send();
    }
}