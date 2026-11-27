<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'customer@example.com',
            'password' => 'password123',
            'role' => 'customer',
        ], $attributes));
    }

    public function test_a_registered_user_can_log_in(): void
    {
        $user = $this->user();

        $response = $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Login successful.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'email' => 'customer@example.com',
                    ],
                    'token_type' => 'Bearer',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'phone_number', 'avatar', 'role'],
                    'token',
                    'token_type',
                ],
            ]);
    }

    public function test_the_response_includes_the_users_role(): void
    {
        $this->user(['role' => 'pharmacy_owner']);

        $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('data.user.role', 'pharmacy_owner');
    }

    public function test_the_response_never_includes_the_password(): void
    {
        $user = $this->user();

        $response = $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ])->assertOk();

        $response->assertJsonMissingPath('data.user.password');
        $this->assertStringNotContainsString($user->password, $response->getContent());
        $this->assertStringNotContainsString('password123', $response->getContent());
    }

    public function test_the_returned_token_authenticates_a_protected_route(): void
    {
        Route::middleware('auth:sanctum')->get(
            '/api/_test/whoami',
            fn (Request $request) => response()->json(['id' => $request->user()->id]),
        );

        $user = $this->user();

        $token = $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ])->assertOk()->json('data.token');

        $this->getJson('/api/_test/whoami')->assertUnauthorized();

        $this->withToken($token)
            ->getJson('/api/_test/whoami')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_the_token_is_persisted_against_the_user(): void
    {
        $user = $this->user();

        $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ])->assertOk();

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
            'name' => 'api',
        ]);
    }

    public function test_login_is_rejected_with_an_incorrect_password(): void
    {
        $this->user();

        $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized()->assertJson(['success' => false]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_rejected_for_an_unknown_email(): void
    {
        $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'password123',
        ])->assertUnauthorized()->assertJson(['success' => false]);
    }

    public function test_a_wrong_password_and_an_unknown_email_return_an_identical_message(): void
    {
        $this->user();

        $wrongPassword = $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $unknownEmail = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'password123',
        ])->assertUnauthorized();

        // Differing messages would turn this endpoint into an account-enumeration oracle.
        $this->assertSame(
            $wrongPassword->json('message'),
            $unknownEmail->json('message'),
        );
    }

    public function test_the_email_field_is_required(): void
    {
        $this->postJson('/api/login', ['password' => 'password123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_the_password_field_is_required(): void
    {
        $this->postJson('/api/login', ['email' => 'customer@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_the_email_field_must_be_a_valid_address(): void
    {
        $this->postJson('/api/login', [
            'email' => 'not-an-email',
            'password' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $this->user();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'customer@example.com',
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
