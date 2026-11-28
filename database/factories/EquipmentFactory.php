<?php

namespace Database\Factories;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipment> */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'category' => fake()->randomElement(['Tenda', 'Carrier', 'Sleeping Bag', 'Matras', 'Alat Masak']),
            'stock' => fake()->numberBetween(1, 10),
            'condition' => 'baik',
            'daily_rate' => fake()->numberBetween(10, 100) * 1000,
            'is_active' => true,
        ];
    }
}
