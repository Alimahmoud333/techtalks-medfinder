<?php

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;

class StorePharmacyMedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'medicine_id' => [
                'required',
                'integer',
                'exists:medicines,id',
            ],
            'stock_quantity' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],
        ];
    }
}
