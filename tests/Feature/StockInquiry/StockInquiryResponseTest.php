<?php

namespace Tests\Feature\StockInquiry;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pharmacy side of the stock inquiry workflow:
 *   GET   /api/pharmacy/stock-inquiries
 *   PATCH /api/pharmacy/stock-inquiries/{id}/respond
 */
class StockInquiryResponseTest extends TestCase
{
    use RefreshDatabase;

    private function pendingInquiryFor(Pharmacy $pharmacy, ?User $customer = null): StockInquiry
    {
        $customer ??= User::factory()->customer()->create();

        return StockInquiry::factory()->pending()->create([
            'user_id' => $customer->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => Medicine::factory()->create()->id,
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function responseStatuses(): array
    {
        return [
            'confirmed available' => [StockInquiry::STATUS_CONFIRMED_AVAILABLE],
            'out of stock' => [StockInquiry::STATUS_OUT_OF_STOCK],
            'unable to confirm' => [StockInquiry::STATUS_UNABLE_TO_CONFIRM],
        ];
    }

    // ---------------------------------------------------------------
    // Viewing pending inquiries
    // ---------------------------------------------------------------

    public function test_an_owner_sees_the_pending_inquiries_of_their_pharmacy(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();

        $first = $this->pendingInquiryFor($pharmacy);
        $this->pendingInquiryFor($pharmacy);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/stock-inquiries')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2)
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'status',
                            'pharmacy' => ['id', 'name'],
                            'medicine' => ['id', 'name'],
                            'customer' => ['id', 'name', 'email'],
                        ],
                    ],
                ],
            ])
            ->assertJsonFragment(['id' => $first->id]);
    }

    public function test_an_owner_sees_inquiries_for_every_pharmacy_they_own(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $firstPharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $secondPharmacy = Pharmacy::factory()->for($owner, 'owner')->create();

        $this->pendingInquiryFor($firstPharmacy);
        $this->pendingInquiryFor($secondPharmacy);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/stock-inquiries')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    public function test_an_owner_does_not_see_another_pharmacys_inquiries(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        Pharmacy::factory()->for($owner, 'owner')->create();

        $otherPharmacy = Pharmacy::factory()->create();
        $this->pendingInquiryFor($otherPharmacy);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/stock-inquiries')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_answered_inquiries_are_not_listed_as_pending(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();

        StockInquiry::factory()->outOfStock()->create([
            'user_id' => User::factory()->customer()->create()->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => Medicine::factory()->create()->id,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/stock-inquiries')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_the_pending_list_is_paginated(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();

        foreach (range(1, 3) as $ignored) {
            $this->pendingInquiryFor($pharmacy);
        }

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/stock-inquiries?per_page=2')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.per_page', 2)
            ->assertJsonCount(2, 'data.data');
    }

    public function test_the_per_page_value_is_validated(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();

        foreach ([0, 101] as $invalid) {
            $this->actingAs($owner, 'sanctum')
                ->getJson("/api/pharmacy/stock-inquiries?per_page={$invalid}")
                ->assertUnprocessable()
                ->assertJsonValidationErrors('per_page');
        }
    }

    // ---------------------------------------------------------------
    // Responding
    // ---------------------------------------------------------------

    #[DataProvider('responseStatuses')]
    public function test_an_owner_can_respond_with_each_supported_status(string $status): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $inquiry = $this->pendingInquiryFor($pharmacy);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => $status,
                'response_message' => 'Checked our shelves just now.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', $status)
            ->assertJsonPath('data.response_message', 'Checked our shelves just now.')
            ->assertJsonPath('data.responded_by', $owner->id)
            ->assertJsonPath('data.responder.id', $owner->id);

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => $status,
            'response_message' => 'Checked our shelves just now.',
            'responded_by' => $owner->id,
        ]);
    }

    public function test_the_response_time_is_recorded(): void
    {
        $this->freezeTime();

        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $inquiry = $this->pendingInquiryFor($pharmacy);

        $this->assertNull($inquiry->responded_at);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            ])
            ->assertOk();

        $this->assertSame(
            now()->toDateTimeString(),
            $inquiry->fresh()->responded_at->toDateTimeString()
        );
    }

    public function test_the_response_message_is_optional(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $inquiry = $this->pendingInquiryFor($pharmacy);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_OUT_OF_STOCK,
            ])
            ->assertOk()
            ->assertJsonPath('data.response_message', null);

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => StockInquiry::STATUS_OUT_OF_STOCK,
            'response_message' => null,
        ]);
    }

    public function test_a_response_message_longer_than_two_thousand_characters_is_rejected(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $inquiry = $this->pendingInquiryFor($pharmacy);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
                'response_message' => str_repeat('a', 2001),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('response_message');

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => StockInquiry::STATUS_PENDING,
        ]);
    }

    public function test_invalid_statuses_are_rejected(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $inquiry = $this->pendingInquiryFor($pharmacy);

        foreach (['pending', 'available', 'made-up', ''] as $invalid) {
            $this->actingAs($owner, 'sanctum')
                ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                    'status' => $invalid,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('status');
        }

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => StockInquiry::STATUS_PENDING,
            'responded_by' => null,
        ]);
    }

    public function test_an_answered_inquiry_cannot_be_answered_again(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $inquiry = $this->pendingInquiryFor($pharmacy);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
                'response_message' => 'First answer.',
            ])
            ->assertOk();

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_OUT_OF_STOCK,
                'response_message' => 'Second answer.',
            ])
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            'response_message' => 'First answer.',
        ]);
    }

    public function test_an_owner_cannot_respond_to_another_pharmacys_inquiry(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        Pharmacy::factory()->for($owner, 'owner')->create();

        $otherPharmacy = Pharmacy::factory()->create();
        $inquiry = $this->pendingInquiryFor($otherPharmacy);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            ])
            ->assertNotFound()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => StockInquiry::STATUS_PENDING,
            'responded_by' => null,
        ]);
    }

    public function test_responding_to_an_unknown_inquiry_returns_404(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();

        $this->actingAs($owner, 'sanctum')
            ->patchJson('/api/pharmacy/stock-inquiries/999999/respond', [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            ])
            ->assertNotFound();
    }

    // ---------------------------------------------------------------
    // What the customer sees
    // ---------------------------------------------------------------

    public function test_the_customer_can_read_the_pharmacy_response(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $customer = User::factory()->customer()->create();
        $inquiry = $this->pendingInquiryFor($pharmacy, $customer);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_UNABLE_TO_CONFIRM,
                'response_message' => 'Our system is down, please call us.',
            ])
            ->assertOk();

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/stock-inquiries/{$inquiry->id}")
            ->assertOk()
            ->assertJsonPath('data.status', StockInquiry::STATUS_UNABLE_TO_CONFIRM)
            ->assertJsonPath('data.response_message', 'Our system is down, please call us.')
            ->assertJsonPath('data.responded_by', $owner->id)
            ->assertJsonPath('data.pharmacy.id', $pharmacy->id);
    }

    public function test_another_customer_cannot_read_the_answered_inquiry(): void
    {
        $pharmacy = Pharmacy::factory()->create();
        $inquiry = StockInquiry::factory()->confirmedAvailable()->create([
            'user_id' => User::factory()->customer()->create()->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => Medicine::factory()->create()->id,
        ]);

        $stranger = User::factory()->customer()->create();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/stock-inquiries/{$inquiry->id}")
            ->assertNotFound();
    }

    // ---------------------------------------------------------------
    // Authorization
    // ---------------------------------------------------------------

    public function test_a_customer_cannot_respond_to_inquiries_or_list_the_pending_queue(): void
    {
        $pharmacy = Pharmacy::factory()->create();
        $customer = User::factory()->customer()->create();
        $inquiry = $this->pendingInquiryFor($pharmacy, $customer);

        $this->actingAs($customer, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            ])
            ->assertForbidden();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/pharmacy/stock-inquiries')
            ->assertForbidden();

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => StockInquiry::STATUS_PENDING,
        ]);
    }

    public function test_an_admin_cannot_respond_to_inquiries(): void
    {
        $pharmacy = Pharmacy::factory()->create();
        $inquiry = $this->pendingInquiryFor($pharmacy);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
                'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiry->id,
            'status' => StockInquiry::STATUS_PENDING,
        ]);
    }

    public function test_a_guest_cannot_use_the_pharmacy_inquiry_endpoints(): void
    {
        $inquiry = $this->pendingInquiryFor(Pharmacy::factory()->create());

        $this->getJson('/api/pharmacy/stock-inquiries')->assertUnauthorized();

        $this->patchJson("/api/pharmacy/stock-inquiries/{$inquiry->id}/respond", [
            'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
        ])->assertUnauthorized();
    }
}
