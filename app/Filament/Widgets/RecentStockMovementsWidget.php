<?php

namespace App\Filament\Widgets;

use App\Models\StockMovement;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentStockMovementsWidget extends TableWidget
{
    protected static ?string $heading = 'Recent Stock Movements (Last 24 Hours)';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => StockMovement::query()
                    ->where('created_at', '>=', now()->subHours(24))
                    ->latest()
            )
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product'),
                TextColumn::make('warehouse.name')
                    ->label('Warehouse'),
                TextColumn::make('movement_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        'transfer' => 'warning',
                        'adjustment' => 'info',
                    }),
                TextColumn::make('quantity')
                    ->label('Quantity')
                    ->numeric(),
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime(),
            ])
            ->paginated(10);
    }
}
