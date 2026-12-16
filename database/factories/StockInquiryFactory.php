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

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'pharmacy_id' => Pharmacy::factory()->approved(),
            'medicine_id' => Medicine::factory(),
            'status' => StockInquiry::STATUS_PENDING,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => StockInquiry::STATUS_PENDING,
            'response_message' => null,
            'responded_by' => null,
            'responded_at' => null,
        ]);
    }

    public function confirmedAvailable(): static
    {
        return $this->answered(StockInquiry::STATUS_CONFIRMED_AVAILABLE);
    }

    public function outOfStock(): static
    {
        return $this->answered(StockInquiry::STATUS_OUT_OF_STOCK);
    }

    public function unableToConfirm(): static
    {
        return $this->answered(StockInquiry::STATUS_UNABLE_TO_CONFIRM);
    }

    public function answered(string $status = StockInquiry::STATUS_CONFIRMED_AVAILABLE): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'response_message' => fake()->sentence(),
            'responded_by' => User::factory()->pharmacyOwner(),
            'responded_at' => now(),
        ]);
    }
}