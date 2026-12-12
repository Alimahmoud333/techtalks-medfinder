<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            MedicineSeeder::class,
            PharmacySeeder::class,
            PharmacyMedicineSeeder::class,
            StockInquirySeeder::class,
            PharmacyRegistrationRequestSeeder::class,
        ]);
    }
}