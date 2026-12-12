<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pharmacy_owner_can_update_stock_for_their_pharmacy(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();
        $inventory = PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 4,
            'last_updated_at' => now()->subDay(),
        ]);
        $previousTimestamp = $inventory->last_updated_at;

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacies/{$pharmacy->id}/medicines/{$medicine->id}/stock", [
                'stock_quantity' => 12,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stock_quantity', 12)
            ->assertJsonPath('data.pharmacy_id', $pharmacy->id)
            ->assertJsonPath('data.medicine_id', $medicine->id)
            ->assertJsonPath('data.is_outdated', false);

        $this->assertDatabaseHas('pharmacy_medicines', [
            'id' => $inventory->id,
            'stock_quantity' => 12,
        ]);
        $this->assertNotEquals(
            $previousTimestamp->toISOString(),
            $inventory->fresh()->last_updated_at->toISOString()
        );
    }

    public function test_a_pharmacy_owner_cannot_update_another_pharmacys_stock(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->create();
        $medicine = $this->createMedicine();
        PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 4,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacies/{$pharmacy->id}/medicines/{$medicine->id}/stock", [
                'stock_quantity' => 12,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 4,
        ]);
    }

    public function test_stock_cannot_be_updated_for_a_medicine_not_in_the_pharmacy_inventory(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/pharmacies/{$pharmacy->id}/medicines/{$medicine->id}/stock", [
                'stock_quantity' => 12,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('pharmacy_medicines', 0);
    }

    public function test_stock_quantity_must_be_an_unsigned_32_bit_integer(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();
        PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 4,
        ]);

        foreach ([-1, 1.5, 4294967296] as $quantity) {
            $this->actingAs($owner, 'sanctum')
                ->patchJson("/api/pharmacies/{$pharmacy->id}/medicines/{$medicine->id}/stock", [
                    'stock_quantity' => $quantity,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('stock_quantity');
        }

        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 4,
        ]);
    }

    public function test_a_pharmacy_owner_can_add_an_existing_medicine_to_their_inventory(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 8,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.medicine.id', $medicine->id)
            ->assertJsonPath('data.medicine.name', $medicine->name)
            ->assertJsonPath('data.pharmacy.id', $pharmacy->id)
            ->assertJsonPath('data.stock_quantity', 8)
            ->assertJsonPath('data.is_outdated', false);

        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 8,
        ]);
    }

    public function test_adding_a_nonexistent_medicine_fails_validation(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => 99999,
                'stock_quantity' => 8,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('medicine_id');
    }

    public function test_a_medicine_already_in_the_inventory_is_rejected_without_changing_stock(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();
        PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 4,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 8,
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('pharmacy_medicines', 1);
        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 4,
        ]);
    }

    public function test_negative_stock_quantity_is_rejected(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => -1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock_quantity');

        $this->assertDatabaseCount('pharmacy_medicines', 0);
    }

    public function test_non_integer_stock_quantity_is_rejected(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 1.5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock_quantity');

        $this->assertDatabaseCount('pharmacy_medicines', 0);
    }

    public function test_a_customer_cannot_add_medicines_to_inventory(): void
    {
        $customer = User::factory()->customer()->create();
        $pharmacy = Pharmacy::factory()->create();
        $medicine = $this->createMedicine();

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 8,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('pharmacy_medicines', 0);
    }

    public function test_an_admin_cannot_add_medicines_to_inventory(): void
    {
        $admin = User::factory()->admin()->create();
        $pharmacy = Pharmacy::factory()->create();
        $medicine = $this->createMedicine();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 8,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('pharmacy_medicines', 0);
    }

    public function test_a_pharmacy_owner_cannot_add_medicines_to_another_pharmacys_inventory(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $otherPharmacy = Pharmacy::factory()->create();
        $medicine = $this->createMedicine();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$otherPharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 8,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('pharmacy_medicines', 0);
    }

    public function test_successful_addition_creates_a_unique_inventory_record(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 0,
            ])
            ->assertCreated();

        $this->assertDatabaseCount('pharmacy_medicines', 1);
        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => 0,
        ]);
    }

    public function test_last_updated_at_is_initialized_when_medicine_is_added(): void
    {
        $timestamp = now()->startOfSecond();
        $this->travelTo($timestamp);
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createMedicine();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/pharmacies/{$pharmacy->id}/medicines", [
                'medicine_id' => $medicine->id,
                'stock_quantity' => 8,
            ])
            ->assertCreated()
            ->assertJsonPath('data.last_updated_at', $timestamp->toISOString());

        $this->assertDatabaseHas('pharmacy_medicines', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'last_updated_at' => $timestamp->format('Y-m-d H:i:s'),
        ]);
    }

    private function createMedicine(): Medicine
    {
        return Medicine::create([
            'name' => 'Test medicine',
            'category' => 'Test category',
        ]);
    }
}
