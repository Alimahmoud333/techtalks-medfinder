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
            ->assertJsonPath('data.medicine_id', $medicine->id);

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

    private function createMedicine(): Medicine
    {
        return Medicine::create([
            'name' => 'Test medicine',
            'category' => 'Test category',
        ]);
    }
}
