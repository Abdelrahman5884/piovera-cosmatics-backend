<?php

namespace Tests\Feature\Api\V1;

use App\Domain\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminSeeder::class);
    }

    public function test_super_admin_can_login_fetch_profile_and_logout(): void
    {
        $loginResponse = $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'superadmin@piovera.me',
            'password' => 'piovera@2027@',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'superadmin@piovera.me')
            ->assertJsonPath('data.user.role', 'super_admin')
            ->assertJsonPath('data.tokenType', 'Bearer')
            ->assertJsonStructure(['data' => ['token', 'user']]);

        $token = $loginResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/admin/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'superadmin@piovera.me');

        $this->assertDatabaseHas('activity_logs', [
            'entity' => 'auth',
            'action' => 'تسجيل دخول',
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/admin/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'superadmin@piovera.me',
            'password' => 'wrong-password',
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errorCode', 'INVALID_CREDENTIALS');
    }

    public function test_non_admin_user_cannot_access_admin_endpoints(): void
    {
        $customer = User::factory()->create([
            'role' => UserRole::CUSTOMER,
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/admin/auth/login', [
            'email' => $customer->email,
            'password' => 'Secret@123',
        ])->assertStatus(403);

        $token = $customer->createToken('customer-device')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/admin/dashboard/overview')
            ->assertStatus(403)
            ->assertJsonPath('errorCode', 'UNAUTHORIZED_ACTION');
    }

    public function test_unauthenticated_request_to_admin_route_returns_401(): void
    {
        $this->getJson('/api/v1/admin/orders')
            ->assertStatus(401)
            ->assertJsonPath('errorCode', 'UNAUTHENTICATED');
    }

    public function test_admin_can_change_password(): void
    {
        $admin = User::query()->where('email', 'superadmin@piovera.me')->firstOrFail();
        $token = $admin->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/v1/admin/auth/password', [
                'currentPassword' => 'piovera@2027@',
                'newPassword' => 'NewPiovera@2028',
                'newPassword_confirmation' => 'NewPiovera@2028',
            ])
            ->assertOk();

        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'superadmin@piovera.me',
            'password' => 'NewPiovera@2028',
        ])->assertOk();
    }
}
