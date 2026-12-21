<?php

namespace App\Filament\Pages;

use App\Models\Setting;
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
use Illuminate\Support\Facades\DB;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Paramètres';

    protected static ?string $title = 'Paramètres du site';

    protected static ?string $slug = 'parametres-admin';

    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    /**
     * Charger les paramètres existants.
     */
    public function mount(): void
    {
        $this->form->fill([

            // Informations générales

            'site_name' => Setting::get(
                'site_name',
                'GESTPHAR'
            ),

            'support_email' => Setting::get(
                'support_email',
                'support@gestphar.com'
            ),

            'support_phone' => Setting::get(
                'support_phone',
                ''
            ),

            // Accueil français

            'home_title_fr' => Setting::localized(
                'home_title',
                __('messages.hero_title', [], 'fr'),
                'fr'
            ),

            'home_subtitle_fr' => Setting::localized(
                'home_subtitle',
                __('messages.hero_subtitle', [], 'fr'),
                'fr'
            ),

            'home_description_fr' => Setting::localized(
                'home_description',
                __('messages.hero_desc', [], 'fr'),
                'fr'
            ),

            // Accueil anglais

            'home_title_en' => Setting::localized(
                'home_title',
                __('messages.hero_title', [], 'en'),
                'en'
            ),

            'home_subtitle_en' => Setting::localized(
                'home_subtitle',
                __('messages.hero_subtitle', [], 'en'),
                'en'
            ),

            'home_description_en' => Setting::localized(
                'home_description',
                __('messages.hero_desc', [], 'en'),
                'en'
            ),

            // Produit français

            'product_title_fr' => Setting::localized(
                'product_title',
                __('messages.product_title', [], 'fr'),
                'fr'
            ),

            'product_description_fr' => Setting::localized(
                'product_description',
                __('messages.product_desc', [], 'fr'),
                'fr'
            ),

            // Produit anglais

            'product_title_en' => Setting::localized(
                'product_title',
                __('messages.product_title', [], 'en'),
                'en'
            ),

            'product_description_en' => Setting::localized(
                'product_description',
                __('messages.product_desc', [], 'en'),
                'en'
            ),

            'product_version' => Setting::get(
                'product_version',
                '5.0.1'
            ),

            // Intitulé de la licence

            'checkout_license_title_fr' => Setting::localized(
                'checkout_license_title',
                __('messages.checkout_license_title', [], 'fr'),
                'fr'
            ),

            'checkout_license_title_en' => Setting::localized(
                'checkout_license_title',
                __('messages.checkout_license_title', [], 'en'),
                'en'
            ),

            // Fonctionnalités bilingues

            'checkout_features_fr' => Setting::localized(
                'checkout_features',
                $this->defaultFeatures('fr'),
                'fr'
            ),

            'checkout_features_en' => Setting::localized(
                'checkout_features',
                $this->defaultFeatures('en'),
                'en'
            ),

            // Tarifs

            'price_cdf' => Setting::get(
                'price_cdf',
                '500000'
            ),

            'price_usd' => Setting::get(
                'price_usd',
                '180'
            ),

            'default_currency' => Setting::get(
                'default_currency',
                'CDF'
            ),

            // Maintenance

            'maintenance_mode' => Setting::get(
                'maintenance_mode',
                'false'
            ) === 'true',

            'maintenance_message_fr' => Setting::localized(
                'maintenance_message',
                'GESTPHAR est actuellement en maintenance. Veuillez réessayer dans quelques instants.',
                'fr'
            ),

            'maintenance_message_en' => Setting::localized(
                'maintenance_message',
                'GESTPHAR is currently undergoing maintenance. Please try again shortly.',
                'en'
            ),

            // Notifications globales

            'notify_new_version' => Setting::get(
                'notify_new_version',
                'true'
            ) === 'true',

            'notify_reset' => Setting::get(
                'notify_reset',
                'true'
            ) === 'true',

            'notify_activation' => Setting::get(
                'notify_activation',
                'true'
            ) === 'true',

            'notify_block' => Setting::get(
                'notify_block',
                'true'
            ) === 'true',

            'notify_unblock' => Setting::get(
                'notify_unblock',
                'true'
            ) === 'true',

            'notify_new_features' => Setting::get(
                'notify_new_features',
                'true'
            ) === 'true',

        ]);
    }

    /**
     * Fonctionnalités proposées par défaut.
     */
    protected function defaultFeatures(string $locale): string
    {
        $keys = [
            'checkout_feature_offline',
            'checkout_feature_stock',
            'checkout_feature_sales',
            'checkout_feature_alerts',
            'checkout_feature_invoice',
            'checkout_feature_backup',
            'checkout_feature_users',
        ];

        return implode(
            PHP_EOL,
            array_map(
                fn ($key) => __('messages.' . $key, [], $locale),
                $keys
            )
        );
    }

    /**
     * Interface administrative.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Tabs::make('Paramètres GESTPHAR')
                    ->tabs([

                        // =====================================
                        // INFORMATIONS GÉNÉRALES
                        // =====================================

                        Tab::make('Général')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([

                                Section::make('Informations du site')
                                    ->description(
                                        'Gérez l’identité de GESTPHAR et les coordonnées du support.'
                                    )
                                    ->schema([

                                        TextInput::make('site_name')
                                            ->label('Nom du site')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('support_email')
                                            ->label('Adresse e-mail du support')
                                            ->email()
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('support_phone')
                                            ->label('Téléphone du support')
                                            ->tel()
                                            ->placeholder('+243...')
                                            ->maxLength(30),

                                    ])
                                    ->columns(2),

                            ]),

                        // =====================================
                        // PAGE D'ACCUEIL
                        // =====================================

                        Tab::make('Accueil')
                            ->icon('heroicon-o-home')
                            ->schema([

                                Section::make('🇫🇷 Version française')
                                    ->description(
                                        'Contenu affiché lorsque le visiteur sélectionne le français.'
                                    )
                                    ->schema([

                                        TextInput::make('home_title_fr')
                                            ->label('Titre principal')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('home_subtitle_fr')
                                            ->label('Sous-titre')
                                            ->required()
                                            ->maxLength(255),

                                        Textarea::make('home_description_fr')
                                            ->label('Description')
                                            ->rows(4)
                                            ->required()
                                            ->columnSpanFull(),

                                    ])
                                    ->columns(2),

                                Section::make('🇬🇧 Version anglaise')
                                    ->description(
                                        'Contenu affiché lorsque le visiteur sélectionne l’anglais.'
                                    )
                                    ->schema([

                                        TextInput::make('home_title_en')
                                            ->label('Main title')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('home_subtitle_en')
                                            ->label('Subtitle')
                                            ->required()
                                            ->maxLength(255),

                                        Textarea::make('home_description_en')
                                            ->label('Description')
                                            ->rows(4)
                                            ->required()
                                            ->columnSpanFull(),

                                    ])
                                    ->columns(2),

                            ]),

                        // =====================================
                        // PRÉSENTATION DU LOGICIEL
                        // =====================================

                        Tab::make('Produit')
                            ->icon('heroicon-o-computer-desktop')
                            ->schema([

                                Section::make('Version du logiciel')
                                    ->schema([

                                        TextInput::make('product_version')
                                            ->label('Version actuelle')
                                            ->placeholder('5.0.1')
                                            ->required()
                                            ->maxLength(50)
                                            ->helperText(
                                                'Numéro de version affiché sur la présentation du logiciel.'
                                            ),

                                    ]),

                                Section::make('🇫🇷 Présentation française')
                                    ->schema([

                                        TextInput::make('product_title_fr')
                                            ->label('Titre du produit')
                                            ->required()
                                            ->maxLength(255),

                                        Textarea::make('product_description_fr')
                                            ->label('Description du logiciel')
                                            ->rows(5)
                                            ->required(),

                                    ]),

                                Section::make('🇬🇧 Présentation anglaise')
                                    ->schema([

                                        TextInput::make('product_title_en')
                                            ->label('Product title')
                                            ->required()
                                            ->maxLength(255),

                                        Textarea::make('product_description_en')
                                            ->label('Product description')
                                            ->rows(5)
                                            ->required(),

                                    ]),

                            ]),

                        // =====================================
                        // FONCTIONNALITÉS ET LICENCE
                        // =====================================

                        Tab::make('Fonctionnalités')
                            ->icon('heroicon-o-list-bullet')
                            ->schema([

                                Section::make('Intitulé de la licence')
                                    ->description(
                                        'Personnalisez le nom de la licence affiché sur la page d’achat.'
                                    )
                                    ->schema([

                                        TextInput::make('checkout_license_title_fr')
                                            ->label('🇫🇷 Intitulé français')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('checkout_license_title_en')
                                            ->label('🇬🇧 Intitulé anglais')
                                            ->required()
                                            ->maxLength(255),

                                    ])
                                    ->columns(2),

                                Section::make('Fonctionnalités du logiciel')
                                    ->description(
                                        'Ajoutez les fonctionnalités actuelles et les nouveautés de GESTPHAR.'
                                    )
                                    ->schema([

                                        Textarea::make('checkout_features_fr')
                                            ->label('🇫🇷 Fonctionnalités françaises')
                                            ->rows(12)
                                            ->required()
                                            ->helperText(
                                                'Une fonctionnalité par ligne. Ajoutez chaque nouveauté ici.'
                                            ),

                                        Textarea::make('checkout_features_en')
                                            ->label('🇬🇧 English features')
                                            ->rows(12)
                                            ->required()
                                            ->helperText(
                                                'Une fonctionnalité par ligne, dans le même ordre que la version française.'
                                            ),

                                    ])
                                    ->columns(2),

                            ]),

                        // =====================================
                        // TARIFS
                        // =====================================

                        Tab::make('Tarifs')
                            ->icon('heroicon-o-banknotes')
                            ->schema([

                                Section::make('Prix de la licence')
                                    ->description(
                                        'Gérez les tarifs de GESTPHAR dans les devises disponibles.'
                                    )
                                    ->schema([

                                        TextInput::make('price_cdf')
                                            ->label('Prix en francs congolais')
                                            ->suffix('CDF')
                                            ->numeric()
                                            ->minValue(1)
                                            ->step(1)
                                            ->rules(['integer'])
                                            ->required(),

                                        TextInput::make('price_usd')
                                            ->label('Prix en dollars américains')
                                            ->suffix('USD')
                                            ->numeric()
                                            ->minValue(0.01)
                                            ->step(0.01)
                                            ->required(),

                                        Select::make('default_currency')
                                            ->label('Devise par défaut')
                                            ->options([
                                                'CDF' => 'Franc congolais (CDF)',
                                                'USD' => 'Dollar américain (USD)',
                                            ])
                                            ->required()
                                            ->default('CDF'),

                                    ])
                                    ->columns(2),

                            ]),

                        // =====================================
                        // MAINTENANCE
                        // =====================================

                        Tab::make('Maintenance')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->schema([

                                Section::make('Disponibilité du site')
                                    ->schema([

                                        Toggle::make('maintenance_mode')
                                            ->label('Activer le mode maintenance')
                                            ->helperText(
                                                'Enregistre le statut de maintenance du site.'
                                            ),

                                        Textarea::make('maintenance_message_fr')
                                            ->label('🇫🇷 Message français')
                                            ->rows(4),

                                        Textarea::make('maintenance_message_en')
                                            ->label('🇬🇧 Message anglais')
                                            ->rows(4),

                                    ]),

                            ]),

                        // =====================================
                        // NOTIFICATIONS
                        // =====================================

                        Tab::make('Notifications')
                            ->icon('heroicon-o-bell')
                            ->schema([

                                Section::make('Notifications globales')
                                    ->description(
                                        'Gérez les préférences globales de notification de GESTPHAR.'
                                    )
                                    ->schema([

                                        Toggle::make('notify_new_version')
                                            ->label('Nouvelle version disponible')
                                            ->helperText(
                                                'Notification lors de la publication d’une version.'
                                            ),

                                        Toggle::make('notify_reset')
                                            ->label('Réinitialisation de licence'),

                                        Toggle::make('notify_activation')
                                            ->label('Activation de licence'),

                                        Toggle::make('notify_block')
                                            ->label('Blocage de licence'),

                                        Toggle::make('notify_unblock')
                                            ->label('Déblocage de licence'),

                                        Toggle::make('notify_new_features')
                                            ->label('Nouvelles fonctionnalités')
                                            ->helperText(
                                                'Préférence de notification concernant les nouveautés.'
                                            ),

                                    ])
                                    ->columns(2),

                            ]),

                    ])
                    ->columnSpanFull(),

            ])
            ->statePath('data');
    }

    /**
     * Enregistrer les paramètres.
     */
    public function save(): void
    {
        $data = $this->form->getState();

        // Vérifier que les deux listes contiennent
        // le même nombre de fonctionnalités.

        $featuresFr = $this->normalizeFeatures(
            $data['checkout_features_fr'] ?? ''
        );

        $featuresEn = $this->normalizeFeatures(
            $data['checkout_features_en'] ?? ''
        );

        if (
            count($featuresFr) === 0 ||
            count($featuresFr) !== count($featuresEn)
        ) {
            Notification::make()
                ->title('Vérifiez les fonctionnalités')
                ->body(
                    'Les listes française et anglaise doivent contenir le même nombre de fonctionnalités.'
                )
                ->warning()
                ->send();

            return;
        }

        $data['checkout_features_fr'] = implode(
            PHP_EOL,
            $featuresFr
        );

        $data['checkout_features_en'] = implode(
            PHP_EOL,
            $featuresEn
        );

        DB::transaction(function () use ($data) {

            // Enregistrer les nouveaux paramètres.

            foreach ($data as $key => $value) {
                Setting::set($key, $value ?? '');
            }

            // Maintenir la compatibilité avec les anciens
            // fichiers utilisant les paramètres français.

            $legacyKeys = [
                'home_title' => 'home_title_fr',
                'home_subtitle' => 'home_subtitle_fr',
                'home_description' => 'home_description_fr',
                'product_title' => 'product_title_fr',
                'product_description' => 'product_description_fr',
                'checkout_features' => 'checkout_features_fr',
                'checkout_license_title' => 'checkout_license_title_fr',
                'maintenance_message' => 'maintenance_message_fr',
            ];

            foreach ($legacyKeys as $oldKey => $newKey) {
                Setting::set(
                    $oldKey,
                    $data[$newKey] ?? ''
                );
            }

        });

        Notification::make()
            ->title('Paramètres enregistrés')
            ->body(
                'Les paramètres de GESTPHAR ont été mis à jour avec succès.'
            )
            ->success()
            ->send();
    }

    /**
     * Nettoyer une liste de fonctionnalités.
     */
    protected function normalizeFeatures(?string $value): array
    {
        $items = preg_split(
            '/\r\n|\r|\n/',
            $value ?? ''
        );

        return array_values(
            array_filter(
                array_map('trim', $items),
                fn ($item) => $item !== ''
            )
        );
    }
}