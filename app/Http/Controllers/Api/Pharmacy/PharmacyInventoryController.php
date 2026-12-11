<?php

namespace App\Http\Controllers\Api\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\StorePharmacyMedicineRequest;
use App\Http\Requests\Pharmacy\UpdatePharmacyMedicineStockRequest;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PharmacyInventoryController extends Controller
{
    /**
     * List inventory across the authenticated owner's pharmacies.
     */
    public function index(Request $request): JsonResponse
    {
        $inventory = $request->user()
            ->pharmacies()
            ->with('pharmacyMedicines.medicine')
            ->get()
            ->flatMap(function (Pharmacy $pharmacy) {
                return $pharmacy->pharmacyMedicines->map(
                    fn (PharmacyMedicine $record) => [
                        'pharmacy_id' => $pharmacy->id,
                        'pharmacy_name' => $pharmacy->name,
                        'medicine_id' => $record->medicine_id,
                        'medicine' => [
                            'id' => $record->medicine->id,
                            'name' => $record->medicine->name,
                            'category' => $record->medicine->category,
                        ],
                        'stock_quantity' => $record->stock_quantity,
                        'last_updated_at' => $record->last_updated_at,
                        'is_outdated' => $record->is_outdated,
                    ]
                );
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $inventory,
        ]);
    }

    /**
     * Add an existing medicine to this pharmacy's inventory.
     */
    public function store(
        StorePharmacyMedicineRequest $request,
        Pharmacy $pharmacy
    ): JsonResponse {
        Gate::authorize('updateStock', $pharmacy);

        $validated = $request->validated();
        $medicine = Medicine::findOrFail($validated['medicine_id']);
        $inventory = $pharmacy->pharmacyMedicines()->firstOrCreate(
            ['medicine_id' => $medicine->id],
            [
                'stock_quantity' => $validated['stock_quantity'],
                'last_updated_at' => now(),
            ]
        );

        if (! $inventory->wasRecentlyCreated) {
            return response()->json([
                'success' => false,
                'message' => 'This medicine is already in the pharmacy inventory.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Medicine added to pharmacy inventory successfully.',
            'data' => [
                'id' => $inventory->id,
                'medicine' => $medicine->only([
                    'id',
                    'name',
                    'description',
                    'category',
                    'manufacturer',
                    'dosage',
                ]),
                'pharmacy' => $pharmacy->only([
                    'id',
                    'name',
                    'address',
                    'city',
                    'area',
                    'phone_number',
                    'status',
                ]),
                'stock_quantity' => $inventory->stock_quantity,
                'last_updated_at' => $inventory->last_updated_at,
                'is_outdated' => $inventory->is_outdated,
            ],
        ], 201);
    }

    /**
     * Update the stock quantity for a medicine already stocked by this pharmacy.
     */
    public function updateStock(
        UpdatePharmacyMedicineStockRequest $request,
        Pharmacy $pharmacy,
        Medicine $medicine
    ): JsonResponse {
        Gate::authorize('updateStock', $pharmacy);

        $inventory = $pharmacy->pharmacyMedicines()
            ->where('medicine_id', $medicine->id)
            ->firstOrFail();

        $inventory->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Medicine stock updated successfully.',
            'data' => $inventory->fresh(),
        ]);
    }
}
