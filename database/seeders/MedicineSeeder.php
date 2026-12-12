<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $medicines = [
            ['Paracetamol', 'Pain reliever and fever reducer.', 'Pain relief', 'MedPharm', '500 mg'],
            ['Ibuprofen', 'Anti-inflammatory pain reliever.', 'Pain relief', 'HealthPlus', '200 mg'],
            ['Amoxicillin', 'Antibiotic medicine.', 'Antibiotics', 'MedPharm', '500 mg'],
            ['Cetirizine', 'Medicine for allergy symptoms.', 'Allergy relief', 'HealthPlus', '10 mg'],
            ['Vitamin C', 'Vitamin supplement.', 'Vitamins', 'WellCare', '1000 mg'],
            ['Vitamin D3', 'Vitamin D supplement.', 'Vitamins', 'WellCare', '1000 IU'],
            ['Omeprazole', 'Medicine for stomach acid.', 'Digestive health', 'MedPharm', '20 mg'],
            ['Aspirin', 'Pain relief medicine.', 'Pain relief', 'HealthPlus', '100 mg'],
            ['Loratadine', 'Antihistamine for allergies.', 'Allergy relief', 'WellCare', '10 mg'],
            ['Azithromycin', 'Antibiotic medicine.', 'Antibiotics', 'MedPharm', '500 mg'],
            ['Metformin', 'Medicine for blood sugar management.', 'Diabetes care', 'HealthPlus', '500 mg'],
            ['Loperamide', 'Medicine for diarrhea.', 'Digestive health', 'WellCare', '2 mg'],
            ['Folic Acid', 'Folic acid supplement.', 'Vitamins', 'MedPharm', '5 mg'],
            ['Zinc Tablets', 'Zinc supplement.', 'Vitamins', 'HealthPlus', '25 mg'],
            ['Cough Syrup', 'Syrup for cough symptoms.', 'Cold and flu', 'WellCare', '100 ml'],
            ['Salbutamol', 'Medicine for breathing conditions.', 'Respiratory care', 'MedPharm', '2 mg'],
            ['Diclofenac', 'Anti-inflammatory medicine.', 'Pain relief', 'HealthPlus', '50 mg'],
            ['Calcium Tablets', 'Calcium supplement.', 'Vitamins', 'WellCare', '500 mg'],
            ['Lansoprazole', 'Medicine for stomach acid.', 'Digestive health', 'MedPharm', '30 mg'],
            ['Multivitamin', 'Daily vitamin supplement.', 'Vitamins', 'HealthPlus', '1 tablet'],
            ['Clarithromycin', 'Antibiotic medicine.', 'Antibiotics', 'WellCare', '500 mg'],
            ['Fexofenadine', 'Antihistamine medicine.', 'Allergy relief', 'MedPharm', '120 mg'],
            ['Naproxen', 'Anti-inflammatory pain reliever.', 'Pain relief', 'HealthPlus', '250 mg'],
            ['Oral Rehydration Salts', 'Oral rehydration preparation.', 'Digestive health', 'WellCare', '1 sachet'],
            ['Guaifenesin', 'Medicine used in cough preparations.', 'Cold and flu', 'MedPharm', '100 mg'],
            ['Dextromethorphan', 'Cough suppressant ingredient.', 'Cold and flu', 'HealthPlus', '15 mg'],
            ['Vitamin B12', 'Vitamin B12 supplement.', 'Vitamins', 'WellCare', '1000 mcg'],
            ['Mebendazole', 'Antiparasitic medicine.', 'Other', 'MedPharm', '100 mg'],
            ['Hydrocortisone Cream', 'Topical corticosteroid cream.', 'Skin care', 'HealthPlus', '1%'],
            ['Artificial Tears', 'Lubricating eye drops.', 'Eye care', 'WellCare', '10 ml'],
        ];

        foreach ($medicines as [$name, $description, $category, $manufacturer, $dosage]) {
            Medicine::updateOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'category' => $category,
                    'manufacturer' => $manufacturer,
                    'dosage' => $dosage,
                ]
            );
        }
    }
}