<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Public registration (POST /api/register).
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Layla Customer',
            'email' => 'layla@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_a_customer_can_register(): void
    {
        $this->postJson('/api/register', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.name', 'Layla Customer')
            ->assertJsonPath('data.user.email', 'layla@example.com')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'phone_number', 'avatar', 'role'],
                    'token',
                    'token_type',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'layla@example.com',
            'name' => 'Layla Customer',
        ]);

        $user = User::where('email', 'layla@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_the_registered_user_is_always_a_customer(): void
    {
        $this->postJson('/api/register', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.user.role', User::ROLE_CUSTOMER);

        $this->assertDatabaseHas('users', [
            'email' => 'layla@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function test_a_privileged_role_cannot_be_chosen_at_registration(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_PHARMACY_OWNER] as $index => $role) {
            $email = "attempt{$index}@example.com";

            $this->postJson('/api/register', $this->validPayload([
                'email' => $email,
                'role' => $role,
            ]))
                ->assertCreated()
                ->assertJsonPath('data.user.role', User::ROLE_CUSTOMER);

            $this->assertDatabaseHas('users', [
                'email' => $email,
                'role' => User::ROLE_CUSTOMER,
            ]);
        }
    }

    public function test_the_response_never_includes_the_password(): void
    {
        $response = $this->postJson('/api/register', $this->validPayload())
            ->assertCreated()
            ->assertJsonMissingPath('data.user.password');

        $this->assertStringNotContainsString('password123', $response->getContent());
    }

    public function test_the_returned_token_authenticates_a_protected_route(): void
    {
        $token = $this->postJson('/api/register', $this->validPayload())
            ->assertCreated()
            ->json('data.token');

        $this->assertNotEmpty($token);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.email', 'layla@example.com')
            ->assertJsonPath('data.role', User::ROLE_CUSTOMER);
    }

    public function test_the_required_fields_are_validated(): void
    {
        $this->postJson('/api/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_email_must_be_a_valid_address(): void
    {
        $this->postJson('/api/register', $this->validPayload(['email' => 'not-an-email']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_the_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', $this->validPayload(['email' => 'taken@example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_the_password_must_be_confirmed(): void
    {
        $this->postJson('/api/register', $this->validPayload([
            'password_confirmation' => 'something-else',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $payload = $this->validPayload();
        unset($payload['password_confirmation']);

        $this->postJson('/api/register', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_the_password_must_be_at_least_eight_characters(): void
    {
        $this->postJson('/api/register', $this->validPayload([
            'password' => 'short12',
            'password_confirmation' => 'short12',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_the_phone_number_is_optional(): void
    {
        $this->postJson('/api/register', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.user.phone_number', null);

        $this->postJson('/api/register', $this->validPayload([
            'email' => 'with-phone@example.com',
            'phone_number' => '03123456',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.user.phone_number', '03123456');

        $this->assertDatabaseHas('users', [
            'email' => 'with-phone@example.com',
            'phone_number' => '03123456',
        ]);
    }

    public function test_a_phone_number_longer_than_the_column_is_rejected(): void
    {
        $this->postJson('/api/register', $this->validPayload([
            'phone_number' => str_repeat('1', 21),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone_number');
    }

    public function test_an_avatar_can_be_uploaded(): void
    {
        Storage::fake('public');

        $this->post('/api/register', $this->validPayload([
            'avatar' => UploadedFile::fake()->create('avatar.png', 100, 'image/png'),
        ]), ['Accept' => 'application/json'])
            ->assertCreated();

        $path = User::where('email', 'layla@example.com')->firstOrFail()->avatar;

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_an_avatar_of_the_wrong_type_is_rejected(): void
    {
        Storage::fake('public');

        $this->post('/api/register', $this->validPayload([
            'avatar' => UploadedFile::fake()->create('avatar.pdf', 100, 'application/pdf'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_oversized_avatar_is_rejected(): void
    {
        Storage::fake('public');

        $this->post('/api/register', $this->validPayload([
            'avatar' => UploadedFile::fake()->create('big.jpg', 3000, 'image/jpeg'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');

        $this->assertDatabaseCount('users', 0);
    }
}
