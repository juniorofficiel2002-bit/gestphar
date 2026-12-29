<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Support\AdminNavigation;
use App\Http\Middleware\SetLocale;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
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
        \Filament\Support\Facades\FilamentAsset::register([
            \Filament\Support\Assets\Css::make(
                'gestphar-admin-audit',
                asset('css/gestphar-admin-audit.css') . '?v=1'
            ),
        ]);

        return $panel
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                fn (): \Illuminate\Support\HtmlString =>
                    new \Illuminate\Support\HtmlString(
                        '<link rel="stylesheet" href="' .
                        e(asset('css/gestphar-responsive.css')) .
                        '">'
                    )
            )

            ->default()

            ->id('admin')
            ->authGuard('admin')

            ->path('admin')

            // ========================================
            // AUTHENTIFICATION
            // ========================================

            ->login(Login::class)

            ->profile()

            ->multiFactorAuthentication([

                AppAuthentication::make()

                    ->brandName('GESTPHAR')

                    ->recoverable()

                    ->recoveryCodeCount(10),

            ])

            // ========================================
            // IDENTITE VISUELLE
            // ========================================

            ->brandName('GESTPHAR Administration')

            ->brandLogo(
                fn () => \App\Models\Setting::portalImage('site_logo_url')
            )

            ->brandLogoHeight('2.5rem')

            ->favicon(
                fn () => \App\Models\Setting::portalImage('site_favicon_url')
            )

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
            // MENU LATERAL
            // ========================================

            ->sidebarCollapsibleOnDesktop()

            ->sidebarWidth('17rem')

            ->collapsedSidebarWidth('4.5rem')

            ->collapsibleNavigationGroups()

            // ========================================
            // CATEGORIES ADMINISTRATIVES
            // ========================================

            ->navigationGroups(

                array_map(

                    static fn (string $group): NavigationGroup =>

                        NavigationGroup::make()

                            ->label(
                                static fn (): string =>
                                    AdminNavigation::label($group)
                            )

                            ->collapsed(
                                $group !== AdminNavigation::OVERVIEW
                            ),

                    AdminNavigation::orderedGroups()

                )

            )

            // ========================================
            // NAVIGATION VERS LE SITE PUBLIC
            // ========================================

            ->navigationItems([

                NavigationItem::make('visit-website')

                    ->label(
                        fn (): string =>
                            app()->getLocale() === 'en'

                                ? 'Visit website'

                                : 'Voir le site'
                    )

                    ->group(
                        fn (): string =>
                            AdminNavigation::label(
                                AdminNavigation::NAVIGATION
                            )
                    )

                    ->icon('heroicon-o-globe-alt')

                    ->url(
                        fn (): string => route('home'),

                        shouldOpenInNewTab: true
                    )

                    ->visible(
                        fn (): bool =>
                            auth()->check()

                            && (bool) auth()->user()->is_admin
                    )

                    ->sort(10),

            ])

            // ========================================
            // NOTIFICATIONS ADMINISTRATIVES
            // ========================================

            ->databaseNotifications()

            ->databaseNotificationsPolling(null)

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

                // ====================================
                // COMMERCE
                // ====================================

                \App\Filament\Resources\Orders\OrderResource::class,

                \App\Filament\Resources\Licenses\LicenseResource::class,

                \App\Filament\Resources\PromotionCodes\PromotionCodeResource::class,

                \App\Filament\Resources\CommercialDeliveries\CommercialDeliveryResource::class,

                // ====================================
                // GESTION DES CLIENTS
                // ====================================

                \App\Filament\Resources\Customers\CustomerResource::class,

                \App\Filament\Resources\LoyaltyAccounts\LoyaltyAccountResource::class,

                // ====================================
                // LOGICIEL
                // ====================================

                \App\Filament\Resources\Releases\ReleaseResource::class,

                // ====================================
                // COMMUNICATION
                // ====================================

                \App\Filament\Resources\SupportConversations\SupportConversationResource::class,

                \App\Filament\Resources\Campaigns\CampaignResource::class,

                // ====================================
                // CONTENUS DU SITE
                // ====================================

                \App\Filament\Resources\Media\MediaResource::class,

                \App\Filament\Resources\Reviews\ReviewResource::class,

                \App\Filament\Resources\Testimonials\TestimonialResource::class,

                // ====================================
                // SUPERVISION
                // ====================================

                \App\Filament\Resources\ApplicationErrors\ApplicationErrorResource::class,

                // ====================================
                // SECURITE
                // ====================================

                \App\Filament\Resources\AuditLogs\AuditLogResource::class,

                \App\Filament\Resources\LoginHistories\LoginHistoryResource::class,

                // ====================================
                // CONFIGURATION
                // ====================================

                \App\Filament\Resources\Users\UserResource::class,

                \App\Filament\Resources\Translations\TranslationResource::class,

            ])

            // ========================================
            // PAGES PERSONNALISEES
            // ========================================

            ->discoverPages(

                in: app_path('Filament/Pages'),

                for: 'App\\Filament\\Pages'

            )

            // ========================================
            // TRANSITIONS GESTPHAR
            // ========================================

            ->renderHook(

                PanelsRenderHook::HEAD_END,

                fn () => view(
                    'components.gestphar-transition-assets'
                )

            )

            ->renderHook(

                PanelsRenderHook::BODY_START,

                fn () => view(
                    'components.gestphar-transition'
                )

            )

            // ========================================
            // MIDDLEWARES
            // ========================================


            ->renderHook(

                PanelsRenderHook::SCRIPTS_AFTER,

                fn () => view(
                    'components.gestphar-admin-sidebar-assets'
                )

            )

            ->middleware([

                EncryptCookies::class,

                AddQueuedCookiesToResponse::class,

                StartSession::class,

                \App\Http\Middleware\GestpharIdle::class,

                SetLocale::class,

                AuthenticateSession::class,

                ShareErrorsFromSession::class,

                VerifyCsrfToken::class,

                SubstituteBindings::class,

                DisableBladeIconComponents::class,

                DispatchServingFilamentEvent::class,

            ])

            // ========================================
            // PROTECTION ADMINISTRATIVE
            // ========================================

            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('components.gp-idle', ['gpGuard' => 'admin']))

            ->renderHook(PanelsRenderHook::TOPBAR_END, fn () => view('filament.support.global-count'))

            ->authMiddleware([

                Authenticate::class,

            ]);
    }
}