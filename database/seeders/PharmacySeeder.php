<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;

class PharmacySeeder extends Seeder
{
    /**
     * Seed pharmacies and their inventory from the shared medicine catalog.
     */
    public function run(): void
    {
        $paracetamol = Medicine::where('name', 'Paracetamol')->firstOrFail();
        $ibuprofen = Medicine::where('name', 'Ibuprofen')->firstOrFail();
        $amoxicillin = Medicine::where('name', 'Amoxicillin')->firstOrFail();
        $cetirizine = Medicine::where('name', 'Cetirizine')->firstOrFail();

        $pharmacies = [
            [
                'name' => 'Beirut Community Pharmacy',
                'owner_email' => 'beirut.owner@medfinder.test',
                'address' => 'Hamra Street',
                'city' => 'Beirut',
                'area' => 'Hamra',
                'phone_number' => '+961 1 000101',
                'inventory' => [
                    $paracetamol->id => ['stock_quantity' => 80],
                    $ibuprofen->id => ['stock_quantity' => 45],
                    $amoxicillin->id => ['stock_quantity' => 20],
                ],
            ],
            [
                'name' => 'Tripoli Central Pharmacy',
                'owner_email' => 'tripoli.owner@medfinder.test',
                'address' => 'Riad El Solh Street',
                'city' => 'Tripoli',
                'area' => 'Central District',
                'phone_number' => '+961 6 000102',
                'inventory' => [
                    $paracetamol->id => ['stock_quantity' => 60],
                    $ibuprofen->id => ['stock_quantity' => 25],
                    $cetirizine->id => ['stock_quantity' => 35],
                ],
            ],
        ];

        foreach ($pharmacies as $attributes) {
            $owner = User::where('email', $attributes['owner_email'])->firstOrFail();
            $inventory = $attributes['inventory'];
            unset($attributes['owner_email'], $attributes['inventory']);

            $pharmacy = Pharmacy::updateOrCreate(
                ['name' => $attributes['name']],
                [
                    ...$attributes,
                    'owner_id' => $owner->id,
                    'status' => Pharmacy::STATUS_APPROVED,
                ],
            );

            $pharmacy->medicines()->syncWithoutDetaching($inventory);
        }
    }
}
