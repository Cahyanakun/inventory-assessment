<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (\App\Models\Product $record, DeleteAction $action) {
                    if ($record->stockMovements()->exists()) {
                        \Filament\Notifications\Notification::make()
                            ->title('Cannot delete product')
                            ->body("This product has existing stock movement history and cannot be deleted. Deactivate it instead by setting 'Is Active' to off.")
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
