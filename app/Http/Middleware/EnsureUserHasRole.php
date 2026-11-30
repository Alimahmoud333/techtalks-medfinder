<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based authorization.
 *
 * Answers "what kind of user is this?". It does NOT answer "does this
 * resource belong to this user?" - use EnsureUserCanAccessPharmacy (or a
 * policy) for that.
 *
 * Usage (always after auth:sanctum):
 *   ->middleware(['auth:sanctum', 'role:admin'])
 *   ->middleware(['auth:sanctum', 'role:pharmacy_owner,pharmacy_staff'])
 *
 * 401 = not authenticated, 403 = authenticated but the role is not allowed.
 */
class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        foreach ($roles as $role) {
            if (! in_array($role, User::ROLES, true)) {
                // A typo in a route definition must fail loudly, not silently deny everyone.
                throw new InvalidArgumentException("Unknown role [{$role}] passed to the role middleware.");
            }
        }

        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (! $user->hasRole(...$roles)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to access this resource.',
            ], 403);
        }

        return $next($request);
    }
}
