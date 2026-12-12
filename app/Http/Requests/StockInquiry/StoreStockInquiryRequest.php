<?php

namespace App\Http\Requests\StockInquiry;

use App\Models\Pharmacy;
use App\Models\StockInquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStockInquiryRequest extends FormRequest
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
     * A customer may only ask a participating pharmacy, so pharmacy_id has to
     * exist AND be approved. A suspended pharmacy fails the same rule as one
     * that does not exist.
     *
     * Only the two selections are accepted. The response fields are not
     * fillable on the model, so there is nothing to validate for them here.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'pharmacy_id' => [
                'required',
                'integer',
                Rule::exists('pharmacies', 'id')
                    ->where('status', Pharmacy::STATUS_APPROVED),
            ],

            'medicine_id' => [
                'required',
                'integer',
                'exists:medicines,id',
            ],
        ];
    }

    /**
     * Additional validation run after the rules above.
     *
     * A customer may only have one unanswered inquiry per medicine per
     * pharmacy. Without this, repeated submissions would fill the pharmacy's
     * queue with the same question. Once the pharmacy has answered, the
     * customer is free to ask again.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // The rules above may already have failed, in which case the
                // ids are missing or invalid and this query is meaningless.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $alreadyPending = StockInquiry::query()
                    ->where('user_id', $this->user()->id)
                    ->where('pharmacy_id', $this->integer('pharmacy_id'))
                    ->where('medicine_id', $this->integer('medicine_id'))
                    ->where('status', StockInquiry::STATUS_PENDING)
                    ->exists();

                if ($alreadyPending) {
                    $validator->errors()->add(
                        'medicine_id',
                        'You already have a pending inquiry for this medicine at this pharmacy.'
                    );
                }
            },
        ];
    }
}
