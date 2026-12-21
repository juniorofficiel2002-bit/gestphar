<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\SettingsService;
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

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Paramètres';

    protected static ?string $title = 'Centre de configuration';

    protected static ?string $slug = 'parametres-admin';

    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    protected function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    /**
     * Charger les paramètres.
     */
    public function mount(): void
    {
        $this->form->fill([

            // GÉNÉRAL

            'site_name' => $this->settings()->get('site_name'),

            'support_email' => $this->settings()->get('support_email'),

            'support_phone' => $this->settings()->get('support_phone'),

            // ACCUEIL FRANÇAIS

            'home_title_fr' => Setting::localized(
                'home_title',
                '',
                'fr'
            ),

            'home_subtitle_fr' => Setting::localized(
                'home_subtitle',
                '',
                'fr'
            ),

            'home_description_fr' => Setting::localized(
                'home_description',
                '',
                'fr'
            ),

            // ACCUEIL ANGLAIS

            'home_title_en' => Setting::localized(
                'home_title',
                '',
                'en'
            ),

            'home_subtitle_en' => Setting::localized(
                'home_subtitle',
                '',
                'en'
            ),

            'home_description_en' => Setting::localized(
                'home_description',
                '',
                'en'
            ),

            // LOGICIEL

            'product_title_fr' => Setting::localized(
                'product_title',
                '',
                'fr'
            ),

            'product_description_fr' => Setting::localized(
                'product_description',
                '',
                'fr'
            ),

            'product_title_en' => Setting::localized(
                'product_title',
                '',
                'en'
            ),

            'product_description_en' => Setting::localized(
                'product_description',
                '',
                'en'
            ),

            'product_version' => $this->settings()->get(
                'product_version'
            ),

            // LICENCE ET CHECKOUT

            'checkout_license_title_fr' => Setting::localized(
                'checkout_license_title',
                '',
                'fr'
            ),

            'checkout_license_title_en' => Setting::localized(
                'checkout_license_title',
                '',
                'en'
            ),

            'checkout_features_fr' => Setting::localized(
                'checkout_features',
                '',
                'fr'
            ),

            'checkout_features_en' => Setting::localized(
                'checkout_features',
                '',
                'en'
            ),

            // TARIFICATION

            'default_price' => $this->settings()->get(
                'default_price'
            ),

            'price_cdf' => $this->settings()->get(
                'price_cdf'
            ),

            'price_usd' => $this->settings()->get(
                'price_usd'
            ),

            'default_currency' => $this->settings()->get(
                'default_currency'
            ),

            // MAINTENANCE

            'maintenance_mode' => $this->settings()->boolean(
                'maintenance_mode'
            ),

            'maintenance_message_fr' => Setting::localized(
                'maintenance_message',
                '',
                'fr'
            ),

            'maintenance_message_en' => Setting::localized(
                'maintenance_message',
                '',
                'en'
            ),

            // NOTIFICATIONS

            'notify_new_version' => $this->settings()->boolean(
                'notify_new_version',
                true
            ),

            'notify_reset' => $this->settings()->boolean(
                'notify_reset',
                true
            ),

            'notify_activation' => $this->settings()->boolean(
                'notify_activation',
                true
            ),

            'notify_block' => $this->settings()->boolean(
                'notify_block',
                true
            ),

            'notify_unblock' => $this->settings()->boolean(
                'notify_unblock',
                true
            ),

            'notify_new_features' => $this->settings()->boolean(
                'notify_new_features',
                true
            ),

        ]);
    }

    /**
     * Construire le formulaire.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Tabs::make('Configuration GESTPHAR')
                    ->persistTabInQueryString()
                    ->contained(false)
                    ->tabs([

                        // GÉNÉRAL

                        Tab::make('Général')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([

                                Section::make('Identité de GESTPHAR')
                                    ->description(
                                        'Informations principales de votre plateforme.'
                                    )
                                    ->schema([

                                        TextInput::make('site_name')
                                            ->label('Nom du site')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('support_email')
                                            ->label('Adresse e-mail')
                                            ->email()
                                            ->required(),

                                        TextInput::make('support_phone')
                                            ->label('Téléphone')
                                            ->tel()
                                            ->maxLength(30),

                                    ])
                                    ->columns(2),

                            ]),

                        // ACCUEIL

                        Tab::make('Accueil')
                            ->icon('heroicon-o-home')
                            ->schema([

                                Section::make('Version française')
                                    ->schema([

                                        TextInput::make('home_title_fr')
                                            ->label('Titre principal')
                                            ->required(),

                                        TextInput::make('home_subtitle_fr')
                                            ->label('Sous-titre')
                                            ->required(),

                                        Textarea::make('home_description_fr')
                                            ->label('Description')
                                            ->rows(4)
                                            ->required()
                                            ->columnSpanFull(),

                                    ])
                                    ->columns(2),

                                Section::make('Version anglaise')
                                    ->schema([

                                        TextInput::make('home_title_en')
                                            ->label('Main title')
                                            ->required(),

                                        TextInput::make('home_subtitle_en')
                                            ->label('Subtitle')
                                            ->required(),

                                        Textarea::make('home_description_en')
                                            ->label('Description')
                                            ->rows(4)
                                            ->required()
                                            ->columnSpanFull(),

                                    ])
                                    ->columns(2),

                            ]),

                        // LOGICIEL

                        Tab::make('Logiciel')
                            ->icon('heroicon-o-computer-desktop')
                            ->schema([

                                Section::make('Version')
                                    ->schema([

                                        TextInput::make('product_version')
                                            ->label('Version actuelle')
                                            ->required()
                                            ->maxLength(50),

                                    ]),

                                Section::make('Présentation française')
                                    ->schema([

                                        TextInput::make('product_title_fr')
                                            ->label('Titre du logiciel')
                                            ->required(),

                                        Textarea::make('product_description_fr')
                                            ->label('Description')
                                            ->rows(5)
                                            ->required(),

                                    ]),

                                Section::make('English presentation')
                                    ->schema([

                                        TextInput::make('product_title_en')
                                            ->label('Product title')
                                            ->required(),

                                        Textarea::make('product_description_en')
                                            ->label('Description')
                                            ->rows(5)
                                            ->required(),

                                    ]),

                            ]),

                        // FONCTIONNALITÉS

                        Tab::make('Fonctionnalités')
                            ->icon('heroicon-o-list-bullet')
                            ->schema([

                                Section::make('Intitulé de licence')
                                    ->schema([

                                        TextInput::make('checkout_license_title_fr')
                                            ->label('Intitulé français'),

                                        TextInput::make('checkout_license_title_en')
                                            ->label('Intitulé anglais'),

                                    ])
                                    ->columns(2),

                                Section::make('Fonctionnalités du checkout')
                                    ->description(
                                        'Une fonctionnalité par ligne. Conservez le même ordre dans les deux langues.'
                                    )
                                    ->schema([

                                        Textarea::make('checkout_features_fr')
                                            ->label('Fonctionnalités françaises')
                                            ->rows(12)
                                            ->required(),

                                        Textarea::make('checkout_features_en')
                                            ->label('English features')
                                            ->rows(12)
                                            ->required(),

                                    ])
                                    ->columns(2),

                            ]),

                        // TARIFICATION

                        Tab::make('Tarification')
                            ->icon('heroicon-o-banknotes')
                            ->schema([

                                Section::make('Tarifs des licences')
                                    ->schema([

                                        TextInput::make('price_cdf')
                                            ->label('Prix en CDF')
                                            ->numeric()
                                            ->minValue(1)
                                            ->required(),

                                        TextInput::make('price_usd')
                                            ->label('Prix en USD')
                                            ->numeric()
                                            ->minValue(0.01)
                                            ->required(),

                                        Select::make('default_currency')
                                            ->label('Devise par défaut')
                                            ->options([
                                                'CDF' => 'Franc congolais (CDF)',
                                                'USD' => 'Dollar américain (USD)',
                                            ])
                                            ->required(),

                                    ])
                                    ->columns(3),

                                Section::make('Compatibilité historique')
                                    ->description(
                                        'Ancien paramètre conservé indépendamment des nouveaux tarifs.'
                                    )
                                    ->schema([

                                        TextInput::make('default_price')
                                            ->label('Ancien prix par défaut')
                                            ->numeric()
                                            ->minValue(0),

                                    ]),

                            ]),

                        // MAINTENANCE

                        Tab::make('Maintenance')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->schema([

                                Section::make('Disponibilité du site')
                                    ->schema([

                                        Toggle::make('maintenance_mode')
                                            ->label('Activer la maintenance')
                                            ->helperText(
                                                'Bloque les visiteurs et clients sans supprimer les données.'
                                            ),

                                    ]),

                                Section::make('Message français')
                                    ->schema([

                                        Textarea::make('maintenance_message_fr')
                                            ->label('Message')
                                            ->rows(4),

                                    ]),

                                Section::make('English message')
                                    ->schema([

                                        Textarea::make('maintenance_message_en')
                                            ->label('Message')
                                            ->rows(4),

                                    ]),

                            ]),

                        // NOTIFICATIONS

                        Tab::make('Notifications')
                            ->icon('heroicon-o-bell')
                            ->schema([

                                Section::make('Notifications globales')
                                    ->schema([

                                        Toggle::make('notify_new_version')
                                            ->label('Nouvelle version disponible'),

                                        Toggle::make('notify_reset')
                                            ->label('Réinitialisation de licence'),

                                        Toggle::make('notify_activation')
                                            ->label('Activation de licence'),

                                        Toggle::make('notify_block')
                                            ->label('Blocage de licence'),

                                        Toggle::make('notify_unblock')
                                            ->label('Déblocage de licence'),

                                        Toggle::make('notify_new_features')
                                            ->label('Nouvelles fonctionnalités'),

                                    ])
                                    ->columns(2),

                            ]),

                    ])
                    ->columnSpanFull(),

            ])
            ->statePath('data');
    }

    /**
     * Enregistrer les paramètres et leur historique.
     */
    public function save(): void
    {
        $data = $this->form->getState();

        $featuresFr = $this->normalizeFeatures(
            $data['checkout_features_fr'] ?? ''
        );

        $featuresEn = $this->normalizeFeatures(
            $data['checkout_features_en'] ?? ''
        );

        if (
            count($featuresFr) === 0
            || count($featuresFr) !== count($featuresEn)
        ) {
            Notification::make()
                ->title('Fonctionnalités invalides')
                ->body(
                    'Les listes françaises et anglaises doivent contenir le même nombre de fonctionnalités.'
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

        // Compatibilité avec les anciennes clés.

        $legacyKeys = [

            'home_title' => 'home_title_fr',

            'home_subtitle' => 'home_subtitle_fr',

            'home_description' => 'home_description_fr',

            'product_title' => 'product_title_fr',

            'product_description' => 'product_description_fr',

            'checkout_license_title' =>
                'checkout_license_title_fr',

            'checkout_features' =>
                'checkout_features_fr',

            'maintenance_message' =>
                'maintenance_message_fr',

        ];

        foreach ($legacyKeys as $legacyKey => $newKey) {
            $data[$legacyKey] = $data[$newKey] ?? '';
        }

        try {

            $this->settings()->setMany($data);

            Notification::make()
                ->title('Paramètres enregistrés')
                ->body(
                    'Les modifications ont été enregistrées et journalisées.'
                )
                ->success()
                ->send();

        } catch (\Throwable $exception) {

            report($exception);

            Notification::make()
                ->title('Échec de sauvegarde')
                ->body(
                    'Les paramètres n’ont pas pu être enregistrés.'
                )
                ->danger()
                ->send();
        }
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
