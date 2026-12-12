<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use App\Models\PharmacyRegistrationRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PharmacyRegistrationRequest>
 */
class PharmacyRegistrationRequestFactory extends Factory
{
    protected $model = PharmacyRegistrationRequest::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'pharmacy_name' => fake()->company() . ' Pharmacy',
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'area' => fake()->citySuffix(),
            'phone_number' => fake()->numerify('+961 7 ######'),
            'license_document' => 'pharmacy-licenses/' . fake()->uuid() . '.pdf',
            'status' => PharmacyRegistrationRequest::STATUS_PENDING,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'pharmacy_id' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(function (array $attributes) {
            $pharmacy = Pharmacy::factory()->create([
                'owner_id' => $attributes['user_id'],
                'name' => $attributes['pharmacy_name'],
                'address' => $attributes['address'],
                'city' => $attributes['city'],
                'area' => $attributes['area'],
                'phone_number' => $attributes['phone_number'],
            ]);

            return [
                'status' => PharmacyRegistrationRequest::STATUS_APPROVED,
                'pharmacy_id' => $pharmacy->id,
                'reviewed_by' => User::factory()->admin(),
                'reviewed_at' => now(),
            ];
        });
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => PharmacyRegistrationRequest::STATUS_REJECTED,
            'rejection_reason' => 'The submitted license document could not be verified.',
            'reviewed_by' => User::factory()->admin(),
            'reviewed_at' => now(),
        ]);
    }
}