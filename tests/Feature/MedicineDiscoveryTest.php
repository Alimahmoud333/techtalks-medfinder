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

    public function test_it_lists_medicines_with_pagination(): void
    {
        Medicine::factory()->create(['name' => 'Charlie Tablets']);
        Medicine::factory()->create(['name' => 'Alpha Tablets']);
        Medicine::factory()->create(['name' => 'Bravo Tablets']);

        $this->getJson('/api/medicines?per_page=2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.per_page', 2)
            ->assertJsonCount(2, 'data.data')
            ->assertJsonPath('data.data.0.name', 'Alpha Tablets')
            ->assertJsonPath('data.data.1.name', 'Bravo Tablets');
    }

    public function test_the_list_response_has_the_expected_structure(): void
    {
        Medicine::factory()->create();

        $this->getJson('/api/medicines')
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'current_page',
                    'per_page',
                    'total',
                    'data' => [
                        '*' => ['id', 'name', 'category', 'dosage', 'pharmacies'],
                    ],
                ],
            ]);
    }

    public function test_it_searches_medicines_by_name(): void
    {
        Medicine::factory()->create(['name' => 'Paracetamol 500']);
        Medicine::factory()->create(['name' => 'Amoxicillin 250']);

        $this->getJson('/api/medicines?name=Paracetamol')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.name', 'Paracetamol 500');
    }

    public function test_it_filters_medicines_by_category(): void
    {
        Medicine::factory()->create(['name' => 'Ibuprofen', 'category' => 'Pain relief']);
        Medicine::factory()->create(['name' => 'Amoxicillin', 'category' => 'Antibiotics']);

        $this->getJson('/api/medicines?category=Antibiotics')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.name', 'Amoxicillin');
    }

    public function test_search_and_category_filter_work_together(): void
    {
        Medicine::factory()->create(['name' => 'Panadol', 'category' => 'Pain relief']);
        Medicine::factory()->create(['name' => 'Panadol Cold', 'category' => 'Cold and flu']);
        Medicine::factory()->create(['name' => 'Aspirin', 'category' => 'Pain relief']);

        $this->getJson('/api/medicines?name=Panadol&category=Pain relief')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.name', 'Panadol');
    }

    public function test_it_returns_an_empty_list_when_nothing_matches(): void
    {
        Medicine::factory()->create(['name' => 'Paracetamol']);

        $this->getJson('/api/medicines?name=NoSuchMedicine')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.data');
    }

    public function test_it_validates_the_pagination_input(): void
    {
        foreach ([0, 101] as $invalid) {
            $this->getJson("/api/medicines?per_page={$invalid}")
                ->assertUnprocessable()
                ->assertJsonValidationErrors('per_page');
        }
    }

    public function test_the_list_only_includes_approved_stocking_pharmacies(): void
    {
        $medicine = Medicine::factory()->create();
        $approved = Pharmacy::factory()->create();
        $suspended = Pharmacy::factory()->suspended()->create();

        $approved->medicines()->attach($medicine->id, ['stock_quantity' => 10]);
        $suspended->medicines()->attach($medicine->id, ['stock_quantity' => 5]);

        $this->getJson('/api/medicines')
            ->assertOk()
            ->assertJsonCount(1, 'data.data.0.pharmacies')
            ->assertJsonPath('data.data.0.pharmacies.0.id', $approved->id);
    }

    public function test_the_medicine_list_exposes_stock_freshness_status(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');

        $medicine = Medicine::factory()->create();
        $freshPharmacy = Pharmacy::factory()->create();
        $outdatedPharmacy = Pharmacy::factory()->create();

        $freshPharmacy->medicines()->attach($medicine->id, [
            'stock_quantity' => 11,
            'last_updated_at' => now()->subHours(2),
        ]);
        $outdatedPharmacy->medicines()->attach($medicine->id, [
            'stock_quantity' => 6,
            'last_updated_at' => now()->subHours(30),
        ]);

        $this->getJson('/api/medicines')
            ->assertOk()
            ->assertJsonFragment([
                'stock_quantity' => 11,
                'is_outdated' => false,
            ])
            ->assertJsonFragment([
                'stock_quantity' => 6,
                'is_outdated' => true,
            ]);
    }
}
