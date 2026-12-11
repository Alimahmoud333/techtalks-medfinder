<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyInventoryListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pharmacy_owner_can_view_their_own_inventory(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createInventoryRecord($pharmacy, [
            'name' => 'Pain reliever',
            'category' => 'Pain relief',
            'stock_quantity' => 14,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/inventory')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pharmacy_id', $pharmacy->id)
            ->assertJsonPath('data.0.medicine_id', $medicine->id)
            ->assertJsonPath('data.0.medicine.id', $medicine->id)
            ->assertJsonPath('data.0.medicine.name', 'Pain reliever')
            ->assertJsonPath('data.0.medicine.category', 'Pain relief')
            ->assertJsonPath('data.0.stock_quantity', 14);
    }

    public function test_inventory_contains_only_medicines_in_the_owners_pharmacies(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $ownedPharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $secondOwnedPharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $otherPharmacy = Pharmacy::factory()->create();
        $ownedMedicine = $this->createInventoryRecord($ownedPharmacy);
        $secondOwnedMedicine = $this->createInventoryRecord($secondOwnedPharmacy);
        $otherMedicine = $this->createInventoryRecord($otherPharmacy);

        $response = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/inventory');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['medicine_id' => $ownedMedicine->id])
            ->assertJsonFragment(['medicine_id' => $secondOwnedMedicine->id])
            ->assertJsonMissing(['medicine_id' => $otherMedicine->id]);
    }

    public function test_a_pharmacy_owner_cannot_view_another_pharmacys_inventory(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        $ownedPharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $otherPharmacy = Pharmacy::factory()->create();
        $ownedMedicine = $this->createInventoryRecord($ownedPharmacy);
        $otherMedicine = $this->createInventoryRecord($otherPharmacy);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/inventory?pharmacy_id='.$otherPharmacy->id)
            ->assertOk()
            ->assertJsonPath('data.0.medicine_id', $ownedMedicine->id)
            ->assertJsonMissing(['medicine_id' => $otherMedicine->id]);
    }

    public function test_a_customer_cannot_access_pharmacy_inventory(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/pharmacy/inventory')
            ->assertForbidden();
    }

    public function test_an_unauthenticated_user_receives_unauthorized(): void
    {
        $this->getJson('/api/pharmacy/inventory')
            ->assertUnauthorized();
    }

    public function test_an_empty_pharmacy_inventory_returns_an_empty_data_array(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();
        Pharmacy::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/inventory')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertExactJson([
                'success' => true,
                'data' => [],
            ]);
    }

    public function test_inventory_includes_correct_medicine_details_and_stock_quantity(): void
    {
        $timestamp = now()->startOfSecond();
        $this->travelTo($timestamp);
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $medicine = $this->createInventoryRecord($pharmacy, [
            'name' => 'Vitamin C',
            'category' => 'Vitamins',
            'stock_quantity' => 37,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/inventory')
            ->assertOk()
            ->assertJsonPath('data.0.medicine_id', $medicine->id)
            ->assertJsonPath('data.0.medicine.name', 'Vitamin C')
            ->assertJsonPath('data.0.medicine.category', 'Vitamins')
            ->assertJsonPath('data.0.stock_quantity', 37)
            ->assertJsonPath('data.0.last_updated_at', $timestamp->toISOString());
    }

    public function test_inventory_includes_the_stock_freshness_status(): void
    {
        $now = now()->startOfSecond();
        $this->travelTo($now);
        $owner = User::factory()->pharmacyOwner()->create();
        $pharmacy = Pharmacy::factory()->for($owner, 'owner')->create();
        $freshMedicine = Medicine::factory()->create();
        $outdatedMedicine = Medicine::factory()->create();

        PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $freshMedicine->id,
            'stock_quantity' => 3,
            'last_updated_at' => $now->copy()->subHour(),
        ]);
        PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $outdatedMedicine->id,
            'stock_quantity' => 5,
            'last_updated_at' => $now->copy()->subHours(25),
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/pharmacy/inventory')
            ->assertOk()
            ->assertJsonFragment([
                'medicine_id' => $freshMedicine->id,
                'is_outdated' => false,
            ])
            ->assertJsonFragment([
                'medicine_id' => $outdatedMedicine->id,
                'is_outdated' => true,
            ]);
    }

    /**
     * @param  array<string, mixed>  $medicineAttributes
     */
    private function createInventoryRecord(
        Pharmacy $pharmacy,
        array $medicineAttributes = []
    ): Medicine {
        $stockQuantity = $medicineAttributes['stock_quantity'] ?? 8;
        unset($medicineAttributes['stock_quantity']);

        $medicine = Medicine::factory()->create($medicineAttributes);

        PharmacyMedicine::create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'stock_quantity' => $stockQuantity,
            'last_updated_at' => now(),
        ]);

        return $medicine;
    }
}
