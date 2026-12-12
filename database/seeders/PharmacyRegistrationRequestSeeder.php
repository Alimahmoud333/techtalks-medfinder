<?php

namespace Database\Seeders;

use App\Models\PharmacyRegistrationRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class PharmacyRegistrationRequestSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@medfinder.test')->firstOrFail();
        $customers = User::where('role', User::ROLE_CUSTOMER)
            ->orderBy('email')
            ->get();

        $pending = PharmacyRegistrationRequest::firstOrNew([
            'user_id' => $customers[2]->id,
            'pharmacy_name' => 'Pending Demo Pharmacy',
        ]);

        $pending->address = 'Main Street';
        $pending->city = 'Sidon';
        $pending->area = 'Center';
        $pending->phone_number = '+961 7 000201';
        $pending->license_document = 'pharmacy-licenses/pending-demo.pdf';
        $pending->status = PharmacyRegistrationRequest::STATUS_PENDING;
        $pending->reviewed_by = null;
        $pending->reviewed_at = null;
        $pending->rejection_reason = null;
        $pending->pharmacy_id = null;
        $pending->save();

        $rejected = PharmacyRegistrationRequest::firstOrNew([
            'user_id' => $customers[3]->id,
            'pharmacy_name' => 'Rejected Demo Pharmacy',
        ]);

        $rejected->address = 'Market Street';
        $rejected->city = 'Tyre';
        $rejected->area = 'Center';
        $rejected->phone_number = '+961 7 000202';
        $rejected->license_document = 'pharmacy-licenses/rejected-demo.pdf';
        $rejected->status = PharmacyRegistrationRequest::STATUS_REJECTED;
        $rejected->reviewed_by = $admin->id;
        $rejected->reviewed_at = now();
        $rejected->rejection_reason = 'The submitted license document could not be verified.';
        $rejected->pharmacy_id = null;
        $rejected->save();
    }
}