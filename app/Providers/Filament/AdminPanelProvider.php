<?php

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel

            ->default()

            ->id('admin')

            ->path('admin')

            // ========================================
            // AUTHENTIFICATION
            // ========================================

            ->login()

            ->profile()

            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->brandName('GESTPHAR')
                    ->recoverable()
                    ->recoveryCodeCount(10),
            ])

            // ========================================
            // IDENTITÉ VISUELLE
            // ========================================

            ->brandName('GESTPHAR Administration')

            ->brandLogo(asset('images/logo.png'))

            ->brandLogoHeight('2.5rem')

            ->favicon(asset('images/logo.png'))

            ->font('Inter')

            ->colors([
                'primary' => Color::Emerald,
                'danger' => Color::Red,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'info' => Color::Blue,
                'gray' => Color::Slate,
            ])

            ->darkMode(true)

            // ========================================
            // TABLEAU DE BORD
            // ========================================

            ->pages([
                Pages\Dashboard::class,
            ])

            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\\Filament\\Widgets'
            )

            ->widgets([
                Widgets\AccountWidget::class,
            ])

            // ========================================
            // RESSOURCES ADMINISTRATIVES
            // ========================================

            ->resources([

                // Gestion commerciale

                \App\Filament\Resources\Orders\OrderResource::class,

                \App\Filament\Resources\Licenses\LicenseResource::class,

                // Contenus du site

                \App\Filament\Resources\Reviews\ReviewResource::class,

                \App\Filament\Resources\Media\MediaResource::class,

                \App\Filament\Resources\Testimonials\TestimonialResource::class,

                \App\Filament\Resources\Releases\ReleaseResource::class,

                // Utilisateurs

                \App\Filament\Resources\Users\UserResource::class,

                // Sécurité

                \App\Filament\Resources\AuditLogs\AuditLogResource::class,

                \App\Filament\Resources\LoginHistories\LoginHistoryResource::class,

                // Relation client

                \App\Filament\Resources\SupportConversations\SupportConversationResource::class,

                // Marketing

                \App\Filament\Resources\PromotionCodes\PromotionCodeResource::class,

                \App\Filament\Resources\Campaigns\CampaignResource::class,

                \App\Filament\Resources\LoyaltyAccounts\LoyaltyAccountResource::class,

            ])

            // ========================================
            // PAGES PERSONNALISÉES
            // ========================================

            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\\Filament\\Pages'
            )

            // ========================================
            // MIDDLEWARES
            // ========================================

            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])

            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}