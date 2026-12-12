<?php

namespace Tests\Feature\StockInquiry;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockInquiryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_stock_inquiry_workflow_from_submission_to_customer_review(): void
    {
        // STEP 1: Prepare the users and related records.

        $customer = User::factory()->customer()->create();

        $owner = User::factory()->pharmacyOwner()->create();

        $pharmacy = Pharmacy::factory()->approved()->create([
            'owner_id' => $owner->id,
        ]);

        $medicine = Medicine::factory()->create();

        // STEP 2: Customer submits a stock inquiry.

        $submissionResponse = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/stock-inquiries', [
                'pharmacy_id' => $pharmacy->id,
                'medicine_id' => $medicine->id,
            ]);

        $submissionResponse
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', StockInquiry::STATUS_PENDING)
            ->assertJsonPath('data.user_id', $customer->id);

        $inquiryId = $submissionResponse->json('data.id');

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiryId,
            'user_id' => $customer->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'status' => StockInquiry::STATUS_PENDING,
            'responded_by' => null,
            'responded_at' => null,
        ]);

        // STEP 3: Pharmacy owner retrieves pending inquiries.

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/stock-inquiries')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $inquiryId)
            ->assertJsonPath('data.data.0.status', StockInquiry::STATUS_PENDING);

        // STEP 4: Pharmacy owner responds to the inquiry.

        $responseMessage = 'The medicine is available in our pharmacy.';

        $response = $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiryId}/respond", [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
                'response_message' => $responseMessage,
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'data.status',
                StockInquiry::STATUS_CONFIRMED_AVAILABLE
            )
            ->assertJsonPath('data.response_message', $responseMessage)
            ->assertJsonPath('data.responded_by', $owner->id)
            ->assertJsonPath('data.responder.id', $owner->id);

        // STEP 5: Verify the response was saved in the database.

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiryId,
            'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            'response_message' => $responseMessage,
            'responded_by' => $owner->id,
        ]);

        $inquiry = StockInquiry::findOrFail($inquiryId);

        $this->assertNotNull($inquiry->responded_at);

        // STEP 6: Customer reviews the pharmacy response.

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/stock-inquiries/{$inquiryId}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $inquiryId)
            ->assertJsonPath(
                'data.status',
                StockInquiry::STATUS_CONFIRMED_AVAILABLE
            )
            ->assertJsonPath('data.response_message', $responseMessage)
            ->assertJsonPath('data.responded_by', $owner->id)
            ->assertJsonPath('data.pharmacy.id', $pharmacy->id)
            ->assertJsonPath('data.medicine.id', $medicine->id);

        // STEP 7: The owner cannot respond to the same inquiry twice.

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiryId}/respond", [
                'status' => StockInquiry::STATUS_OUT_OF_STOCK,
                'response_message' => 'This should not replace the first response.',
            ])
            ->assertStatus(409);

        // The original response must remain unchanged.
        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiryId,
            'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            'response_message' => $responseMessage,
            'responded_by' => $owner->id,
        ]);
    }
}