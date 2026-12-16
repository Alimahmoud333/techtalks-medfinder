<?php

namespace Tests\Feature\Workflows;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A new customer's complete journey through the API.
 */
class CustomerJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateWithToken(string $token): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->withToken($token);
    }

    private function authenticateAs(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->actingAs($user, 'sanctum');
    }

    public function test_a_customer_registers_browses_and_submits_a_stock_inquiry(): void
    {
        // Existing catalogue data.
        $paracetamol = Medicine::factory()->create([
            'name' => 'Paracetamol 500',
            'category' => 'Pain relief',
        ]);
        Medicine::factory()->create([
            'name' => 'Amoxicillin 250',
            'category' => 'Antibiotics',
        ]);

        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->approved()->for($owner, 'owner')->create();
        Pharmacy::factory()->suspended()->create();

        PharmacyMedicine::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $paracetamol->id,
            'stock_quantity' => 20,
        ]);

        // 1-2. Register and receive a token.
        $registration = $this->postJson('/api/register', [
            'name' => 'Journey Customer',
            'email' => 'journey@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.role', User::ROLE_CUSTOMER);

        $token = $registration->json('data.token');
        $this->assertNotEmpty($token);

        // 3-4. Use the token on protected routes: view and update the profile.
        $this->authenticateWithToken($token);

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.email', 'journey@example.com');

        $this->putJson('/api/profile', ['name' => 'Journey Customer Updated'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Journey Customer Updated');

        // 5-6. Browse and search medicines.
        $this->getJson('/api/medicines')
            ->assertOk()
            ->assertJsonPath('data.total', 2);

        $this->getJson('/api/medicines?name=Paracetamol')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $paracetamol->id);

        // The medicine page shows the stocking pharmacy with its freshness status.
        $this->getJson("/api/medicines/{$paracetamol->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.pharmacies')
            ->assertJsonFragment([
                'stock_quantity' => 20,
                'is_outdated' => false,
            ]);

        // 7. Browse approved pharmacies only.
        $this->getJson('/api/pharmacies')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $pharmacy->id);

        // 8-9. Submit a stock inquiry; it starts as pending.
        $inquiryId = $this->postJson('/api/stock-inquiries', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $paracetamol->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', StockInquiry::STATUS_PENDING)
            ->json('data.id');

        $registeredUser = User::where('email', 'journey@example.com')->firstOrFail();

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiryId,
            'user_id' => $registeredUser->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $paracetamol->id,
            'status' => StockInquiry::STATUS_PENDING,
        ]);

        // 10. The customer can view the inquiry and sees it in their list.
        $this->getJson("/api/stock-inquiries/{$inquiryId}")
            ->assertOk()
            ->assertJsonPath('data.id', $inquiryId)
            ->assertJsonPath('data.status', StockInquiry::STATUS_PENDING)
            ->assertJsonPath('data.pharmacy.id', $pharmacy->id)
            ->assertJsonPath('data.medicine.id', $paracetamol->id);

        $this->getJson('/api/stock-inquiries')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        // 11. Another customer cannot see this inquiry.
        $this->authenticateAs(User::factory()->customer()->create());

        $this->getJson("/api/stock-inquiries/{$inquiryId}")->assertNotFound();

        // 12. The customer cannot reach pharmacy-owner or admin endpoints.
        $this->authenticateWithToken($token);

        $this->getJson('/api/pharmacy/stock-inquiries')->assertForbidden();
        $this->patchJson("/api/pharmacy/stock-inquiries/{$inquiryId}/respond", [
            'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
        ])->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/admin/medicines')->assertForbidden();
        $this->getJson('/api/admin/pharmacy-registration-requests')->assertForbidden();

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $inquiryId,
            'status' => StockInquiry::STATUS_PENDING,
        ]);
    }
}
