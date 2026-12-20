<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\License;
use App\Models\Review;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Commandes du jour', Order::whereDate('created_at', today())->count())
                ->description('Nouvelles commandes')
                ->color('success'),
            Stat::make('Chiffre d\'affaires (jour)', Order::whereDate('created_at', today())->where('status', 'paid')->sum('amount'))
                ->description('CDF')
                ->color('info'),
            Stat::make('Licences actives', License::whereHas('order', fn($q) => $q->where('status', 'paid'))->count())
                ->description('Total')
                ->color('primary'),
            Stat::make('Avis en attente', Review::where('status', 'pending')->count())
                ->description('À modérer')
                ->color('warning'),
        ];
    }
}