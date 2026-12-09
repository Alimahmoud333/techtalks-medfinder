<?php

namespace Tests\Feature\Admin;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMedicineManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_see_paginated_medicines(): void
    {
        $admin = User::factory()->admin()->create();

        Medicine::factory()->count(3)->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/medicines')
            ->assertOk()
            ->assertJsonCount(3, 'data.data');
    }

    public function test_an_admin_can_search_medicines(): void
    {
        $admin = User::factory()->admin()->create();

        Medicine::factory()->create([
            'name' => 'Panadol Extra',
        ]);

        Medicine::factory()->create([
            'name' => 'Vitamin C',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/medicines?search=Panadol')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.name', 'Panadol Extra');
    }

    public function test_an_admin_can_filter_medicines_by_category(): void
    {
        $admin = User::factory()->admin()->create();

        Medicine::factory()->count(2)->create([
            'category' => 'Antibiotics',
        ]);

        Medicine::factory()->create([
            'category' => 'Vitamins',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/medicines?category=Antibiotics')
            ->assertOk()
            ->assertJsonCount(2, 'data.data');
    }

    public function test_an_admin_can_view_a_medicine_details(): void
    {
        $admin = User::factory()->admin()->create();

        $medicine = Medicine::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/medicines/{$medicine->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $medicine->id)
            ->assertJsonPath('data.name', $medicine->name);
    }

    public function test_an_admin_can_create_a_medicine(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/medicines', [
                'name' => 'Panadol Extra',
                'description' => 'Pain relief medicine.',
                'category' => 'Pain relief',
                'manufacturer' => 'GSK',
                'dosage' => '500 mg',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Panadol Extra');

        $this->assertDatabaseHas('medicines', [
            'name' => 'Panadol Extra',
            'category' => 'Pain relief',
            'manufacturer' => 'GSK',
            'dosage' => '500 mg',
        ]);
    }

    public function test_an_admin_can_update_a_medicine(): void
    {
        $admin = User::factory()->admin()->create();

        $medicine = Medicine::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/medicines/{$medicine->id}", [
                'name' => 'Updated Medicine',
                'category' => 'Vitamins',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Medicine')
            ->assertJsonPath('data.category', 'Vitamins');

        $this->assertDatabaseHas('medicines', [
            'id' => $medicine->id,
            'name' => 'Updated Medicine',
            'category' => 'Vitamins',
        ]);
    }

    public function test_an_admin_can_delete_a_medicine_without_relationships(): void
    {
        $admin = User::factory()->admin()->create();

        $medicine = Medicine::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/medicines/{$medicine->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('medicines', [
            'id' => $medicine->id,
        ]);
    }

    public function test_a_medicine_with_pharmacy_inventory_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();

        $medicine = Medicine::factory()->create();

        $pharmacy = Pharmacy::factory()->create();

        PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 10,
            'last_updated_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/medicines/{$medicine->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('medicines', [
            'id' => $medicine->id,
        ]);

        $this->assertDatabaseHas('pharmacy_medicines', [
            'medicine_id' => $medicine->id,
        ]);
    }

    public function test_a_medicine_with_stock_inquiries_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();

        $medicine = Medicine::factory()->create();

        $customer = User::factory()->customer()->create();

        $pharmacy = Pharmacy::factory()->create();

        StockInquiry::create([
            'user_id' => $customer->id,
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/medicines/{$medicine->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('medicines', [
            'id' => $medicine->id,
        ]);

        $this->assertDatabaseHas('stock_inquiries', [
            'medicine_id' => $medicine->id,
        ]);
    }

    public function test_an_admin_cannot_create_a_medicine_without_required_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/medicines', [
                'description' => 'Missing name and category.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'category',
            ]);
    }

    public function test_an_admin_cannot_create_a_medicine_with_invalid_field_types(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/medicines', [
                'name' => ['Invalid'],
                'description' => 123,
                'category' => ['Invalid'],
                'manufacturer' => 123,
                'dosage' => 123,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'description',
                'category',
                'manufacturer',
                'dosage',
            ]);
    }

    public function test_a_customer_cannot_access_admin_medicine_management(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/medicines')
            ->assertForbidden();
    }

    public function test_a_pharmacy_owner_cannot_access_admin_medicine_management(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/admin/medicines')
            ->assertForbidden();
    }

    public function test_a_guest_cannot_access_admin_medicine_management(): void
    {
        $this->getJson('/api/admin/medicines')
            ->assertUnauthorized();
    }
}
