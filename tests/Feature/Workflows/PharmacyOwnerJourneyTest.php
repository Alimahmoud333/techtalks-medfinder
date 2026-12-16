<?php

namespace Tests\Feature\Workflows;

use App\Http\Controllers\Api\Pharmacy\PharmacyRegistrationRequestController as LicenseStorage;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRegistrationRequest;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * From a customer applying for a pharmacy to answering a customer's inquiry.
 */
class PharmacyOwnerJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(LicenseStorage::LICENSE_DISK);
    }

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

    public function test_a_customer_becomes_a_pharmacy_owner_and_answers_an_inquiry(): void
    {
        config()->set('stock.freshness_hours', 24);

        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);

        // 1-2. A customer registers and applies for a pharmacy.
        $applicantToken = $this->postJson('/api/register', [
            'name' => 'Future Owner',
            'email' => 'owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertCreated()
            ->json('data.token');

        $this->authenticateWithToken($applicantToken);

        $requestId = $this->post('/api/pharmacy-registration-requests', [
            'pharmacy_name' => 'Journey Pharmacy',
            'address' => '12 Bliss Street',
            'city' => 'Sidon',
            'area' => 'Downtown',
            'phone_number' => '+961 7 123456',
            'license_document' => UploadedFile::fake()->create('license.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', PharmacyRegistrationRequest::STATUS_PENDING)
            ->json('data.id');

        // 3. The admin logs in.
        $adminToken = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->json('data.token');

        // 4. The admin sees the pending request and approves it.
        $this->authenticateWithToken($adminToken);

        $this->getJson('/api/admin/pharmacy-registration-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $requestId);

        $this->postJson("/api/admin/pharmacy-registration-requests/{$requestId}/approve")
            ->assertOk()
            ->assertJsonPath('data.request.status', PharmacyRegistrationRequest::STATUS_APPROVED);

        // 5-6. The pharmacy exists, and the applicant is now a pharmacy owner.
        $applicant = User::where('email', 'owner@example.com')->firstOrFail();
        $pharmacy = Pharmacy::where('owner_id', $applicant->id)->firstOrFail();

        $this->assertSame('Journey Pharmacy', $pharmacy->name);
        $this->assertSame(Pharmacy::STATUS_APPROVED, $pharmacy->status);
        $this->assertSame(User::ROLE_PHARMACY_OWNER, $applicant->role);

        $this->assertDatabaseHas('pharmacy_registration_requests', [
            'id' => $requestId,
            'status' => PharmacyRegistrationRequest::STATUS_APPROVED,
            'pharmacy_id' => $pharmacy->id,
            'reviewed_by' => $admin->id,
        ]);

        // 7. The new owner logs in.
        $ownerToken = $this->postJson('/api/login', [
            'email' => 'owner@example.com',
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.role', User::ROLE_PHARMACY_OWNER)
            ->json('data.token');

        // 8. The owner adds a medicine to their inventory, then updates its stock.
        $medicine = Medicine::factory()->create();

        $this->authenticateWithToken($ownerToken);

        $this->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
            'medicine_id' => $medicine->id,
            'stock_quantity' => 3,
        ])
            ->assertCreated()
            ->assertJsonPath('data.stock_quantity', 3)
            ->assertJsonPath('data.is_outdated', false);

        $this->patchJson("/api/pharmacies/{$pharmacy->id}/medicines/{$medicine->id}/stock", [
            'stock_quantity' => 25,
        ])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 25);

        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 25,
        ]);

        // The inventory listing shows the stock as fresh...
        $this->getJson('/api/pharmacy/inventory')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.medicine_id', $medicine->id)
            ->assertJsonPath('data.0.stock_quantity', 25)
            ->assertJsonPath('data.0.is_outdated', false);

        // ...and as outdated once it is older than the freshness threshold.
        $this->travel(25)->hours();

        $this->getJson('/api/pharmacy/inventory')
            ->assertOk()
            ->assertJsonPath('data.0.is_outdated', true);

        $this->travelBack();

        // 9. A customer asks about that medicine at the new pharmacy.
        $customer = User::factory()->customer()->create();
        $this->authenticateAs($customer);

        $inquiryId = $this->postJson('/api/stock-inquiries', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', StockInquiry::STATUS_PENDING)
            ->json('data.id');

        // 10. The owner sees the pending inquiry.
        $this->authenticateWithToken($ownerToken);

        $this->getJson('/api/pharmacy/stock-inquiries')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $inquiryId);

        // 11. The owner responds.
        $this->patchJson("/api/pharmacy/stock-inquiries/{$inquiryId}/respond", [
            'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            'response_message' => 'Yes, we have it in stock.',
        ])
            ->assertOk()
            ->assertJsonPath('data.responded_by', $applicant->id);

        // 12. The customer sees the response.
        $this->authenticateAs($customer);

        $this->getJson("/api/stock-inquiries/{$inquiryId}")
            ->assertOk()
            ->assertJsonPath('data.status', StockInquiry::STATUS_CONFIRMED_AVAILABLE)
            ->assertJsonPath('data.response_message', 'Yes, we have it in stock.')
            ->assertJsonPath('data.responded_by', $applicant->id);

        // 13. The owner cannot touch another pharmacy's records.
        $otherPharmacy = Pharmacy::factory()->create();
        $otherMedicine = Medicine::factory()->create();
        PharmacyMedicine::factory()->create([
            'pharmacy_id' => $otherPharmacy->id,
            'medicine_id' => $otherMedicine->id,
            'stock_quantity' => 7,
        ]);
        $otherInquiry = StockInquiry::factory()->pending()->create([
            'user_id' => $customer->id,
            'pharmacy_id' => $otherPharmacy->id,
            'medicine_id' => $otherMedicine->id,
        ]);

        $this->authenticateWithToken($ownerToken);

        $this->patchJson("/api/pharmacies/{$otherPharmacy->id}/medicines/{$otherMedicine->id}/stock", [
            'stock_quantity' => 999,
        ])->assertForbidden();

        $this->patchJson("/api/pharmacy/stock-inquiries/{$otherInquiry->id}/respond", [
            'status' => StockInquiry::STATUS_CONFIRMED_AVAILABLE,
        ])->assertNotFound();

        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $otherPharmacy->id,
            'medicine_id' => $otherMedicine->id,
            'stock_quantity' => 7,
        ]);

        $this->assertDatabaseHas('stock_inquiries', [
            'id' => $otherInquiry->id,
            'status' => StockInquiry::STATUS_PENDING,
        ]);
    }
}
