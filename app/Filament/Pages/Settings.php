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
use Filament\Schemas\Schema;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Paramètres';
    protected static ?string $title = 'Paramètres du site';
    protected static ?string $slug = 'parametres-admin';
    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'site_name' => Setting::get('site_name', 'GESTPHAR'),
            'support_email' => Setting::get('support_email', 'support@gestphar.com'),
            'support_phone' => Setting::get('support_phone', ''),
            'home_title' => Setting::get('home_title', 'Gérez votre pharmacie'),
            'home_subtitle' => Setting::get('home_subtitle', 'en toute simplicité.'),
            'home_description' => Setting::get('home_description', 'GESTPHAR est la solution complète et 100% hors-ligne pour gérer vos ventes, stocks, alertes et factures en RDC.'),
            'product_title' => Setting::get('product_title', 'GESTPHAR - Édition Officielle'),
            'product_description' => Setting::get('product_description', ''),
            'product_version' => Setting::get('product_version', '5.0.1'),
            'price_cdf' => Setting::get('price_cdf', '500000'),
            'price_usd' => Setting::get('price_usd', '180'),
            'default_currency' => Setting::get('default_currency', 'CDF'),
            'checkout_features' => Setting::get('checkout_features', "100% hors-ligne\nGestion des stocks\nFactures PDF\nSauvegardes automatiques"),
            'maintenance_mode' => Setting::get('maintenance_mode', 'false') === 'true',
            'maintenance_message' => Setting::get('maintenance_message', ''),
            'notify_new_version' => Setting::get('notify_new_version', 'true') === 'true',
            'notify_reset' => Setting::get('notify_reset', 'true') === 'true',
            'notify_activation' => Setting::get('notify_activation', 'true') === 'true',
            'notify_block' => Setting::get('notify_block', 'true') === 'true',
            'notify_unblock' => Setting::get('notify_unblock', 'true') === 'true',
            'notify_new_features' => Setting::get('notify_new_features', 'true') === 'true',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Schemas\Components\Section::make('Général')
                    ->schema([
                        TextInput::make('site_name')->label('Nom du site')->required(),
                        TextInput::make('support_email')->label('Email de support')->email()->required(),
                        TextInput::make('support_phone')->label('Téléphone de support'),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Page d\'accueil')
                    ->schema([
                        TextInput::make('home_title')->label('Titre principal'),
                        TextInput::make('home_subtitle')->label('Sous-titre'),
                        Textarea::make('home_description')->label('Description')->rows(3),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Produit')
                    ->schema([
                        TextInput::make('product_title')->label('Titre du produit'),
                        TextInput::make('product_version')->label('Version actuelle'),
                        Textarea::make('product_description')->label('Description')->rows(3),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Tarifs')
                    ->schema([
                        TextInput::make('price_cdf')->label('Prix en CDF')->numeric()->required(),
                        TextInput::make('price_usd')->label('Prix en USD')->numeric()->required(),
                        Select::make('default_currency')->label('Devise par défaut')
                            ->options(['CDF' => 'CDF', 'USD' => 'USD'])->default('CDF'),
                    ])->columns(2),

                \Filament\Schemas\Components\Section::make('Checkout - Fonctionnalités')
                    ->schema([
                        Textarea::make('checkout_features')
                            ->label('Fonctionnalités affichées sur la page checkout')
                            ->rows(6)
                            ->helperText('Une fonctionnalité par ligne. Elles s\'affichent sur la page de paiement.'),
                    ]),

                \Filament\Schemas\Components\Section::make('Maintenance')
                    ->schema([
                        Toggle::make('maintenance_mode')->label('Mode maintenance'),
                        Textarea::make('maintenance_message')->label('Message de maintenance')->rows(2),
                    ]),

                \Filament\Schemas\Components\Section::make('Notifications (globales)')
                    ->schema([
                        Toggle::make('notify_new_version')->label('Nouvelle version disponible'),
                        Toggle::make('notify_reset')->label('Réinitialisation de licence'),
                        Toggle::make('notify_activation')->label('Activation de licence'),
                        Toggle::make('notify_block')->label('Blocage de licence'),
                        Toggle::make('notify_unblock')->label('Déblocage de licence'),
                        Toggle::make('notify_new_features')->label('Nouvelles fonctionnalités'),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Notification::make()
            ->title('Paramètres enregistrés')
            ->success()
            ->send();
    }
}