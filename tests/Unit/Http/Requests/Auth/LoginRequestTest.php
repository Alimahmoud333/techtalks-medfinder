<?php

namespace Tests\Unit\Http\Requests\Auth;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Exercises the LoginRequest rules on their own, without going through
 * the HTTP layer or touching the database.
 */
class LoginRequestTest extends TestCase
{
    private function fails(array $payload): bool
    {
        return Validator::make($payload, (new LoginRequest)->rules())->fails();
    }

    public function test_login_is_a_public_endpoint(): void
    {
        $this->assertTrue((new LoginRequest)->authorize());
    }

    public function test_it_accepts_an_email_and_a_password(): void
    {
        $this->assertFalse($this->fails([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'no email' => [['password' => 'password123']],
            'empty email' => [['email' => '', 'password' => 'password123']],
            'malformed email' => [['email' => 'not-an-email', 'password' => 'password123']],
            'non string email' => [['email' => ['a@b.com'], 'password' => 'password123']],
            'overlong email' => [['email' => str_repeat('a', 250).'@example.com', 'password' => 'password123']],
            'no password' => [['email' => 'customer@example.com']],
            'empty password' => [['email' => 'customer@example.com', 'password' => '']],
            'non string password' => [['email' => 'customer@example.com', 'password' => ['secret']]],
            'nothing at all' => [[]],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidPayloads')]
    public function test_it_rejects_invalid_payloads(array $payload): void
    {
        $this->assertTrue($this->fails($payload));
    }

    public function test_it_does_not_constrain_the_password_length(): void
    {
        // Password policy belongs to registration; login must accept whatever
        // is already stored, including passwords created under an older policy.
        $this->assertFalse($this->fails([
            'email' => 'customer@example.com',
            'password' => 'ab',
        ]));
    }

    public function test_it_trims_the_submitted_email(): void
    {
        $request = LoginRequest::create('/api/login', 'POST', [
            'email' => '  customer@example.com  ',
            'password' => 'password123',
        ]);

        $this->assertSame('customer@example.com', $request->credentials()['email']);
        $this->assertSame('password123', $request->credentials()['password']);
    }
}
