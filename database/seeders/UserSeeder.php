<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's sample users.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'MedFinder Admin',
                'email' => 'admin@medfinder.test',
                'phone_number' => '+961 1 000001',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Sample Customer',
                'email' => 'customer@medfinder.test',
                'phone_number' => '+961 1 000002',
                'role' => User::ROLE_CUSTOMER,
            ],
            [
                'name' => 'Beirut Pharmacy Owner',
                'email' => 'beirut.owner@medfinder.test',
                'phone_number' => '+961 1 000003',
                'role' => User::ROLE_PHARMACY_OWNER,
            ],
            [
                'name' => 'Tripoli Pharmacy Owner',
                'email' => 'tripoli.owner@medfinder.test',
                'phone_number' => '+961 1 000004',
                'role' => User::ROLE_PHARMACY_OWNER,
            ],
        ];

        foreach ($users as $attributes) {
            User::updateOrCreate(
                ['email' => $attributes['email']],
                [
                    ...$attributes,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
