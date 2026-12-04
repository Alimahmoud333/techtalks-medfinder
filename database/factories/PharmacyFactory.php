
<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pharmacy>
 */
class PharmacyFactory extends Factory
{
    protected $model = Pharmacy::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->pharmacyOwner(),
            'name' => fake()->company() . ' Pharmacy',
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'area' => fake()->citySuffix(),
            'phone_number' => fake()->numerify('+961 1 ######'),
            'status' => Pharmacy::STATUS_APPROVED,
        ];
    }

    /**
     * Indicate that the pharmacy is suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Pharmacy::STATUS_SUSPENDED,
        ]);
    }
}
