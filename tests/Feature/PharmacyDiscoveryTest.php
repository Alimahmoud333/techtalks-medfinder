
<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_approved_pharmacies(): void
    {
        $approved = Pharmacy::factory()->create();
        Pharmacy::factory()->suspended()->create();

        $response = $this->getJson('/api/pharmacies');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonFragment([
                'id' => $approved->id,
                'name' => $approved->name,
            ]);
    }

    public function test_it_displays_an_approved_pharmacy(): void
    {
        $pharmacy = Pharmacy::factory()->create();

        $this->getJson("/api/pharmacies/{$pharmacy->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $pharmacy->id);
    }

    public function test_it_returns_404_for_unavailable_pharmacy(): void
    {
        $this->getJson('/api/pharmacies/999999')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_it_does_not_display_suspended_pharmacy_details(): void
    {
        $pharmacy = Pharmacy::factory()->suspended()->create();

        $this->getJson("/api/pharmacies/{$pharmacy->id}")
            ->assertNotFound();
    }

    public function test_it_searches_pharmacies_by_name(): void
    {
        $matching = Pharmacy::factory()->create([
            'name' => 'Health Care Pharmacy',
        ]);

        Pharmacy::factory()->create([
            'name' => 'Green Pharmacy',
        ]);

        $this->getJson('/api/pharmacies?search=Health')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonFragment([
                'id' => $matching->id,
            ]);
    }

    public function test_it_filters_pharmacies_by_city(): void
    {
        $matching = Pharmacy::factory()->create([
            'city' => 'Beirut',
        ]);

        Pharmacy::factory()->create([
            'city' => 'Tripoli',
        ]);

        $this->getJson('/api/pharmacies?city=Beirut')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonFragment([
                'id' => $matching->id,
            ]);
    }

    public function test_search_and_city_filter_work_together(): void
    {
        $matching = Pharmacy::factory()->create([
            'name' => 'Health Pharmacy',
            'city' => 'Beirut',
        ]);

        Pharmacy::factory()->create([
            'name' => 'Health Pharmacy',
            'city' => 'Tripoli',
        ]);

        Pharmacy::factory()->create([
            'name' => 'Green Pharmacy',
            'city' => 'Beirut',
        ]);

        $this->getJson('/api/pharmacies?search=Health&city=Beirut')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonFragment([
                'id' => $matching->id,
            ]);
    }

    public function test_it_paginates_pharmacy_results(): void
    {
        Pharmacy::factory()->count(12)->create();

        $this->getJson('/api/pharmacies?per_page=5')
            ->assertOk()
            ->assertJsonPath('data.per_page', 5)
            ->assertJsonPath('data.total', 12)
            ->assertJsonCount(5, 'data.data');
    }

    public function test_it_validates_pagination_input(): void
    {
        $this->getJson('/api/pharmacies?per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }
}
