<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WarehouseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->minLength(3)
                    ->maxLength(100),

                TextInput::make('location')
                    ->required(),

                TextInput::make('capacity_m3')
                    ->required()
                    ->numeric()
                    ->minValue(0.01),

                Toggle::make('is_active')
                    ->default(true)
                    ->rules([
                        fn ($get, $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                            if (!$value && $record) {
                                $hasStock = \DB::table('product_warehouse')
                                    ->where('warehouse_id', $record->id)
                                    ->where('quantity_on_hand', '>', 0)
                                    ->exists();

                                if ($hasStock) {
                                    $fail('Warehouse contains active stock. Reset stock to 0 before deactivating.');
                                }
                            }
                        },
                    ])->extraFieldWrapperAttributes([
                        'style' => 'margin-top: 36px;',
                    ]),
            ]);
    }
}
