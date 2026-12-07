<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_users_pharmacies_and_unique_inventory_records_idempotently(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(4, User::count());
        $this->assertSame(2, Pharmacy::count());
        $this->assertSame(4, Medicine::count());
        $this->assertSame(6, PharmacyMedicine::count());

        $inventoryPairs = PharmacyMedicine::query()
            ->get(['pharmacy_id', 'medicine_id'])
            ->map(fn (PharmacyMedicine $inventory) => "{$inventory->pharmacy_id}:{$inventory->medicine_id}")
            ->unique();

        $this->assertSame(6, $inventoryPairs->count());

        $this->assertSame(
            2,
            Medicine::where('name', 'Paracetamol')->firstOrFail()->pharmacies()->count(),
        );

        $this->getJson('/api/medicines')
            ->assertOk()
            ->assertJsonPath('data.total', 4)
            ->assertJsonFragment(['name' => 'Beirut Community Pharmacy'])
            ->assertJsonFragment(['stock_quantity' => 80]);
    }
}
