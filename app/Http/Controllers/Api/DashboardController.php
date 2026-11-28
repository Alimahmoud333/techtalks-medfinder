<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

class DashboardController extends Controller
{
    public function getDashboardData(Request $request)
    {
        $user = $request->user();

        $welcomeMessage = '';

        if ($user->role === 'customer') {
            $welcomeMessage = "Hello User, {$user->name}";
        } elseif ($user->role === 'pharmacy_owner') {
            $welcomeMessage = "Hello Pharmacy, {$user->name}";
        } elseif ($user->role === 'admin') {
            $welcomeMessage = "Hello Admin, {$user->name}";

            $totalUsers = User::count();

            $customersCount = User::where('role', 'customer')->count();

            $pharmacyOwnersCount = User::where('role', 'pharmacy_owner')->count();

            $adminsCount = User::where('role', 'admin')->count();

            $users = User::select(
                'id',
                'name',
                'email',
                'phone_number',
                'role',
                'created_at'
            )->get();

            return response()->json([
                'success' => true,
                'message' => $welcomeMessage,
                'data' => [
                    'user' => $user,
                    'statistics' => [
                        'total_users' => $totalUsers,
                        'customers' => $customersCount,
                        'pharmacy_owners' => $pharmacyOwnersCount,
                        'admins' => $adminsCount,
                    ],
                    'users' => $users,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $welcomeMessage,
            'data' => [
                'user' => $user,
            ],
        ]);
    }
}
