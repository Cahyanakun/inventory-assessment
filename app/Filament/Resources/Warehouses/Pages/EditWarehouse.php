<?php

namespace App\Filament\Resources\Warehouses\Pages;

use App\Filament\Resources\Warehouses\WarehouseResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditWarehouse extends EditRecord
{
    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->before(function (\App\Models\Warehouse $record, DeleteAction $action) {
                    $hasStockMovements = $record->stockMovements()->exists();
                    $hasPivotRecords = $record->products()->exists();

                    if ($hasStockMovements || $hasPivotRecords) {
                        \Filament\Notifications\Notification::make()
                            ->title('Cannot delete warehouse')
                            ->body("This warehouse has existing stock movement history and/or product stock records and cannot be deleted. Deactivate it instead by setting 'Is Active' to off.")
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
