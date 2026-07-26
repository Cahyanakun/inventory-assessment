<?php

namespace App\Filament\Resources\StockMovements\Tables;

use App\Models\Warehouse;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Warehouse')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('movement_type')
                    ->label('Movement Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        'transfer' => 'warning',
                        'adjustment' => 'info',
                    })
                    ->sortable(),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reference_number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('moved_by')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('movement_type')
                    ->options([
                        'in' => 'Inbound',
                        'out' => 'Outbound',
                        'transfer' => 'Transfer',
                        'adjustment' => 'Adjustment',
                    ]),

                SelectFilter::make('warehouse_id')
                    ->label('Warehouse')
                    ->options(Warehouse::pluck('name', 'id')),

                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')->label('Created From'),
                        DatePicker::make('created_until')->label('Created Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->headerActions([
                Action::make('export_csv')
                    ->label('Export CSV')
                    ->button()
                    ->color('success')
                    ->action(function (HasTable $livewire) {
                        $query = $livewire->getFilteredTableQuery();

                        return response()->streamDownload(function () use ($query) {
                            $handle = fopen('php://output', 'w');

                            // CSV Header Row
                            fputcsv($handle, [
                                'ID',
                                'Product SKU',
                                'Product Name',
                                'Warehouse Name',
                                'Movement Type',
                                'Quantity',
                                'Reference Number',
                                'Notes',
                                'Moved By',
                                'Created At'
                            ]);

                            // Retrieve and chunk data for memory efficiency
                            $query->with(['product', 'warehouse'])->chunk(100, function ($movements) use ($handle) {
                                foreach ($movements as $movement) {
                                    fputcsv($handle, [
                                        $movement->id,
                                        $movement->product->sku ?? '',
                                        $movement->product->name ?? '',
                                        $movement->warehouse->name ?? '',
                                        $movement->movement_type,
                                        $movement->quantity,
                                        $movement->reference_number ?? '',
                                        $movement->notes ?? '',
                                        $movement->moved_by,
                                        $movement->created_at,
                                    ]);
                                }
                            });

                            fclose($handle);
                        }, 'stock_movements_export_' . now()->format('Y-m-d_His') . '.csv');
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
