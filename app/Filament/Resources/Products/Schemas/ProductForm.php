<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('sku')
                    ->required()
                    ->regex('/^[A-Z0-9\-]+$/')
                    ->validationMessages([
                        'regex' => 'The SKU must contain only uppercase letters, numbers, and dashes.',
                    ])
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),

                TextInput::make('name')
                    ->required(),

                TextInput::make('unit_price')
                    ->required()
                    ->numeric()
                    ->minValue(0),

                TextInput::make('weight_kg')
                    ->required()
                    ->numeric()
                    ->minValue(0),

                Select::make('category')
                    ->required()
                    ->options([
                        'raw_material' => 'Raw Material',
                        'finished_goods' => 'Finished Goods',
                        'packaging' => 'Packaging',
                        'spare_part' => 'Spare Part',
                    ]),

                Toggle::make('is_active')
                    ->default(true)->extraFieldWrapperAttributes([
                        'style' => 'margin-top: 36px;',
                    ]),

                Textarea::make('description')
                    ->nullable()
                    ->columnSpanFull(),
            ]);
            
    }
}
