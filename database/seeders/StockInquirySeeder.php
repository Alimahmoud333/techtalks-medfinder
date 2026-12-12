<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockInquiry;
use App\Models\User;
use Illuminate\Database\Seeder;

class StockInquirySeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', User::ROLE_CUSTOMER)
            ->orderBy('email')
            ->get();

        $pharmacies = Pharmacy::where('status', Pharmacy::STATUS_APPROVED)
            ->orderBy('id')
            ->get();

        $medicines = Medicine::orderBy('id')->get();

        if ($customers->count() < 4 || $pharmacies->count() < 3 || $medicines->count() < 20) {
            throw new \RuntimeException(
                'Seed users, pharmacies, and at least 20 medicines before stock inquiries.'
            );
        }

        $statuses = [
            StockInquiry::STATUS_PENDING,
            StockInquiry::STATUS_PENDING,
            StockInquiry::STATUS_PENDING,
            StockInquiry::STATUS_PENDING,
            StockInquiry::STATUS_PENDING,

            StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            StockInquiry::STATUS_CONFIRMED_AVAILABLE,
            StockInquiry::STATUS_CONFIRMED_AVAILABLE,

            StockInquiry::STATUS_OUT_OF_STOCK,
            StockInquiry::STATUS_OUT_OF_STOCK,
            StockInquiry::STATUS_OUT_OF_STOCK,
            StockInquiry::STATUS_OUT_OF_STOCK,
            StockInquiry::STATUS_OUT_OF_STOCK,

            StockInquiry::STATUS_UNABLE_TO_CONFIRM,
            StockInquiry::STATUS_UNABLE_TO_CONFIRM,
            StockInquiry::STATUS_UNABLE_TO_CONFIRM,
            StockInquiry::STATUS_UNABLE_TO_CONFIRM,
            StockInquiry::STATUS_UNABLE_TO_CONFIRM,
        ];

        foreach ($statuses as $index => $status) {
            $customer = $customers[$index % $customers->count()];
            $pharmacy = $pharmacies[$index % $pharmacies->count()];
            $medicine = $medicines[$index];

            $inquiry = StockInquiry::firstOrNew([
                'user_id' => $customer->id,
                'pharmacy_id' => $pharmacy->id,
                'medicine_id' => $medicine->id,
            ]);

            $inquiry->status = $status;

            if ($status === StockInquiry::STATUS_PENDING) {
                $inquiry->response_message = null;
                $inquiry->responded_by = null;
                $inquiry->responded_at = null;
            } else {
                $inquiry->response_message = match ($status) {
                    StockInquiry::STATUS_CONFIRMED_AVAILABLE =>
                        'The medicine is currently available in our pharmacy.',
                    StockInquiry::STATUS_OUT_OF_STOCK =>
                        'Unfortunately, this medicine is currently out of stock.',
                    default =>
                        'We cannot confirm the current stock status at this time.',
                };

                $inquiry->responded_by = $pharmacy->owner_id;
                $inquiry->responded_at = now()->subHours($index + 1);
            }

            $inquiry->save();
        }
    }
}