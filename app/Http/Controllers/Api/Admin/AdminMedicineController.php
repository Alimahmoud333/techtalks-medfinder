<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminMedicineController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $medicines = Medicine::query()
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('manufacturer', 'like', "%{$search}%");
                });
            })
            ->when($validated['category'] ?? null, function ($query, $category) {
                $query->where('category', $category);
            })
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'success' => true,
            'message' => 'Medicines retrieved successfully.',
            'data' => $medicines,
        ]);
    }

    public function show(string $id)
    {
        $medicine = Medicine::findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Medicine details retrieved successfully.',
            'data' => $medicine,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'dosage' => ['nullable', 'string', 'max:255'],
        ]);

        $medicine = Medicine::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Medicine created successfully.',
            'data' => $medicine,
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        $medicine = Medicine::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
            'manufacturer' => ['sometimes', 'nullable', 'string', 'max:255'],
            'dosage' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $medicine->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Medicine updated successfully.',
            'data' => $medicine->fresh(),
        ]);
    }

    public function destroy(string $id)
    {
        $result = DB::transaction(function () use ($id) {
            $medicine = Medicine::lockForUpdate()->findOrFail($id);

            if ($medicine->pharmacyMedicines()->exists()) {
                return 'pharmacy_inventory';
            }

            if ($medicine->stockInquiries()->exists()) {
                return 'stock_inquiries';
            }

            $medicine->delete();

            return 'deleted';
        });

        if ($result === 'pharmacy_inventory') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete this medicine because it is linked to pharmacy inventory.',
            ], 409);
        }

        if ($result === 'stock_inquiries') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete this medicine because it has stock inquiry records.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Medicine deleted successfully.',
        ]);
    }
}
