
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

    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->pharmacyOwner(),
            'name' => fake()->company() . ' Pharmacy',
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'area' => fake()->word(),
            'phone_number' => fake()->numerify('##########'),
            'status' => Pharmacy::STATUS_APPROVED,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => Pharmacy::STATUS_SUSPENDED,
        ]);
    }
}
