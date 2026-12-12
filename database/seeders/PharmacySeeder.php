<?php

namespace Database\Seeders;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;

class PharmacySeeder extends Seeder
{
    public function run(): void
    {
        $pharmacies = [
            [
                'name' => 'Beirut Community Pharmacy',
                'owner_email' => 'beirut.owner@medfinder.test',
                'address' => 'Hamra Street',
                'city' => 'Beirut',
                'area' => 'Hamra',
                'phone_number' => '+961 1 000101',
            ],
            [
                'name' => 'Sidon Central Pharmacy',
                'owner_email' => 'sidon.owner@medfinder.test',
                'address' => 'Riad El Solh Street',
                'city' => 'Sidon',
                'area' => 'Center',
                'phone_number' => '+961 7 000102',
            ],
            [
                'name' => 'Tyre Health Pharmacy',
                'owner_email' => 'tyre.owner@medfinder.test',
                'address' => 'Main Street',
                'city' => 'Tyre',
                'area' => 'Center',
                'phone_number' => '+961 7 000103',
            ],
        ];

        foreach ($pharmacies as $attributes) {
            $owner = User::where('email', $attributes['owner_email'])
                ->firstOrFail();

            unset($attributes['owner_email']);

            Pharmacy::updateOrCreate(
                ['name' => $attributes['name']],
                [
                    ...$attributes,
                    'owner_id' => $owner->id,
                    'status' => Pharmacy::STATUS_APPROVED,
                ]
            );
        }
    }
}