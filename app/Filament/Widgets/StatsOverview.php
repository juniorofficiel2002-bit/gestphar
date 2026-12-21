<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\License;
use App\Models\Review;
use App\Models\User;
use App\Models\Media;
use App\Models\Release;
use App\Models\BlockedMachine;
use App\Models\Setting;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return auth()->check()
            && (bool) auth()->user()->is_admin;
    }

    private function tr(string $fr, string $en): string
    {
        return app()->getLocale() === 'en'
            ? $en
            : $fr;
    }

    private function formatAmount(
        float $amount,
        string $currency
    ): string {
        return number_format(
            $amount,
            $currency === 'USD' ? 2 : 0,
            ',',
            ' '
        ) . ' ' . $currency;
    }

    private function databaseAvailable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;

        } catch (\Throwable $e) {
            return false;
        }
    }

    private function diskStatus(string $disk): array
    {
        try {

            $configured =
                filled(config("filesystems.disks.$disk.key"))
                && filled(config("filesystems.disks.$disk.secret"))
                && filled(config("filesystems.disks.$disk.bucket"))
                && filled(config("filesystems.disks.$disk.endpoint"));

            if (!$configured) {
                return [
                    'label' => $this->tr(
                        'Non configuré',
                        'Not configured'
                    ),
                    'color' => 'warning',
                ];
            }

            $status = Cache::remember(
                'gestphar:storage-health:' . $disk,
                now()->addMinutes(5),
                function () use ($disk) {

                    try {

                        Storage::disk($disk)
                            ->getDriver()
                            ->listContents('', false)
                            ->take(1)
                            ->toArray();

                        return true;

                    } catch (\Throwable $e) {
                        return false;
                    }
                }
            );

            return [
                'label' => $status
                    ? $this->tr('Accessible', 'Accessible')
                    : $this->tr('Indisponible', 'Unavailable'),

                'color' => $status
                    ? 'success'
                    : 'danger',
            ];

        } catch (\Throwable $e) {

            return [
                'label' => $this->tr(
                    'Vérification impossible',
                    'Check unavailable'
                ),
                'color' => 'danger',
            ];
        }
    }

    protected function getStats(): array
    {
        $databaseOnline = $this->databaseAvailable();

        if (!$databaseOnline) {

            return [
                Stat::make(
                    $this->tr(
                        'Base de données',
                        'Database'
                    ),
                    $this->tr(
                        'Indisponible',
                        'Unavailable'
                    )
                )
                    ->description(
                        $this->tr(
                            'Connexion impossible',
                            'Connection failed'
                        )
                    )
                    ->color('danger')
                    ->icon('heroicon-o-exclamation-triangle'),
            ];
        }

        // ============================================
        // COMMANDES ET CHIFFRE D'AFFAIRES
        // ============================================

        $ordersToday = Order::whereDate(
            'created_at',
            today()
        )->count();

        $paidTodayCdf = Order::whereDate(
            'created_at',
            today()
        )
            ->where('status', 'paid')
            ->where('currency', 'CDF')
            ->sum('amount');

        $paidTodayUsd = Order::whereDate(
            'created_at',
            today()
        )
            ->where('status', 'paid')
            ->where('currency', 'USD')
            ->sum('amount');

        $pendingOrders = Order::where(
            'status',
            'pending'
        )->count();

        $failedOrders = Order::where(
            'status',
            'failed'
        )->count();

        $missingLicenses = Order::where(
            'status',
            'paid'
        )
            ->whereDoesntHave('license')
            ->count();

        // ============================================
        // LICENCES ET STATIONS
        // ============================================

        $activeLicenses = License::whereHas(
            'order',
            fn ($query) => $query->where(
                'status',
                'paid'
            )
        )->count();

        $activatedLicenses = License::whereNotNull(
            'machine_id'
        )
            ->whereHas(
                'order',
                fn ($query) => $query->where(
                    'status',
                    'paid'
                )
            )
            ->count();

        $blockedLicenses = License::whereHas(
            'order',
            fn ($query) => $query->where(
                'status',
                'blocked'
            )
        )->count();

        $blockedMachines = BlockedMachine::whereNull(
            'unlocked_at'
        )->count();

        // ============================================
        // CLIENTS ET AVIS
        // ============================================

        $customers = User::where(
            'is_admin',
            false
        )->count();

        $pendingReviews = Review::where(
            'status',
            'pending'
        )->count();

        // ============================================
        // STOCKAGE R2
        // ============================================

        $publicStorage = $this->diskStatus('public');

        $privateStorage = $this->diskStatus('r2');

        $releaseCount = Release::count();

        $availableReleases = Release::available()->count();

        $releaseStorage = (float) Release::sum(
            'file_size_mb'
        );

        $imageCount = Media::where(
            'type',
            'image'
        )->count();

        $videoCount = Media::where(
            'type',
            'video'
        )->count();

        $avatarCount = User::whereNotNull(
            'profile_photo_path'
        )
            ->where('profile_photo_path', '!=', '')
            ->count();

        // ============================================
        // CONFIGURATION DES SERVICES
        // ============================================

        $simplyPayeConfigured =
            filled(config('services.simplypaye.api_key'))
            && filled(config('services.simplypaye.merchant_code'))
            && filled(config('services.simplypaye.webhook_secret'));

        $maintenance = Setting::get(
            'maintenance_mode',
            'false'
        ) === 'true';

        return [

            // COMMANDES

            Stat::make(
                $this->tr(
                    'Commandes du jour',
                    'Today’s orders'
                ),
                $ordersToday
            )
                ->description(
                    $this->tr(
                        'Nouvelles commandes',
                        'New orders'
                    )
                )
                ->icon('heroicon-o-shopping-cart')
                ->color('primary'),

            Stat::make(
                $this->tr(
                    'Commandes payées du jour — CDF',
                    'Paid orders created today — CDF'
                ),
                $this->formatAmount(
                    (float) $paidTodayCdf,
                    'CDF'
                )
            )
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make(
                $this->tr(
                    'Commandes payées du jour — USD',
                    'Paid orders created today — USD'
                ),
                $this->formatAmount(
                    (float) $paidTodayUsd,
                    'USD'
                )
            )
                ->icon('heroicon-o-currency-dollar')
                ->color('success'),

            Stat::make(
                $this->tr(
                    'Paiements en attente',
                    'Pending payments'
                ),
                $pendingOrders
            )
                ->icon('heroicon-o-clock')
                ->color('warning'),

            Stat::make(
                $this->tr(
                    'Paiements échoués',
                    'Failed payments'
                ),
                $failedOrders
            )
                ->icon('heroicon-o-x-circle')
                ->color('danger'),

            Stat::make(
                $this->tr(
                    'Commandes sans licence',
                    'Orders without licenses'
                ),
                $missingLicenses
            )
                ->description(
                    $this->tr(
                        'Commandes payées à vérifier',
                        'Paid orders requiring review'
                    )
                )
                ->icon('heroicon-o-exclamation-triangle')
                ->color(
                    $missingLicenses > 0
                        ? 'danger'
                        : 'success'
                ),

            // LICENCES

            Stat::make(
                $this->tr(
                    'Licences autorisées',
                    'Authorized licenses'
                ),
                $activeLicenses
            )
                ->icon('heroicon-o-key')
                ->color('success'),

            Stat::make(
                $this->tr(
                    'Licences associées à une station',
                    'Licenses assigned to a workstation'
                ),
                $activatedLicenses
            )
                ->icon('heroicon-o-computer-desktop')
                ->color('info'),

            Stat::make(
                $this->tr(
                    'Licences bloquées',
                    'Blocked licenses'
                ),
                $blockedLicenses
            )
                ->icon('heroicon-o-lock-closed')
                ->color('danger'),

            Stat::make(
                $this->tr(
                    'Blocages de stations actifs',
                    'Active workstation blocks'
                ),
                $blockedMachines
            )
                ->icon('heroicon-o-no-symbol')
                ->color('danger'),

            // CLIENTS

            Stat::make(
                $this->tr(
                    'Clients inscrits',
                    'Registered customers'
                ),
                $customers
            )
                ->icon('heroicon-o-users')
                ->color('primary'),

            Stat::make(
                $this->tr(
                    'Avis en attente',
                    'Pending reviews'
                ),
                $pendingReviews
            )
                ->icon('heroicon-o-star')
                ->color('warning'),

            // STOCKAGE R2

            Stat::make(
                'Cloudflare R2 Public',
                $publicStorage['label']
            )
                ->description(
                    $this->tr(
                        'Images, vidéos et avatars',
                        'Images, videos and avatars'
                    )
                )
                ->icon('heroicon-o-cloud')
                ->color($publicStorage['color']),

            Stat::make(
                'Cloudflare R2 Private',
                $privateStorage['label']
            )
                ->description(
                    $this->tr(
                        'Installateurs sécurisés',
                        'Secure installers'
                    )
                )
                ->icon('heroicon-o-cloud')
                ->color($privateStorage['color']),

            Stat::make(
                $this->tr(
                    'Taille des installateurs enregistrés',
                    'Recorded installer size'
                ),
                number_format(
                    $releaseStorage,
                    2,
                    ',',
                    ' '
                ) . ' Mo'
            )
                ->description(
                    $this->tr(
                        'Estimation depuis la base de données',
                        'Database-based estimate'
                    )
                )
                ->icon('heroicon-o-circle-stack')
                ->color('info'),

            Stat::make(
                $this->tr(
                    'Versions disponibles',
                    'Available releases'
                ),
                $availableReleases
            )
                ->description(
                    $releaseCount . ' ' .
                    $this->tr(
                        'versions enregistrées',
                        'registered releases'
                    )
                )
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success'),

            Stat::make(
                $this->tr(
                    'Images enregistrées',
                    'Registered images'
                ),
                $imageCount
            )
                ->icon('heroicon-o-photo')
                ->color('primary'),

            Stat::make(
                $this->tr(
                    'Vidéos enregistrées',
                    'Registered videos'
                ),
                $videoCount
            )
                ->icon('heroicon-o-video-camera')
                ->color('primary'),

            Stat::make(
                $this->tr(
                    'Photos de profil enregistrées',
                    'Registered profile photos'
                ),
                $avatarCount
            )
                ->icon('heroicon-o-user-circle')
                ->color('primary'),

            // SURVEILLANCE DU SYSTÈME

            Stat::make(
                $this->tr(
                    'Base de données',
                    'Database'
                ),
                $this->tr(
                    'Accessible',
                    'Accessible'
                )
            )
                ->icon('heroicon-o-circle-stack')
                ->color('success'),

            Stat::make(
                'SimplyPaye',
                $simplyPayeConfigured
                    ? $this->tr(
                        'Configuré',
                        'Configured'
                    )
                    : $this->tr(
                        'Configuration incomplète',
                        'Incomplete configuration'
                    )
            )
                ->description(
                    'Mode : ' .
                    config(
                        'services.simplypaye.mode',
                        'unknown'
                    )
                )
                ->icon('heroicon-o-credit-card')
                ->color(
                    $simplyPayeConfigured
                        ? 'success'
                        : 'danger'
                ),

            Stat::make(
                $this->tr(
                    'État du site',
                    'Website status'
                ),
                $maintenance
                    ? 'Maintenance'
                    : $this->tr(
                        'En service',
                        'Operational'
                    )
            )
                ->icon('heroicon-o-globe-alt')
                ->color(
                    $maintenance
                        ? 'warning'
                        : 'success'
                ),

            Stat::make(
                $this->tr(
                    'Environnement',
                    'Environment'
                ),
                strtoupper(
                    config('app.env')
                )
            )
                ->icon('heroicon-o-server')
                ->color(
                    app()->environment('production')
                        ? 'success'
                        : 'warning'
                ),

            Stat::make(
                $this->tr(
                    'Mode débogage',
                    'Debug mode'
                ),
                config('app.debug')
                    ? $this->tr('Activé', 'Enabled')
                    : $this->tr('Désactivé', 'Disabled')
            )
                ->icon('heroicon-o-shield-check')
                ->color(
                    config('app.debug')
                        ? 'warning'
                        : 'success'
                ),

        ];
    }
}