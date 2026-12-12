<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use Illuminate\Database\Seeder;

class PharmacyMedicineSeeder extends Seeder
{
    public function run(): void
    {
        $inventory = [
            ['Beirut Community Pharmacy', 'Paracetamol', 80, 2],
            ['Beirut Community Pharmacy', 'Ibuprofen', 45, 48],
            ['Beirut Community Pharmacy', 'Amoxicillin', 20, 5],
            ['Beirut Community Pharmacy', 'Cetirizine', 35, 72],
            ['Beirut Community Pharmacy', 'Vitamin C', 60, 3],
            ['Beirut Community Pharmacy', 'Omeprazole', 25, 50],

            ['Sidon Central Pharmacy', 'Paracetamol', 60, 4],
            ['Sidon Central Pharmacy', 'Ibuprofen', 25, 36],
            ['Sidon Central Pharmacy', 'Vitamin D3', 40, 2],
            ['Sidon Central Pharmacy', 'Aspirin', 30, 60],
            ['Sidon Central Pharmacy', 'Loratadine', 15, 6],
            ['Sidon Central Pharmacy', 'Azithromycin', 18, 48],

            ['Tyre Health Pharmacy', 'Paracetamol', 50, 72],
            ['Tyre Health Pharmacy', 'Amoxicillin', 22, 3],
            ['Tyre Health Pharmacy', 'Vitamin C', 35, 4],
            ['Tyre Health Pharmacy', 'Metformin', 40, 48],
            ['Tyre Health Pharmacy', 'Diclofenac', 28, 2],
            ['Tyre Health Pharmacy', 'Calcium Tablets', 32, 60],
        ];

        foreach ($inventory as [$pharmacyName, $medicineName, $quantity, $hoursAgo]) {
            $pharmacy = Pharmacy::where('name', $pharmacyName)->firstOrFail();
            $medicine = Medicine::where('name', $medicineName)->firstOrFail();

            PharmacyMedicine::updateOrCreate(
                [
                    'pharmacy_id' => $pharmacy->id,
                    'medicine_id' => $medicine->id,
                ],
                [
                    'stock_quantity' => $quantity,
                    'last_updated_at' => now()->subHours($hoursAgo),
                ]
            );
        }
    }
}