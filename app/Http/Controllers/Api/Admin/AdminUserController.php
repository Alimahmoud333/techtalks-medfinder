<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    /**
     * Display a paginated list of users.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($validated['role'] ?? null, function ($query, $role) {
                $query->where('role', $role);
            })
            ->latest()
            ->paginate($validated['per_page'] ?? 15);

        return UserResource::collection($users);
    }

    /**
     * Display the details of a specific user.
     */
    public function show(string $id)
    {
        $user = User::findOrFail($id);

        return new UserResource($user);
    }

    /**
     * Create a new user.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully.',
            'data' => new UserResource($user),
        ], 201);
    }

    /**
     * Update an existing user.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
            'role' => ['sometimes', 'required', Rule::in(User::ROLES)],
        ]);

        $result = DB::transaction(function () use ($validated, $id) {

            if (
                isset($validated['role']) &&
                $validated['role'] !== User::ROLE_ADMIN
            ) {
                $admins = User::where('role', User::ROLE_ADMIN)
                    ->lockForUpdate()
                    ->get();
            }

            $user = User::lockForUpdate()->findOrFail($id);

            if (
                $user->isAdmin() &&
                isset($validated['role']) &&
                $validated['role'] !== User::ROLE_ADMIN &&
                $admins->count() <= 1
            ) {
                return null;
            }

            $user->update($validated);

            return $user;
        });

        if ($result === null) {
            return response()->json([
                'success' => false,
                'message' => 'The last admin cannot be demoted.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully.',
            'data' => new UserResource($result),
        ]);
    }

    /**
     * Delete an existing user.
     */
    public function destroy(string $id)
    {
        $result = DB::transaction(function () use ($id) {

            $admins = User::where('role', User::ROLE_ADMIN)
                ->lockForUpdate()
                ->get();

            $user = User::lockForUpdate()->findOrFail($id);

            if ($user->pharmacies()->exists()) {
                return 'pharmacy_owner';
            }

            if (
                $user->isAdmin() &&
                $admins->count() <= 1
            ) {
                return 'last_admin';
            }

            $user->tokens()->delete();

            DB::table('sessions')
                ->where('user_id', $user->id)
                ->delete();

            $user->delete();

            return 'deleted';
        });

        if ($result === 'pharmacy_owner') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a user who owns a pharmacy.',
            ], 409);
        }

        if ($result === 'last_admin') {
            return response()->json([
                'success' => false,
                'message' => 'The last admin cannot be deleted.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.',
        ]);
    }
}
