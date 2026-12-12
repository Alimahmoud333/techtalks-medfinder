<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'MedFinder Admin',
                'email' => 'admin@medfinder.test',
                'phone_number' => '+961 7 000001',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Ali Customer',
                'email' => 'customer1@medfinder.test',
                'phone_number' => '+961 7 000002',
                'role' => User::ROLE_CUSTOMER,
            ],
            [
                'name' => 'Ahmad Customer',
                'email' => 'customer2@medfinder.test',
                'phone_number' => '+961 7 000003',
                'role' => User::ROLE_CUSTOMER,
            ],
            [
                'name' => 'Sara Customer',
                'email' => 'customer3@medfinder.test',
                'phone_number' => '+961 7 000004',
                'role' => User::ROLE_CUSTOMER,
            ],
            [
                'name' => 'Maya Customer',
                'email' => 'customer4@medfinder.test',
                'phone_number' => '+961 7 000005',
                'role' => User::ROLE_CUSTOMER,
            ],
            [
                'name' => 'Beirut Pharmacy Owner',
                'email' => 'beirut.owner@medfinder.test',
                'phone_number' => '+961 7 000006',
                'role' => User::ROLE_PHARMACY_OWNER,
            ],
            [
                'name' => 'Sidon Pharmacy Owner',
                'email' => 'sidon.owner@medfinder.test',
                'phone_number' => '+961 7 000007',
                'role' => User::ROLE_PHARMACY_OWNER,
            ],
            [
                'name' => 'Tyre Pharmacy Owner',
                'email' => 'tyre.owner@medfinder.test',
                'phone_number' => '+961 7 000008',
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
                ]
            );
        }
    }
}