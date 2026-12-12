<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeders_create_the_required_data_idempotently(): void
    {
        $this->seed();
        $this->seed();

        // Users: 1 admin, 4 customers, 3 pharmacy owners.
        $this->assertDatabaseCount('users', 8);

        // Demo medicines.
        $this->assertDatabaseCount('medicines', 30);

        // Approved pharmacies.
        $this->assertDatabaseCount('pharmacies', 3);

        // Pharmacy inventory.
        $this->assertDatabaseCount('pharmacy_medicines', 18);

        // Stock inquiries.
        $this->assertDatabaseCount('stock_inquiries', 20);

        // Registration requests.
        $this->assertDatabaseCount('pharmacy_registration_requests', 2);

        // All three pharmacies must be approved.
        $this->assertSame(
            3,
            Pharmacy::where('status', Pharmacy::STATUS_APPROVED)->count()
        );

        // Inventory records must be unique per pharmacy and medicine.
        $inventoryPairs = PharmacyMedicine::query()
            ->get(['pharmacy_id', 'medicine_id'])
            ->map(fn (PharmacyMedicine $inventory) =>
                "{$inventory->pharmacy_id}:{$inventory->medicine_id}"
            )
            ->unique();

        $this->assertCount(18, $inventoryPairs);

        // Verify recent and outdated inventory records.
        $outdatedCount = PharmacyMedicine::where(
            'last_updated_at',
            '<',
            now()->subHours(24)
        )->count();

        $recentCount = PharmacyMedicine::where(
            'last_updated_at',
            '>=',
            now()->subHours(24)
        )->count();

        $this->assertSame(6, $outdatedCount);
        $this->assertSame(12, $recentCount);

        // Verify the inquiry status distribution.
        $this->assertSame(
            5,
            StockInquiry::where('status', StockInquiry::STATUS_PENDING)->count()
        );

        $this->assertSame(
            5,
            StockInquiry::where(
                'status',
                StockInquiry::STATUS_CONFIRMED_AVAILABLE
            )->count()
        );

        $this->assertSame(
            5,
            StockInquiry::where('status', StockInquiry::STATUS_OUT_OF_STOCK)->count()
        );

        $this->assertSame(
            5,
            StockInquiry::where(
                'status',
                StockInquiry::STATUS_UNABLE_TO_CONFIRM
            )->count()
        );

        // Answered inquiries must have response information.
        $this->assertSame(
            15,
            StockInquiry::whereNotNull('responded_by')
                ->whereNotNull('responded_at')
                ->count()
        );

        // Verify the public medicine discovery endpoint.
        $this->getJson('/api/medicines')
            ->assertOk()
            ->assertJsonPath('data.total', 30);
    }
}