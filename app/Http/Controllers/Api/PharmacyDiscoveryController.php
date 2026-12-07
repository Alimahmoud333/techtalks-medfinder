<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use Illuminate\Http\Request;

class PharmacyDiscoveryController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $pharmacies = Pharmacy::approved()
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($validated['city'] ?? null, function ($query, $city) {
                $query->where('city', $city);
            })
            ->select([
                'id',
                'name',
                'address',
                'city',
                'area',
                'phone_number',
            ])
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Pharmacies retrieved successfully.',
            'data' => $pharmacies,
        ]);
    }

    public function show(int $id)
    {
        $pharmacy = Pharmacy::approved()
            ->select([
                'id',
                'name',
                'address',
                'city',
                'area',
                'phone_number',
            ])
            ->find($id);

        if (!$pharmacy) {
            return response()->json([
                'success' => false,
                'message' => 'Pharmacy not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pharmacy details retrieved successfully.',
            'data' => $pharmacy,
        ]);
    }
}


?>