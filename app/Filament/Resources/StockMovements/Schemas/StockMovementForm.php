<?php

namespace App\Filament\Resources\StockMovements\Schemas;

use App\Models\Product;
use App\Models\Warehouse;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Select::make('product_id')
                    ->label('Product')
                    ->required()
                    ->searchable()
                    ->options(Product::active()->pluck('name', 'id')),

                Select::make('warehouse_id')
                    ->label('Warehouse')
                    ->required()
                    ->searchable()
                    ->options(Warehouse::active()->pluck('name', 'id')),

                Select::make('movement_type')
                    ->label('Movement Type')
                    ->required()
                    ->options([
                        'in' => 'Inbound',
                        'out' => 'Outbound',
                        'transfer' => 'Transfer',
                        'adjustment' => 'Adjustment',
                    ]),

                TextInput::make('quantity')
                    ->required()
                    ->integer()
                    ->rules([
                        fn ($get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            $value = (int)$value;
                            if ($value === 0) {
                                $fail('The quantity cannot be zero.');
                                return;
                            }

                            $type = $get('movement_type');
                            $productId = $get('product_id');
                            $warehouseId = $get('warehouse_id');

                            // Enforce direction constraints based on movement type
                            if ($type === 'in' && $value < 0) {
                                $fail('Quantity must be positive for Inbound movements.');
                                return;
                            }

                            if (($type === 'out' || $type === 'transfer') && $value > 0) {
                                $fail("Quantity must be negative for " . ucfirst($type) . " movements.");
                                return;
                            }

                            // Enforce BR3: Check available stock for out/transfer
                            if (($type === 'out' || $type === 'transfer') && $productId && $warehouseId) {
                                $requestedQty = abs($value);

                                $available = \DB::table('product_warehouse')
                                    ->where('product_id', $productId)
                                    ->where('warehouse_id', $warehouseId)
                                    ->value('quantity_on_hand') ?? 0;

                                if ($requestedQty > $available) {
                                    $fail("Insufficient stock. The selected warehouse only has {$available} unit(s) of this product available.");
                                }
                            }
                        }
                    ]),

                TextInput::make('reference_number')
                    ->nullable(),

                TextInput::make('moved_by')
                    ->required()
                    // Default to currently authenticated user's name for convenience, with a fallback if none
                    ->default(fn () => auth()->user()?->name ?? 'System User'),

                Textarea::make('notes')
                    ->nullable()->columnSpanFull(),

            ]);
    }
}
