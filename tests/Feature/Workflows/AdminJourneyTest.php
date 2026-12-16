<?php

namespace Tests\Feature\Workflows;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\PharmacyRegistrationRequest;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * An administrator's day-to-day work through the API.
 */
class AdminJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateWithToken(string $token): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->withToken($token);
    }

    private function authenticateAs(?User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        if ($user !== null) {
            $this->actingAs($user, 'sanctum');
        }
    }

    public function test_an_admin_manages_users_medicines_and_registration_requests(): void
    {
        User::factory()->admin()->create(['email' => 'admin@example.com']);
        User::factory()->customer()->count(2)->create();

        // 1. The admin authenticates.
        $token = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.role', User::ROLE_ADMIN)
            ->json('data.token');

        $this->authenticateWithToken($token);

        // 2. The admin lists users (1 admin + 2 customers).
        $this->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3);

        // 3. The admin creates and updates a user.
        $userId = $this->postJson('/api/admin/users', [
            'name' => 'Created By Admin',
            'email' => 'created@example.com',
            'phone_number' => '03123456',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_CUSTOMER,
        ])
            ->assertCreated()
            ->json('data.id');

        $this->putJson("/api/admin/users/{$userId}", [
            'name' => 'Renamed By Admin',
            'phone_number' => '70123456',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed By Admin');

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'name' => 'Renamed By Admin',
            'phone_number' => '70123456',
        ]);

        // 4. The admin views medicines (none yet).
        $this->getJson('/api/admin/medicines')
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        // 5. The admin creates a medicine.
        $medicineId = $this->postJson('/api/admin/medicines', [
            'name' => 'Ibuprofen 400',
            'category' => 'Pain relief',
            'manufacturer' => 'MedPharm',
            'dosage' => '400 mg',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Ibuprofen 400')
            ->json('data.id');

        // 6. The admin updates it.
        $this->patchJson("/api/admin/medicines/{$medicineId}", [
            'dosage' => '600 mg',
        ])
            ->assertOk()
            ->assertJsonPath('data.dosage', '600 mg');

        $this->assertDatabaseHas('medicines', [
            'id' => $medicineId,
            'dosage' => '600 mg',
        ]);

        // 7-8. A medicine linked to inventory or inquiries cannot be deleted.
        $pharmacy = Pharmacy::factory()->create();

        PharmacyMedicine::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicineId,
        ]);

        $this->deleteJson("/api/admin/medicines/{$medicineId}")
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('medicines', ['id' => $medicineId]);

        $inquiredMedicine = Medicine::factory()->create();
        StockInquiry::factory()->pending()->create([
            'user_id' => User::factory()->customer()->create()->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $inquiredMedicine->id,
        ]);

        $this->deleteJson("/api/admin/medicines/{$inquiredMedicine->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('medicines', ['id' => $inquiredMedicine->id]);

        // A medicine without relationships can be deleted.
        $removableId = $this->postJson('/api/admin/medicines', [
            'name' => 'Temporary Medicine',
            'category' => 'Vitamins',
        ])
            ->assertCreated()
            ->json('data.id');

        $this->deleteJson("/api/admin/medicines/{$removableId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('medicines', ['id' => $removableId]);

        // 9. The admin reviews pharmacy registration requests.
        $pending = PharmacyRegistrationRequest::factory()->create();

        $this->getJson('/api/admin/pharmacy-registration-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id);

        $this->postJson("/api/admin/pharmacy-registration-requests/{$pending->id}/reject", [
            'rejection_reason' => 'The license document is not readable.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', PharmacyRegistrationRequest::STATUS_REJECTED);

        $this->assertDatabaseHas('pharmacy_registration_requests', [
            'id' => $pending->id,
            'status' => PharmacyRegistrationRequest::STATUS_REJECTED,
        ]);
    }

    public function test_non_admin_users_cannot_reach_the_admin_endpoints(): void
    {
        $endpoints = [
            '/api/admin/users',
            '/api/admin/medicines',
            '/api/admin/pharmacy-registration-requests',
        ];

        // 10. Customers and pharmacy owners are forbidden.
        foreach ([
            User::factory()->customer()->create(),
            User::factory()->pharmacyOwner()->create(),
        ] as $user) {
            $this->authenticateAs($user);

            foreach ($endpoints as $endpoint) {
                $this->getJson($endpoint)->assertForbidden();
            }
        }

        // Guests are unauthenticated.
        $this->authenticateAs(null);

        foreach ($endpoints as $endpoint) {
            $this->getJson($endpoint)->assertUnauthorized();
        }
    }
}
