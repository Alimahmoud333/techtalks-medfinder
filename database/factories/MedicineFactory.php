<?php

namespace Database\Factories;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    protected $model = Medicine::class;

    /**
     * Define the model's default state.
     *
     * The categories are the strings already used elsewhere in the suite, so a
     * category filter has something predictable to match.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'description' => fake()->sentence(),
            'category' => fake()->randomElement([
                'Pain relief',
                'Antibiotics',
                'Vitamins',
            ]),
            'manufacturer' => fake()->company(),
            'dosage' => fake()->randomElement([100, 250, 500, 1000]) . ' mg',
        ];
    }
}
