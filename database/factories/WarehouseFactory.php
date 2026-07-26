<?php

namespace Database\Factories;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Warehouse::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = $this->faker->randomElement([
            'Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang',
            'Makassar', 'Palembang', 'Tangerang', 'Bekasi', 'Depok',
            'Yogyakarta', 'Surakarta', 'Malang', 'Denpasar'
        ]);

        $suffix = $this->faker->randomElement([
            'Distribution Center', 'Hub', 'Logistics Park', 'Warehouse Depot', 'Fulfillment Center'
        ]);

        return [
            'name' => "$city $suffix",
            'location' => $this->faker->streetAddress() . ", $city",
            'capacity_m3' => $this->faker->randomFloat(2, 500, 5000),
            'is_active' => $this->faker->boolean(90),
        ];
    }
}
