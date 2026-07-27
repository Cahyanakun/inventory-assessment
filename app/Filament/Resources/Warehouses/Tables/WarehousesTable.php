<?php

namespace App\Filament\Resources\Warehouses\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class WarehousesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->searchable(),
                TextColumn::make('capacity_m3')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active Status')
                    ->placeholder('All'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (\Illuminate\Database\Eloquent\Collection $records, DeleteBulkAction $action) {
                            $blockedNames = [];
                            foreach ($records as $record) {
                                $hasStockMovements = $record->stockMovements()->exists();
                                $hasPivotRecords = $record->products()->exists();

                                if ($hasStockMovements || $hasPivotRecords) {
                                    $blockedNames[] = $record->name;
                                }
                            }

                            if (!empty($blockedNames)) {
                                \Filament\Notifications\Notification::make()
                                    ->title('Cannot delete warehouses')
                                    ->body("The following warehouses have existing stock movement history and/or product stock records and cannot be deleted: " . implode(', ', $blockedNames) . ". Deactivate them instead.")
                                    ->danger()
                                    ->send();

                                $action->cancel();
                            }
                        }),
                ]),
            ]);
    }
}
