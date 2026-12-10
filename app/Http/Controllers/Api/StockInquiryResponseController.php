<?php

namespace App\Http\Controllers\Api\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\StockInquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockInquiryResponseController extends Controller
{
    /**
     * List pending inquiries belonging to the authenticated
     * pharmacy owner's pharmacies.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $inquiries = StockInquiry::query()
            ->where('status', StockInquiry::STATUS_PENDING)
            ->whereHas('pharmacy', function ($query) use ($request) {
                $query->where('owner_id', $request->user()->id);
            })
            ->with([
                'pharmacy:id,name,city,area',
                'medicine:id,name,category,dosage',
                'customer:id,name,email,phone_number',
            ])
            ->latest()
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Pending stock inquiries retrieved successfully.',
            'data' => $inquiries,
        ]);
    }

    /**
     * Respond to a stock inquiry.
     */
    public function respond(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    StockInquiry::STATUS_CONFIRMED_AVAILABLE,
                    StockInquiry::STATUS_OUT_OF_STOCK,
                    StockInquiry::STATUS_UNABLE_TO_CONFIRM,
                ]),
            ],
            'response_message' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $result = DB::transaction(function () use ($request, $id, $validated) {
            $inquiry = StockInquiry::query()
                ->whereHas('pharmacy', function ($query) use ($request) {
                    $query->where('owner_id', $request->user()->id);
                })
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (! $inquiry) {
                return ['error' => 'not_found'];
            }

            if ($inquiry->status !== StockInquiry::STATUS_PENDING) {
                return ['error' => 'already_answered'];
            }

            $inquiry->status = $validated['status'];
            $inquiry->response_message = $validated['response_message'] ?? null;
            $inquiry->responded_by = $request->user()->id;
            $inquiry->responded_at = now();
            $inquiry->save();

            $inquiry->load([
                'pharmacy:id,name,city,area',
                'medicine:id,name,category,dosage',
                'customer:id,name,email,phone_number',
                'responder:id,name',
            ]);

            return ['inquiry' => $inquiry];
        });

        if (isset($result['error'])) {
            if ($result['error'] === 'not_found') {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock inquiry not found.',
                ], 404);
            }

            return response()->json([
                'success' => false,
                'message' => 'This stock inquiry has already been answered.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Stock inquiry response submitted successfully.',
            'data' => $result['inquiry'],
        ]);
    }
}
