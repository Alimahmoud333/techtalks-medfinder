<?php

namespace App\Http\Middleware;

use App\Models\Pharmacy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resource ownership authorization for pharmacy-scoped routes.
 *
 * - A pharmacy owner may only reach pharmacies they own (pharmacies.owner_id).
 * - A pharmacy staff member may only reach their own pharmacy (users.pharmacy_id).
 * - Everyone else (customers, admins) is denied here; admins use admin routes.
 *
 * Usage (the route must have a {pharmacy} parameter):
 *   Route::middleware(['auth:sanctum', 'role:pharmacy_owner,pharmacy_staff', 'pharmacy.access'])
 *       ->get('/pharmacies/{pharmacy}/inquiries', ...);
 *
 * A different parameter name can be given: 'pharmacy.access:shop'.
 */
class EnsureUserCanAccessPharmacy
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $parameter = 'pharmacy'): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $pharmacy = $request->route($parameter);

        // Works whether or not route model binding already ran.
        if (! $pharmacy instanceof Pharmacy) {
            $pharmacy = $pharmacy === null ? null : Pharmacy::find($pharmacy);
        }

        if (! $pharmacy) {
            return response()->json([
                'success' => false,
                'message' => 'Pharmacy not found.',
            ], 404);
        }

        if (! $user->canAccessPharmacy($pharmacy)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to access this pharmacy.',
            ], 403);
        }

        return $next($request);
    }
}
