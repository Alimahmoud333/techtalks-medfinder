<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    /**
     * Seed the shared medicine catalog.
     */
    public function run(): void
    {
        $medicines = [
            [
                'name' => 'Paracetamol',
                'description' => 'Pain reliever and fever reducer.',
                'category' => 'Pain relief',
                'manufacturer' => 'MedPharm',
                'dosage' => '500 mg',
            ],
            [
                'name' => 'Ibuprofen',
                'description' => 'Nonsteroidal anti-inflammatory medicine.',
                'category' => 'Pain relief',
                'manufacturer' => 'HealthPlus',
                'dosage' => '200 mg',
            ],
            [
                'name' => 'Amoxicillin',
                'description' => 'Prescription antibiotic.',
                'category' => 'Antibiotics',
                'manufacturer' => 'MedPharm',
                'dosage' => '500 mg',
            ],
            [
                'name' => 'Cetirizine',
                'description' => 'Antihistamine for allergy symptoms.',
                'category' => 'Allergy relief',
                'manufacturer' => 'HealthPlus',
                'dosage' => '10 mg',
            ],
        ];

        foreach ($medicines as $attributes) {
            Medicine::updateOrCreate(
                ['name' => $attributes['name']],
                $attributes,
            );
        }
    }
}
