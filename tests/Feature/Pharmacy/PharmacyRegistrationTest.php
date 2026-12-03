<?php

namespace Tests\Feature\Pharmacy;

use App\Http\Controllers\Api\Pharmacy\PharmacyRegistrationRequestController as LicenseStorage;
use App\Models\PharmacyRegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * MD-11 — customer side of the pharmacy registration workflow.
 */
class PharmacyRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(LicenseStorage::LICENSE_DISK);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'pharmacy_name' => 'Al Noor Pharmacy',
            'address' => '12 Bliss Street',
            'city' => 'Beirut',
            'area' => 'Hamra',
            'phone_number' => '+961 1 000000',
            'license_document' => UploadedFile::fake()->create('license.pdf', 120, 'application/pdf'),
        ], $overrides);
    }

    public function test_a_customer_can_submit_a_registration_request(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', PharmacyRegistrationRequest::STATUS_PENDING)
            ->assertJsonPath('data.pharmacy_name', 'Al Noor Pharmacy')
            ->assertJsonPath('data.user_id', $customer->id);

        $this->assertDatabaseHas('pharmacy_registration_requests', [
            'user_id' => $customer->id,
            'pharmacy_name' => 'Al Noor Pharmacy',
            'status' => PharmacyRegistrationRequest::STATUS_PENDING,
            'reviewed_by' => null,
            'pharmacy_id' => null,
        ]);
    }

    public function test_the_license_document_is_stored_on_the_private_disk(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload())
            ->assertCreated();

        $path = PharmacyRegistrationRequest::first()->license_document;

        $this->assertStringStartsWith(LicenseStorage::LICENSE_DIRECTORY.'/', $path);
        Storage::disk(LicenseStorage::LICENSE_DISK)->assertExists($path);

        // The private path must never be echoed back to the applicant.
        $this->assertNotEquals('public', LicenseStorage::LICENSE_DISK);
    }

    public function test_the_applicant_is_not_given_the_license_path_or_url(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload());

        $response->assertCreated()
            ->assertJsonMissing(['license_document' => true])
            ->assertJsonMissingPath('data.license_document')
            ->assertJsonMissingPath('data.license_document_url');
    }

    public function test_the_status_cannot_be_set_from_the_request_payload(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload([
                'status' => PharmacyRegistrationRequest::STATUS_APPROVED,
                'reviewed_by' => $customer->id,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.status', PharmacyRegistrationRequest::STATUS_PENDING);

        $this->assertDatabaseHas('pharmacy_registration_requests', [
            'user_id' => $customer->id,
            'status' => PharmacyRegistrationRequest::STATUS_PENDING,
            'reviewed_by' => null,
        ]);
    }

    public function test_required_fields_are_validated(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'pharmacy_name',
                'address',
                'city',
                'area',
                'phone_number',
                'license_document',
            ]);

        $this->assertDatabaseCount('pharmacy_registration_requests', 0);
    }

    public function test_a_license_document_of_the_wrong_type_is_rejected(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload([
                'license_document' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('license_document');

        $this->assertDatabaseCount('pharmacy_registration_requests', 0);
    }

    public function test_an_oversized_license_document_is_rejected(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload([
                'license_document' => UploadedFile::fake()->create('license.pdf', 5000, 'application/pdf'),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('license_document');
    }

    public function test_a_phone_number_longer_than_the_column_is_rejected(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload([
                'phone_number' => str_repeat('9', 21),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone_number');
    }

    public function test_a_second_request_is_blocked_while_one_is_pending(): void
    {
        $customer = User::factory()->customer()->create();

        PharmacyRegistrationRequest::factory()->for($customer)->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('pharmacy_name');

        $this->assertDatabaseCount('pharmacy_registration_requests', 1);
    }

    public function test_a_new_request_is_allowed_after_an_earlier_one_was_rejected(): void
    {
        $customer = User::factory()->customer()->create();

        PharmacyRegistrationRequest::factory()->for($customer)->rejected()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload())
            ->assertCreated();

        $this->assertDatabaseCount('pharmacy_registration_requests', 2);
    }

    public function test_a_customer_sees_only_their_own_requests(): void
    {
        $customer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        PharmacyRegistrationRequest::factory()->for($customer)->create();
        PharmacyRegistrationRequest::factory()->for($otherCustomer)->create();

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson('/api/pharmacy-registration-requests');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $customer->id);
    }

    public function test_reading_another_customers_request_returns_404(): void
    {
        $customer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        $foreign = PharmacyRegistrationRequest::factory()->for($otherCustomer)->create();

        // 404 rather than 403: the response must not confirm it exists.
        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/pharmacy-registration-requests/{$foreign->id}")
            ->assertNotFound();
    }

    public function test_a_customer_can_read_their_own_request(): void
    {
        $customer = User::factory()->customer()->create();
        $own = PharmacyRegistrationRequest::factory()->for($customer)->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/pharmacy-registration-requests/{$own->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $own->id);
    }

    public function test_a_guest_cannot_submit_a_request(): void
    {
        $this->postJson('/api/pharmacy-registration-requests', $this->validPayload())
            ->assertUnauthorized();
    }

    public function test_a_pharmacy_owner_cannot_submit_a_request(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload())
            ->assertForbidden();
    }

    public function test_an_admin_cannot_submit_a_request(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/pharmacy-registration-requests', $this->validPayload())
            ->assertForbidden();
    }
}
