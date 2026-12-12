<?php

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PharmacyMedicine>
 */
class PharmacyMedicineFactory extends Factory
{
    protected $model = PharmacyMedicine::class;

    public function definition(): array
    {
        return [
            'pharmacy_id' => Pharmacy::factory(),
            'medicine_id' => Medicine::factory(),
            'stock_quantity' => fake()->numberBetween(0, 150),
            'last_updated_at' => now(),
        ];
    }

    public function recent(): static
    {
        return $this->state(fn () => [
            'last_updated_at' => now()->subHours(2),
        ]);
    }

    public function outdated(): static
    {
        return $this->state(fn () => [
            'last_updated_at' => now()->subDays(3),
        ]);
    }
}