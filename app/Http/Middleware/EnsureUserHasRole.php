<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow access only to users with one of the specified roles.
     *
     * Usage:
     * ->middleware(['auth:sanctum', 'role:admin'])
     * ->middleware(['auth:sanctum', 'role:customer,pharmacy_owner'])
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        foreach ($roles as $role) {
            if (! in_array($role, User::ROLES, true)) {
                throw new InvalidArgumentException(
                    "Unknown role [{$role}] passed to the role middleware."
                );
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