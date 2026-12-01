<?php

namespace App\Http\Middleware;

use App\Models\Pharmacy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanAccessPharmacy
{
    /**
     * Check whether the authenticated pharmacy owner owns
     * the pharmacy included in the route.
     *
     * Usage:
     * ->middleware([
     *     'auth:sanctum',
     *     'role:pharmacy_owner',
     *     'pharmacy.access'
     * ])
     */
    public function handle(
        Request $request,
        Closure $next,
        string $parameter = 'pharmacy'
    ): Response {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $pharmacy = $request->route($parameter);

        // Support both route model binding and a pharmacy ID.
        if (! $pharmacy instanceof Pharmacy) {
            $pharmacy = $pharmacy === null
                ? null
                : Pharmacy::find($pharmacy);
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