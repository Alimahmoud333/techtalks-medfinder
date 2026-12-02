<?php

namespace App\Http\Requests\Pharmacy;

use App\Models\PharmacyRegistrationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePharmacyRegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * The route already carries 'auth:sanctum' and 'role:customer', so the
     * role check lives there rather than being duplicated here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The phone_number limit matches the column width (string 20), so an
     * over-long value fails validation instead of being truncated by MySQL.
     *
     * license_document is a 'file', not an 'image': a pharmacy licence is
     * usually a scanned PDF.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'pharmacy_name' => [
                'required',
                'string',
                'max:255',
            ],

            'address' => [
                'required',
                'string',
                'max:255',
            ],

            'city' => [
                'required',
                'string',
                'max:255',
            ],

            'area' => [
                'required',
                'string',
                'max:255',
            ],

            'phone_number' => [
                'required',
                'string',
                'max:20',
            ],

            'license_document' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:4096',
            ],
        ];
    }

    /**
     * Additional validation run after the rules above pass.
     *
     * A customer may only have one request awaiting review at a time.
     * Without this, one person can fill the admin queue with duplicates.
     * The query is covered by the ['user_id', 'status'] index.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $alreadyPending = PharmacyRegistrationRequest::query()
                    ->where('user_id', $this->user()->id)
                    ->pending()
                    ->exists();

                if ($alreadyPending) {
                    $validator->errors()->add(
                        'pharmacy_name',
                        'You already have a registration request awaiting review.'
                    );
                }
            },
        ];
    }
}
