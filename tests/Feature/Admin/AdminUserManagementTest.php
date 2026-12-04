<?php

namespace Tests\Feature\Admin;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_see_paginated_users(): void
    {
        $admin = User::factory()->admin()->create();

        User::factory()->count(3)->customer()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
    }

    public function test_an_admin_can_search_users_by_name_or_email(): void
    {
        $admin = User::factory()->admin()->create();

        User::factory()->customer()->create([
            'name' => 'Abdullah Test',
            'email' => 'abdullah@example.com',
        ]);

        User::factory()->customer()->create([
            'name' => 'Other User',
            'email' => 'other@example.com',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users?search=Abdullah')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Abdullah Test');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users?search=other@example.com')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'other@example.com');
    }

    public function test_an_admin_can_filter_users_by_role(): void
    {
        $admin = User::factory()->admin()->create();

        User::factory()->count(2)->customer()->create();
        User::factory()->pharmacyOwner()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users?role=customer')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.role', User::ROLE_CUSTOMER);
    }

    public function test_an_admin_can_view_a_user_details(): void
    {
        $admin = User::factory()->admin()->create();

        $user = User::factory()->customer()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', $user->name)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_an_admin_can_create_a_user(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/users', [
                'name' => 'New Customer',
                'email' => 'newcustomer@example.com',
                'phone_number' => '03123456',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => User::ROLE_CUSTOMER,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'newcustomer@example.com');

        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $user = User::where('email', 'newcustomer@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_an_admin_can_update_a_user(): void
    {
        $admin = User::factory()->admin()->create();

        $user = User::factory()->customer()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/users/{$user->id}", [
                'name' => 'Updated Name',
                'phone_number' => '70123456',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.phone_number', '70123456');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone_number' => '70123456',
        ]);
    }

    public function test_an_admin_can_change_a_user_role(): void
    {
        $admin = User::factory()->admin()->create();

        $user = User::factory()->customer()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/users/{$user->id}", [
                'role' => User::ROLE_PHARMACY_OWNER,
            ])
            ->assertOk()
            ->assertJsonPath('data.role', User::ROLE_PHARMACY_OWNER);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => User::ROLE_PHARMACY_OWNER,
        ]);
    }

    public function test_an_admin_can_delete_a_user(): void
    {
        $admin = User::factory()->admin()->create();

        $user = User::factory()->customer()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/users/{$admin->id}", [
                'role' => User::ROLE_CUSTOMER,
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_the_last_admin_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/users/{$admin->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_a_user_who_owns_a_pharmacy_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();

        $owner = User::factory()->pharmacyOwner()->create();

        Pharmacy::factory()->create([
            'owner_id' => $owner->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/users/{$owner->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
        ]);
    }

    public function test_an_admin_cannot_create_a_user_with_an_invalid_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/users', [
                'name' => 'Invalid User',
                'email' => 'invalid@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'super_admin',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_a_customer_cannot_access_admin_user_management(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertForbidden();
    }

    public function test_a_guest_cannot_access_admin_user_management(): void
    {
        $this->getJson('/api/admin/users')
            ->assertUnauthorized();
    }
}
