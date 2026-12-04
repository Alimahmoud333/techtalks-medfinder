<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use Illuminate\Http\Request;

class MedicineDiscoveryController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $medicines = Medicine::query()
            ->with([
                'pharmacies' => function ($query) {
                    $query->approved()->select([
                        'pharmacies.id',
                        'pharmacies.name',
                        'pharmacies.city',
                        'pharmacies.area',
                    ]);
                },
            ])
            ->when($validated['name'] ?? null, function ($query, $name) {
                $query->where('name', 'like', "%{$name}%");
            })
            ->when($validated['category'] ?? null, function ($query, $category) {
                $query->where('category', $category);
            })
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Medicines retrieved successfully.',
            'data' => $medicines,
        ]);
    }

    public function show(int $id)
    {
        $medicine = Medicine::query()
            ->with([
                'pharmacies' => function ($query) {
                    $query->approved()->select([
                        'pharmacies.id',
                        'pharmacies.name',
                        'pharmacies.address',
                        'pharmacies.city',
                        'pharmacies.area',
                        'pharmacies.phone_number',
                    ]);
                },
            ])
            ->find($id);

        if (! $medicine) {
            return response()->json([
                'success' => false,
                'message' => 'Medicine not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Medicine details retrieved successfully.',
            'data' => $medicine,
        ]);
    }
}
