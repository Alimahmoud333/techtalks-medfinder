<?php

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockInquiry>
 */
class StockInquiryFactory extends Factory
{
    protected $model = StockInquiry::class;

    /**
     * Define the model's default state.
     *
     * A new inquiry is always pending: the pharmacy has not answered yet, so
     * responded_by and responded_at stay null.
     *
     * PharmacyFactory already defaults to an approved pharmacy, which is the
     * only kind an inquiry may be submitted to.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'pharmacy_id' => Pharmacy::factory(),
            'medicine_id' => Medicine::factory(),
            'status' => StockInquiry::STATUS_PENDING,
        ];
    }

    /**
     * An inquiry a pharmacy user has already answered.
     *
     * Writing a response is MD-16's endpoint, not MD-15's; this state exists
     * only so that MD-15's duplicate-inquiry guard can be tested against an
     * inquiry that is no longer pending.
     *
     * Factories write unguarded, which is why this can set columns that are
     * deliberately absent from the model's $fillable.
     */
    public function answered(
        string $status = StockInquiry::STATUS_CONFIRMED_AVAILABLE
    ): static {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'response_message' => fake()->sentence(),
            'responded_by' => User::factory()->pharmacyOwner(),
            'responded_at' => now(),
        ]);
    }
}
