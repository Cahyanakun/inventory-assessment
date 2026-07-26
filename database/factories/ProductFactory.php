<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['raw_material', 'finished_goods', 'packaging', 'spare_part'];
        $category = $this->faker->randomElement($categories);

        $productNames = [
            'raw_material' => [
                'Steel Coil Grade A', 'Copper Wire Spool', 'Polyethylene Resin Pellets',
                'Aluminum Sheet 2mm', 'Natural Raw Rubber', 'Chemical Solvent B-4',
                'Raw Cotton Fiber Bale', 'Industrial Silica Sand', 'Iron Ore Concentrate'
            ],
            'finished_goods' => [
                'Wireless Ergonomic Mouse', 'Mechanical Keyboard RGB', 'LED Monitor 27-inch',
                'Bluetooth Headphones', 'Portable Power Bank 20000mAh', 'Smart Fitness Watch',
                'Electric Coffee Grinder', 'USB-C Docking Station', 'Dual-Band Wi-Fi Router'
            ],
            'packaging' => [
                'Corrugated Cardboard Box XL', 'Bubble Wrap Roll 50m', 'Plastic Stretch Film Roll',
                'Wooden Shipping Pallet', 'Heavy Duty Mailing Tube', 'Biodegradable Packing Peanuts',
                'Adhesive Packing Tape Box'
            ],
            'spare_part' => [
                'Ball Bearing 6204', 'Replacement Timing Belt', 'Hydraulic Seal Kit',
                'Air Filter Element', 'Carbon Brush Set', 'Electric Solenoid Valve',
                'Spark Plug Platinum', 'Centrifugal Water Pump Impeller'
            ]
        ];

        // Pick a base product name and append a random model/batch number to prevent duplicate names
        $baseName = $this->faker->randomElement($productNames[$category]);
        $name = $baseName . ' ' . $this->faker->regexify('[A-Z0-9]{3}');

        return [
            'sku' => 'SKU-' . $this->faker->unique()->regexify('[A-Z0-9]{5}'),
            'name' => $name,
            'description' => $this->faker->boolean(80) ? $this->faker->sentence() : null,
            'unit_price' => $this->faker->randomFloat(2, 10000, 5000000),
            'weight_kg' => $this->faker->randomFloat(2, 0.1, 500),
            'category' => $category,
            'is_active' => $this->faker->boolean(85),
        ];
    }
}
