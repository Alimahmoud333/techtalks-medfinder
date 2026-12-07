<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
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
}
