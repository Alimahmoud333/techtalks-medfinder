<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use App\Models\PharmacyRegistrationRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PharmacyRegistrationRequest>
 *
 * Factories run inside Model::unguarded(), so the review fields can be set
 * here even though they are deliberately absent from the model's $fillable.
 */
class PharmacyRegistrationRequestFactory extends Factory
{
    /**
     * Define the model's default state: a fresh, pending application.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'pharmacy_name' => fake()->company().' Pharmacy',
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'area' => fake()->citySuffix(),
            'phone_number' => fake()->numerify('+961 1 ######'),
            'license_document' => 'pharmacy-licenses/'.fake()->uuid().'.pdf',
            'status' => PharmacyRegistrationRequest::STATUS_PENDING,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'pharmacy_id' => null,
        ];
    }

    /**
     * An approved request, with the pharmacy it produced.
     */
    public function approved(): static
    {
        return $this->state(function (array $attributes) {
            $pharmacy = Pharmacy::factory()->create([
                'owner_id' => $attributes['user_id'],
            ]);

            return [
                'status' => PharmacyRegistrationRequest::STATUS_APPROVED,
                'pharmacy_id' => $pharmacy->id,
                'reviewed_by' => User::factory()->admin(),
                'reviewed_at' => now(),
            ];
        });
    }

    /**
     * A rejected request, with its mandatory reason.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PharmacyRegistrationRequest::STATUS_REJECTED,
            'rejection_reason' => 'The uploaded licence document was not legible.',
            'reviewed_by' => User::factory()->admin(),
            'reviewed_at' => now(),
        ]);
    }
}
