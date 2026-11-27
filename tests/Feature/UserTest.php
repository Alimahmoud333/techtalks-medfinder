<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_the_required_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id',
            'avatar',
            'name',
            'email',
            'password',
            'phone_number',
            'role',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_user_defaults_to_customer_and_accepts_supported_roles(): void
    {
        $user = User::factory()->create();
        $user->refresh();

        $this->assertSame('customer', $user->role);

        foreach (['customer', 'pharmacy_owner', 'admin'] as $role) {
            User::factory()->create(['role' => $role]);
        }

        $this->assertSame(4, User::count());
    }

    public function test_user_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        User::factory()->create(['email' => 'user@example.com']);
    }
}
