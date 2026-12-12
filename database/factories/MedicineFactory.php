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

    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'description' => fake()->sentence(),
            'category' => fake()->randomElement([
                'Pain relief',
                'Antibiotics',
                'Vitamins',
                'Allergy relief',
                'Digestive health',
                'Cold and flu',
            ]),
            'manufacturer' => fake()->company(),
            'dosage' => fake()->randomElement([
                '100 mg',
                '200 mg',
                '250 mg',
                '500 mg',
                '1000 mg',
            ]),
        ];
    }
}