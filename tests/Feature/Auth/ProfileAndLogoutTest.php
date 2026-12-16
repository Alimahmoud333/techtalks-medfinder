<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Profile (GET/PUT /api/profile) and logout (POST /api/logout).
 */
class ProfileAndLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_user_can_view_their_profile(): void
    {
        $user = User::factory()->customer()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', $user->name)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', User::ROLE_CUSTOMER)
            ->assertJsonMissingPath('data.password');
    }

    public function test_a_user_can_update_the_allowed_profile_fields(): void
    {
        $user = User::factory()->customer()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', [
                'name' => 'Updated Name',
                'phone_number' => '03123456',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.phone_number', '03123456')
            ->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone_number' => '03123456',
        ]);
    }

    public function test_a_partial_update_leaves_the_other_fields_untouched(): void
    {
        $user = User::factory()->customer()->create(['phone_number' => '03123456']);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', ['name' => 'Only The Name'])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Only The Name',
            'phone_number' => '03123456',
        ]);
    }

    public function test_the_phone_number_can_be_cleared(): void
    {
        $user = User::factory()->customer()->create(['phone_number' => '03123456']);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', ['phone_number' => null])
            ->assertOk()
            ->assertJsonPath('data.phone_number', null);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'phone_number' => null,
        ]);
    }

    public function test_invalid_profile_data_is_rejected(): void
    {
        $user = User::factory()->customer()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', ['name' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', ['phone_number' => str_repeat('1', 21)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone_number');
    }

    public function test_sensitive_fields_cannot_be_changed_through_the_profile(): void
    {
        $user = User::factory()->customer()->create(['email' => 'original@example.com']);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', [
                'name' => 'New Name',
                'email' => 'hijacked@example.com',
                'role' => User::ROLE_ADMIN,
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'original@example.com')
            ->assertJsonPath('data.role', User::ROLE_CUSTOMER);

        $user->refresh();

        $this->assertSame('original@example.com', $user->email);
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_a_pharmacy_owner_cannot_promote_themselves_to_admin(): void
    {
        $owner = User::factory()->pharmacyOwner()->create();

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/profile', ['role' => User::ROLE_ADMIN])
            ->assertOk()
            ->assertJsonPath('data.role', User::ROLE_PHARMACY_OWNER);

        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
            'role' => User::ROLE_PHARMACY_OWNER,
        ]);
    }

    public function test_a_user_cannot_update_another_users_profile(): void
    {
        $user = User::factory()->customer()->create();
        $other = User::factory()->customer()->create(['name' => 'Other Person']);

        // The endpoint always works on the authenticated user, whatever id or email is sent.
        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', [
                'id' => $other->id,
                'email' => $other->email,
                'name' => 'Changed By Me',
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Changed By Me']);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => 'Other Person']);
    }

    public function test_an_avatar_can_be_uploaded_and_the_old_one_is_replaced(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('avatars/old.png', 'old-avatar');
        $user = User::factory()->customer()->create(['avatar' => 'avatars/old.png']);

        $this->actingAs($user, 'sanctum')
            ->put('/api/profile', [
                'avatar' => UploadedFile::fake()->create('new.png', 100, 'image/png'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $newPath = $user->fresh()->avatar;

        $this->assertNotSame('avatars/old.png', $newPath);
        Storage::disk('public')->assertExists($newPath);
        Storage::disk('public')->assertMissing('avatars/old.png');
    }

    public function test_an_invalid_avatar_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->customer()->create();

        $this->actingAs($user, 'sanctum')
            ->put('/api/profile', [
                'avatar' => UploadedFile::fake()->create('avatar.pdf', 100, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');

        $this->actingAs($user, 'sanctum')
            ->put('/api/profile', [
                'avatar' => UploadedFile::fake()->create('big.jpg', 3000, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');
    }

    public function test_a_guest_cannot_view_or_update_a_profile(): void
    {
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->putJson('/api/profile', ['name' => 'Nope'])->assertUnauthorized();
    }

    public function test_a_user_can_log_out_and_the_token_is_revoked(): void
    {
        $user = User::factory()->customer()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Drop the guard that cached the user during the previous request.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertUnauthorized();
    }

    public function test_logging_out_only_revokes_the_current_token(): void
    {
        $user = User::factory()->customer()->create();
        $first = $user->createToken('phone')->plainTextToken;
        $second = $user->createToken('laptop')->plainTextToken;

        $this->withToken($first)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();

        $this->withToken($second)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_a_guest_cannot_log_out(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
