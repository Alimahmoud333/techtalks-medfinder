<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockInquiry\StoreStockInquiryRequest;
use App\Models\StockInquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer-facing side of the stock inquiry workflow.
 *
 * Every query here is scoped to the authenticated user, so one customer can
 * never read another customer's inquiry.
 *
 * Answering an inquiry is a separate, pharmacy-facing endpoint: this
 * controller only ever reads 'status', 'response_message', 'responded_by' and
 * 'responded_at'.
 */
class StockInquiryController extends Controller
{
    /**
     * The relations and columns returned alongside an inquiry.
     *
     * @var list<string>
     */
    private const RELATIONS = [
        'pharmacy:id,name,city,area',
        'medicine:id,name,category,dosage',
    ];

    /**
     * Submit a new stock inquiry.
     */
    public function store(StoreStockInquiryRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $validated['user_id'] = $request->user()->id;

        // 'status' is not fillable, so it comes from the model's default
        // ('pending') and cannot be set from the request payload. Only the
        // responding pharmacy may move an inquiry off 'pending'.
        $inquiry = StockInquiry::create($validated);

        $inquiry->load(self::RELATIONS);

        return response()->json([
            'success' => true,
            'message' => 'Stock inquiry submitted successfully.',
            'data' => $inquiry,
        ], 201);
    }

    /**
     * List the authenticated customer's own inquiries, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // Scoping by user_id is what keeps one customer's inquiries private.
        // The ['user_id', 'created_at'] index covers this query.
        $inquiries = StockInquiry::query()
            ->where('user_id', $request->user()->id)
            ->with(self::RELATIONS)
            ->latest()
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Stock inquiries retrieved successfully.',
            'data' => $inquiries,
        ]);
    }

    /**
     * Show one of the authenticated customer's own inquiries.
     *
     * Scoping the lookup by user_id means another customer's inquiry returns
     * 404 rather than 403 — the response does not reveal that it exists.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $inquiry = StockInquiry::query()
            ->where('user_id', $request->user()->id)
            ->with(self::RELATIONS)
            ->find($id);

        if (! $inquiry) {
            return response()->json([
                'success' => false,
                'message' => 'Stock inquiry not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Stock inquiry retrieved successfully.',
            'data' => $inquiry,
        ]);
    }
}
