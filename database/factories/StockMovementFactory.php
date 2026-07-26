<?php

namespace Database\Factories;

use App\Models\StockMovement;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = StockMovement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = $this->faker->randomElement(['in', 'in', 'in', 'out', 'out', 'out', 'transfer', 'adjustment']);
        $qty = 0;
        $ref = null;

        if ($type === 'in') {
            $qty = $this->faker->numberBetween(10, 500);
            $ref = 'PO-2026-' . $this->faker->regexify('[A-Z0-9]{4}');
        } elseif ($type === 'out') {
            $qty = $this->faker->numberBetween(-500, -10);
            $ref = 'SO-2026-' . $this->faker->regexify('[A-Z0-9]{4}');
        } else {
            $qty = $this->faker->numberBetween(-500, 500);
            if ($qty === 0) {
                $qty = 10;
            }
            $ref = $this->faker->boolean(50) ? 'REF-2026-' . $this->faker->regexify('[A-Z0-9]{4}') : null;
        }

        return [
            'product_id' => Product::factory(),
            'warehouse_id' => Warehouse::factory(),
            'movement_type' => $type,
            'quantity' => $qty,
            'reference_number' => $ref,
            'notes' => $this->faker->boolean(30) ? $this->faker->sentence() : null,
            'moved_by' => $this->faker->name(),
        ];
    }
}
