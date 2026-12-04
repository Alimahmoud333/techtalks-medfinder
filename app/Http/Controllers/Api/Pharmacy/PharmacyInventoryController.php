<?php

namespace App\Http\Controllers\Api\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\UpdatePharmacyMedicineStockRequest;
use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class PharmacyInventoryController extends Controller
{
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
