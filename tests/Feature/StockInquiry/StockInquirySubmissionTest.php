<?php

namespace Tests\Feature\StockInquiry;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MD-15 — customer side of the stock inquiry workflow.
 */
class StockInquirySubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function approvedPharmacy(): Pharmacy
    {
        return Pharmacy::factory()->create();
    }

    private function medicine(): Medicine
    {
        return Medicine::factory()->create();
    }

    public function test_a_customer_can_submit_a_stock_inquiry(): void
    {
        $customer = User::factory()->customer()->create();
        $pharmacy = $this->approvedPharmacy();
        $medicine = $this->medicine();

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $pharmacy->id,
                'medicine_id' => $medicine->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', StockInquiry::STATUS_PENDING)
            ->assertJsonPath('data.user_id', $customer->id)
            ->assertJsonPath('data.pharmacy.id', $pharmacy->id)
            ->assertJsonPath('data.medicine.id', $medicine->id);

        $this->assertDatabaseHas('stock_inquiries', [
            'user_id' => $customer->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'status' => StockInquiry::STATUS_PENDING,
            'response_message' => null,
            'responded_by' => null,
            'responded_at' => null,
        ]);
    }

    public function test_the_response_fields_cannot_be_set_from_the_request_payload(): void
    {
        $customer = User::factory()->customer()->create();
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = $this->approvedPharmacy();
        $medicine = $this->medicine();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $pharmacy->id,
                'medicine_id' => $medicine->id,
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
                'response_message' => 'We have it in stock.',
                'responded_by' => $owner->id,
                'responded_at' => now()->toDateTimeString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', StockInquiry::STATUS_PENDING);

        // Only the responding pharmacy may confirm availability.
        $this->assertDatabaseHas('stock_inquiries', [
            'status' => StockInquiry::STATUS_PENDING,
            'response_message' => null,
            'responded_by' => null,
            'responded_at' => null,
        ]);
    }

    public function test_the_pharmacy_and_medicine_are_required(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pharmacy_id', 'medicine_id']);

        $this->assertDatabaseCount('stock_inquiries', 0);
    }

    public function test_an_inquiry_to_a_suspended_pharmacy_is_rejected(): void
    {
        $customer = User::factory()->customer()->create();
        $pharmacy = Pharmacy::factory()->suspended()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $pharmacy->id,
                'medicine_id' => $this->medicine()->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pharmacy_id');

        $this->assertDatabaseCount('stock_inquiries', 0);
    }

    public function test_an_inquiry_about_an_unknown_medicine_is_rejected(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $this->approvedPharmacy()->id,
                'medicine_id' => 999999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('medicine_id');

        $this->assertDatabaseCount('stock_inquiries', 0);
    }

    public function test_a_duplicate_pending_inquiry_is_blocked(): void
    {
        $customer = User::factory()->customer()->create();
        $payload = [
            'pharmacy_id' => $this->approvedPharmacy()->id,
            'medicine_id' => $this->medicine()->id,
        ];

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', $payload)
            ->assertCreated();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('medicine_id');

        $this->assertDatabaseCount('stock_inquiries', 1);
    }

    public function test_a_new_inquiry_is_allowed_once_the_earlier_one_was_answered(): void
    {
        $customer = User::factory()->customer()->create();
        $pharmacy = $this->approvedPharmacy();
        $medicine = $this->medicine();

        StockInquiry::factory()->answered()->create([
            'user_id' => $customer->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
        ]);

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $pharmacy->id,
                'medicine_id' => $medicine->id,
            ])
            ->assertCreated();

        $this->assertDatabaseCount('stock_inquiries', 2);
    }

    public function test_the_same_medicine_can_be_asked_about_at_another_pharmacy(): void
    {
        $customer = User::factory()->customer()->create();
        $medicine = $this->medicine();

        foreach ([$this->approvedPharmacy(), $this->approvedPharmacy()] as $pharmacy) {
            $this->actingAs($customer, 'sanctum')
                ->postJson('/api/stock-inquiries', [
                    'pharmacy_id' => $pharmacy->id,
                    'medicine_id' => $medicine->id,
                ])
                ->assertCreated();
        }

        $this->assertDatabaseCount('stock_inquiries', 2);
    }

    public function test_a_customer_sees_only_their_own_inquiries(): void
    {
        $customer = User::factory()->customer()->create();

        StockInquiry::factory()->count(2)->create(['user_id' => $customer->id]);
        StockInquiry::factory()->create();

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson('/api/stock-inquiries');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2)
            ->assertJsonCount(2, 'data.data');

        foreach ($response->json('data.data') as $inquiry) {
            $this->assertSame($customer->id, $inquiry['user_id']);
        }
    }

    public function test_reading_another_customers_inquiry_returns_404(): void
    {
        $customer = User::factory()->customer()->create();
        $other = StockInquiry::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/stock-inquiries/{$other->id}")
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Stock inquiry not found.');
    }

    public function test_a_customer_can_read_their_own_inquiry_with_the_pharmacy_response(): void
    {
        $customer = User::factory()->customer()->create();

        $inquiry = StockInquiry::factory()
            ->answered(StockInquiry::STATUS_OUT_OF_STOCK)
            ->create(['user_id' => $customer->id]);

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/stock-inquiries/{$inquiry->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $inquiry->id)
            ->assertJsonPath('data.status', StockInquiry::STATUS_OUT_OF_STOCK)
            ->assertJsonPath('data.response_message', $inquiry->response_message)
            ->assertJsonPath('data.pharmacy.id', $inquiry->pharmacy_id)
            ->assertJsonPath('data.medicine.id', $inquiry->medicine_id)
            ->assertJsonPath('data.responded_by', $inquiry->responded_by);
    }

    public function test_a_guest_cannot_submit_an_inquiry(): void
    {
        $this->postJson('/api/stock-inquiries', [
            'pharmacy_id' => $this->approvedPharmacy()->id,
            'medicine_id' => $this->medicine()->id,
        ])->assertUnauthorized();
    }

    public function test_a_pharmacy_owner_cannot_submit_an_inquiry(): void
    {
        $this->actingAs(User::factory()->pharmacyOwner()->create(), 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $this->approvedPharmacy()->id,
                'medicine_id' => $this->medicine()->id,
            ])
            ->assertForbidden();
    }

    public function test_an_admin_cannot_submit_an_inquiry(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $this->approvedPharmacy()->id,
                'medicine_id' => $this->medicine()->id,
            ])
            ->assertForbidden();
    }
}
