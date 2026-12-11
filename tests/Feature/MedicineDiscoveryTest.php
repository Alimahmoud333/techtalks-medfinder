<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Support\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_medicine_details(): void
    {
        $medicine = Medicine::create([
            'name' => 'Paracetamol',
            'description' => 'Pain reliever',
            'category' => 'Pain relief',
            'manufacturer' => 'MedPharm',
            'dosage' => '500 mg',
        ]);

        $this->getJson("/api/medicines/{$medicine->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $medicine->id)
            ->assertJsonPath('data.name', 'Paracetamol');
    }

    public function test_it_returns_404_for_unknown_medicine(): void
    {
        $this->getJson('/api/medicines/999999')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Medicine not found.');
    }

    public function test_it_only_includes_approved_stocking_pharmacies(): void
    {
        $medicine = Medicine::create([
            'name' => 'Amoxicillin',
            'category' => 'Antibiotics',
        ]);
        $approved = Pharmacy::factory()->create();
        $suspended = Pharmacy::factory()->suspended()->create();

        $approved->medicines()->attach($medicine->id, ['stock_quantity' => 10]);
        $suspended->medicines()->attach($medicine->id, ['stock_quantity' => 5]);

        $response = $this->getJson("/api/medicines/{$medicine->id}");

        $response->assertOk()
            ->assertJsonCount(1, 'data.pharmacies')
            ->assertJsonFragment(['id' => $approved->id]);
    }

    public function test_medicine_api_exposes_stock_freshness_status(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');

        $medicine = Medicine::create([
            'name' => 'Freshness medicine',
            'category' => 'Test',
        ]);
        $freshPharmacy = Pharmacy::factory()->create();
        $outdatedPharmacy = Pharmacy::factory()->create();

        $freshPharmacy->medicines()->attach($medicine->id, [
            'stock_quantity' => 8,
            'last_updated_at' => now()->subHours(23),
        ]);
        $outdatedPharmacy->medicines()->attach($medicine->id, [
            'stock_quantity' => 4,
            'last_updated_at' => now()->subHours(25),
        ]);

        $this->getJson("/api/medicines/{$medicine->id}")
            ->assertOk()
            ->assertJsonFragment([
                'stock_quantity' => 8,
                'is_outdated' => false,
            ])
            ->assertJsonFragment([
                'stock_quantity' => 4,
                'is_outdated' => true,
            ]);
    }
}
