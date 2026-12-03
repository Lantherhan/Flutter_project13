<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_student_and_issues_a_hashed_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Student One',
            'email' => 'STUDENT@example.com',
            'password' => 'A-secure-phrase-123',
            'password_confirmation' => 'A-secure-phrase-123',
        ])->assertCreated()
            ->assertJsonPath('user.role', User::ROLE_STUDENT);

        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('A-secure-phrase-123', $user->password));

        $parts = explode('|', $response->json('access_token'), 2);
        $this->assertCount(2, $parts);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $parts[0],
            'token' => hash('sha256', $parts[1]),
        ]);
        $this->withToken($response->json('access_token'))->getJson('/api/me')
            ->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_public_registration_cannot_assign_faculty_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Role Escalation',
            'email' => 'student@example.com',
            'password' => 'A-secure-phrase-123',
            'password_confirmation' => 'A-secure-phrase-123',
            'role' => User::ROLE_FACULTY,
        ])->assertUnprocessable();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_credentials_are_rejected_without_disclosing_account_state(): void
    {
        User::create([
            'name' => 'Student One',
            'email' => 'student@example.com',
            'password' => 'A-secure-phrase-123',
            'role' => User::ROLE_STUDENT,
        ]);

        $this->postJson('/api/login', [
            'email' => 'student@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');

        $this->postJson('/api/login', [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_expired_bearer_token_is_rejected(): void
    {
        $user = User::create([
            'name' => 'Student One',
            'email' => 'student@example.com',
            'password' => 'A-secure-phrase-123',
            'role' => User::ROLE_STUDENT,
        ]);
        $token = $user->createToken('expired-test', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_student_cannot_access_faculty_actions(): void
    {
        $student = User::create([
            'name' => 'Student One',
            'email' => 'student@example.com',
            'password' => 'A-secure-phrase-123',
            'role' => User::ROLE_STUDENT,
        ]);
        $token = $student->createToken('student-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/attention')
            ->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->withToken($token)->postJson('/api/slots', [])
            ->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::create([
            'name' => 'Student One',
            'email' => 'student@example.com',
            'password' => 'A-secure-phrase-123',
            'role' => User::ROLE_STUDENT,
        ]);
        $token = $user->createToken('logout-test')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_https_can_be_required_for_api_requests(): void
    {
        config(['security.force_https' => true]);

        $this->getJson('/api/health')->assertStatus(426)
            ->assertJsonPath('error.code', 'HTTPS_REQUIRED');
    }
}
