<?php

namespace Tests\Feature\Pharmacy;

use App\Http\Controllers\Api\Pharmacy\PharmacyRegistrationRequestController as LicenseStorage;
use App\Models\Pharmacy;
use App\Models\PharmacyRegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * MD-11 — admin review: approval, rejection, and the authorization around them.
 */
class PharmacyRegistrationReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_sees_the_pending_queue_by_default(): void
    {
        $admin = User::factory()->admin()->create();

        PharmacyRegistrationRequest::factory()->count(2)->create();
        PharmacyRegistrationRequest::factory()->rejected()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/pharmacy-registration-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', PharmacyRegistrationRequest::STATUS_PENDING);
    }

    public function test_an_admin_is_given_a_license_download_url(): void
    {
        $admin = User::factory()->admin()->create();
        $request = PharmacyRegistrationRequest::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/pharmacy-registration-requests')
            ->assertOk()
            ->assertJsonPath(
                'data.0.license_document_url',
                url("/api/admin/pharmacy-registration-requests/{$request->id}/license")
            );
    }

    public function test_an_admin_can_download_the_license_document(): void
    {
        Storage::fake(LicenseStorage::LICENSE_DISK);

        $admin = User::factory()->admin()->create();
        $request = PharmacyRegistrationRequest::factory()->create([
            'license_document' => LicenseStorage::LICENSE_DIRECTORY.'/license.pdf',
        ]);

        Storage::disk(LicenseStorage::LICENSE_DISK)
            ->put($request->license_document, 'pdf-bytes');

        $this->actingAs($admin, 'sanctum')
            ->get("/api/admin/pharmacy-registration-requests/{$request->id}/license")
            ->assertOk();
    }

    public function test_a_customer_cannot_download_a_license_document(): void
    {
        $customer = User::factory()->customer()->create();
        $request = PharmacyRegistrationRequest::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/admin/pharmacy-registration-requests/{$request->id}/license")
            ->assertForbidden();
    }

    public function test_approval_creates_the_pharmacy_and_promotes_the_applicant(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->customer()->create();

        $request = PharmacyRegistrationRequest::factory()->for($applicant)->create([
            'pharmacy_name' => 'Al Noor Pharmacy',
            'city' => 'Beirut',
            'area' => 'Hamra',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/approve");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.request.status', PharmacyRegistrationRequest::STATUS_APPROVED)
            ->assertJsonPath('data.pharmacy.name', 'Al Noor Pharmacy')
            ->assertJsonPath('data.pharmacy.owner_id', $applicant->id);

        $pharmacy = Pharmacy::sole();

        $this->assertSame($applicant->id, $pharmacy->owner_id);
        $this->assertSame('Beirut', $pharmacy->city);
        $this->assertSame(Pharmacy::STATUS_APPROVED, $pharmacy->status);

        $this->assertDatabaseHas('pharmacy_registration_requests', [
            'id' => $request->id,
            'status' => PharmacyRegistrationRequest::STATUS_APPROVED,
            'pharmacy_id' => $pharmacy->id,
            'reviewed_by' => $admin->id,
        ]);

        $this->assertNotNull($request->fresh()->reviewed_at);

        // The promotion is the whole point of the workflow.
        $this->assertSame(User::ROLE_PHARMACY_OWNER, $applicant->fresh()->role);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $request = PharmacyRegistrationRequest::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rejection_reason');

        $this->assertSame(
            PharmacyRegistrationRequest::STATUS_PENDING,
            $request->fresh()->status
        );
    }

    public function test_a_too_short_rejection_reason_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $request = PharmacyRegistrationRequest::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/reject", [
                'rejection_reason' => 'no',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rejection_reason');
    }

    public function test_rejection_records_the_reason_and_leaves_the_role_untouched(): void
    {
        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->customer()->create();
        $request = PharmacyRegistrationRequest::factory()->for($applicant)->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/reject", [
                'rejection_reason' => 'The uploaded licence document was not legible.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', PharmacyRegistrationRequest::STATUS_REJECTED)
            ->assertJsonPath('data.rejection_reason', 'The uploaded licence document was not legible.');

        $this->assertDatabaseHas('pharmacy_registration_requests', [
            'id' => $request->id,
            'status' => PharmacyRegistrationRequest::STATUS_REJECTED,
            'reviewed_by' => $admin->id,
            'pharmacy_id' => null,
        ]);

        $this->assertDatabaseCount('pharmacies', 0);
        $this->assertSame(User::ROLE_CUSTOMER, $applicant->fresh()->role);
    }

    public function test_an_already_approved_request_cannot_be_approved_again(): void
    {
        $admin = User::factory()->admin()->create();
        $request = PharmacyRegistrationRequest::factory()->approved()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/approve")
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        // The approved() state already made one pharmacy; no second one.
        $this->assertDatabaseCount('pharmacies', 1);
    }

    public function test_an_already_rejected_request_cannot_be_approved(): void
    {
        $admin = User::factory()->admin()->create();
        $request = PharmacyRegistrationRequest::factory()->rejected()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/approve")
            ->assertStatus(409);

        $this->assertDatabaseCount('pharmacies', 0);
    }

    public function test_a_customer_cannot_approve_a_request(): void
    {
        $customer = User::factory()->customer()->create();
        $request = PharmacyRegistrationRequest::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/approve")
            ->assertForbidden();

        $this->assertDatabaseCount('pharmacies', 0);
        $this->assertSame(
            PharmacyRegistrationRequest::STATUS_PENDING,
            $request->fresh()->status
        );
    }

    public function test_an_applicant_cannot_approve_their_own_request(): void
    {
        $applicant = User::factory()->customer()->create();
        $request = PharmacyRegistrationRequest::factory()->for($applicant)->create();

        // The privilege-escalation case that matters most.
        $this->actingAs($applicant, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/approve")
            ->assertForbidden();

        $this->assertSame(User::ROLE_CUSTOMER, $applicant->fresh()->role);
        $this->assertDatabaseCount('pharmacies', 0);
    }

    public function test_a_pharmacy_owner_cannot_approve_a_request(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $request = PharmacyRegistrationRequest::factory()->create();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/approve")
            ->assertForbidden();
    }

    public function test_a_customer_cannot_reject_a_request(): void
    {
        $customer = User::factory()->customer()->create();
        $request = PharmacyRegistrationRequest::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/admin/pharmacy-registration-requests/{$request->id}/reject", [
                'rejection_reason' => 'I would like to reject this application.',
            ])
            ->assertForbidden();

        $this->assertSame(
            PharmacyRegistrationRequest::STATUS_PENDING,
            $request->fresh()->status
        );
    }

    public function test_a_customer_cannot_see_the_admin_review_queue(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/pharmacy-registration-requests')
            ->assertForbidden();
    }

    public function test_a_guest_cannot_reach_the_admin_review_queue(): void
    {
        $this->getJson('/api/admin/pharmacy-registration-requests')
            ->assertUnauthorized();
    }

    public function test_approving_a_missing_request_returns_404(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/pharmacy-registration-requests/9999/approve')
            ->assertNotFound();
    }
}
