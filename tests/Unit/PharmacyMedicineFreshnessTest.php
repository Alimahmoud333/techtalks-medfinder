<?php

namespace Tests\Unit;

use App\Models\PharmacyMedicine;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PharmacyMedicineFreshnessTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_stock_updated_two_hours_ago_is_fresh(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');
        $inventory = $this->inventoryUpdatedHoursAgo(2);

        $this->assertFalse($inventory->isOutdated());
    }

    public function test_stock_updated_twenty_three_hours_ago_is_fresh(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');
        $inventory = $this->inventoryUpdatedHoursAgo(23);

        $this->assertFalse($inventory->isOutdated());
    }

    public function test_stock_updated_twenty_five_hours_ago_is_outdated(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');
        $inventory = $this->inventoryUpdatedHoursAgo(25);

        $this->assertTrue($inventory->isOutdated());
    }

    public function test_stock_updated_forty_eight_hours_ago_is_outdated(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');
        $inventory = $this->inventoryUpdatedHoursAgo(48);

        $this->assertTrue($inventory->isOutdated());
    }

    public function test_custom_twelve_hour_threshold_marks_thirteen_hour_stock_outdated(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');
        config()->set('stock.freshness_hours', 12);
        $inventory = $this->inventoryUpdatedHoursAgo(13);

        $this->assertTrue($inventory->isOutdated());
    }

    public function test_default_freshness_threshold_is_twenty_four_hours(): void
    {
        $this->assertSame(24, config('stock.freshness_hours'));
    }

    public function test_null_last_updated_at_is_outdated(): void
    {
        $inventory = new PharmacyMedicine();
        $inventory->last_updated_at = null;

        $this->assertTrue($inventory->isOutdated());
    }

    private function inventoryUpdatedHoursAgo(int $hours): PharmacyMedicine
    {
        $inventory = new PharmacyMedicine();
        $inventory->last_updated_at = now()->subHours($hours);

        return $inventory;
    }
}
