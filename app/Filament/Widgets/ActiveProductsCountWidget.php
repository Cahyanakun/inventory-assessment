<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ActiveProductsCountWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Active Products', Product::active()->count())
                ->description('Total active products in catalog')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('success'),

            Stat::make('Total Users', User::count())
                ->description('Total registered system users')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('Total Warehouses', Warehouse::count())
                ->description('Total warehouse locations')
                ->descriptionIcon('heroicon-m-home-modern')
                ->color('warning'),
        ];
    }
}
