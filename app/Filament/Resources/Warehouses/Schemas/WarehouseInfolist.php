<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Schema;

class WarehouseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('location'),
                TextEntry::make('capacity_m3'),
                IconEntry::make('is_active')
                    ->boolean(),
                RepeatableEntry::make('products')
                    ->schema([
                        TextEntry::make('sku'),
                        TextEntry::make('name'),
                        TextEntry::make('pivot.quantity_on_hand')
                            ->label('Quantity on Hand'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }
}
