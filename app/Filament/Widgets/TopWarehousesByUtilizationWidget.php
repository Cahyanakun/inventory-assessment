<?php

namespace App\Filament\Widgets;

use App\Models\Warehouse;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TopWarehousesByUtilizationWidget extends TableWidget
{
    protected static ?string $heading = 'Top 5 Warehouses by Utilization';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        // 1. Calculate utilization in memory using the model logic
        $topWarehouseIds = Warehouse::with(['products'])
            ->get()
            ->sortByDesc(fn (Warehouse $w) => $w->capacityUtilization())
            ->take(5)
            ->pluck('id')
            ->toArray();

        // 2. Query builder representing the sorted records
        $query = Warehouse::query();
        if (!empty($topWarehouseIds)) {
            $idsString = implode(',', $topWarehouseIds);
            $query->whereIn('id', $topWarehouseIds)
                ->orderByRaw("FIELD(id, {$idsString})");
        } else {
            $query->whereRaw('1=0');
        }

        return $table
            ->query(fn (): Builder => $query)
            ->columns([
                TextColumn::make('name')
                    ->label('Warehouse Name'),
                TextColumn::make('location')
                    ->label('Location'),
                TextColumn::make('capacity_m3')
                    ->label('Capacity (m³)'),
                TextColumn::make('capacity_utilization')
                    ->label('Utilization')
                    ->getStateUsing(fn (Warehouse $record) => $record->capacityUtilization() . '%')
                    ->badge()
                    ->color(fn (Warehouse $record): string => match (true) {
                        $record->capacityUtilization() >= 80 => 'danger',
                        $record->capacityUtilization() >= 50 => 'warning',
                        default => 'success',
                    }),
            ])
            ->paginated(false);
    }
}
