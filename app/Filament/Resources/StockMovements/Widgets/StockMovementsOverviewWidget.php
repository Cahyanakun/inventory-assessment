<?php

namespace App\Filament\Resources\StockMovements\Widgets;

use App\Models\StockMovement;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StockMovementsOverviewWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $todayMovementsCount = StockMovement::whereDate('created_at', today())->count();

        $todayInboundQty = StockMovement::whereDate('created_at', today())
            ->where('movement_type', 'in')
            ->sum('quantity');

        $todayOutboundQty = StockMovement::whereDate('created_at', today())
            ->where('movement_type', 'out')
            ->sum('quantity');

        return [
            Stat::make('Total Movements Today', $todayMovementsCount)
                ->description('Total transactions logged today')
                ->descriptionIcon('heroicon-m-arrows-right-left'),

            Stat::make('Total Inbound Today', $todayInboundQty)
                ->description('Total stock received today')
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('success'),

            Stat::make('Total Outbound Today', abs($todayOutboundQty))
                ->description('Total stock dispatched today')
                ->descriptionIcon('heroicon-m-arrow-up-tray')
                ->color('danger'),
        ];
    }
}
