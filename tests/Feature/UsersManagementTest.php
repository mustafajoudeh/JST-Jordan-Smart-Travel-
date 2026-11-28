<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsersManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_route_loads_the_dedicated_admin_page(): void
    {
        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('data-page="admin-users"', false)
            ->assertSee('data-users-page', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-status-dialog', false);
    }

    public function test_system_admin_can_search_filter_and_paginate_users_without_sensitive_data(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $token = $admin->createToken('users-list')->plainTextToken;
        $target = User::factory()->create([
            'first_name' => 'Lina',
            'last_name' => 'Nasser',
            'email' => 'lina.nasser@example.test',
            'role' => 'traveler',
            'is_active' => true,
        ]);
        User::factory()->create([
            'first_name' => 'Other',
            'email' => 'other@example.test',
            'role' => 'provider',
            'is_active' => true,
        ]);
        User::factory()->inactive()->create([
            'first_name' => 'Lina',
            'last_name' => 'Inactive',
            'email' => 'lina.inactive@example.test',
            'role' => 'traveler',
        ]);
        User::factory()->create(['role' => 'traveler', 'is_active' => true]);

        $this->withToken($token)
            ->getJson('/api/admin/users?search=Lina%20Nasser&role=traveler&status=active&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.email', $target->email)
            ->assertJsonPath('data.0.role', 'traveler')
            ->assertJsonPath('data.0.is_active', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonMissingPath('data.0.password_hash')
            ->assertJsonMissingPath('data.0.remember_token')
            ->assertJsonMissingPath('data.0.failed_login_attempts')
            ->assertJsonMissingPath('data.0.tokens');

        $this->withToken($token)
            ->getJson('/api/admin/users?role=traveler&status=all&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_system_admin_can_view_safe_user_details(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('users-details')->plainTextToken;
        $user = User::factory()->create([
            'first_name' => 'Maya',
            'last_name' => 'Haddad',
            'email' => 'maya@example.test',
            'phone' => '+962790000000',
            'country_code' => 'JO',
            'budget_level' => 'medium',
            'trip_pace' => 'relaxed',
        ]);
        $user->createToken('user-own-token');

        $this->withToken($token)
            ->getJson("/api/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Maya')
            ->assertJsonPath('data.last_name', 'Haddad')
            ->assertJsonPath('data.email', 'maya@example.test')
            ->assertJsonPath('data.phone', '+962790000000')
            ->assertJsonPath('data.country_code', 'JO')
            ->assertJsonPath('data.role', 'traveler')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonMissingPath('data.password_hash')
            ->assertJsonMissingPath('data.remember_token')
            ->assertJsonMissingPath('data.failed_login_attempts')
            ->assertJsonMissingPath('data.last_login_at')
            ->assertJsonMissingPath('data.deleted_at')
            ->assertJsonMissingPath('data.tokens');

        $this->withToken($token)->getJson('/api/admin/users/999999')->assertNotFound();
    }

    public function test_system_admin_can_deactivate_and_reactivate_accounts(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('users-status')->plainTextToken;
        $activeUser = User::factory()->create(['role' => 'provider', 'is_active' => true]);
        $activeToken = $activeUser->createToken('revoke-on-deactivation')->plainTextToken;
        $passwordHash = $activeUser->password_hash;

        $this->withToken($token)
            ->patchJson("/api/admin/users/{$activeUser->id}/status", [
                'is_active' => false,
                'role' => 'system_admin',
                'password_hash' => 'replacement-hash',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.role', 'provider');

        $this->assertDatabaseHas('users', [
            'id' => $activeUser->id,
            'is_active' => false,
            'role' => 'provider',
            'password_hash' => $passwordHash,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => (int) explode('|', $activeToken, 2)[0],
        ]);

        $this->withToken($token)
            ->patchJson("/api/admin/users/{$activeUser->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
        $this->assertDatabaseHas('users', ['id' => $activeUser->id, 'is_active' => true]);
    }

    public function test_status_validation_and_missing_user_behavior_are_preserved(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('users-status-validation')->plainTextToken;
        $user = User::factory()->create(['is_active' => true]);

        $this->withToken($token)
            ->patchJson("/api/admin/users/{$user->id}/status", ['is_active' => 'disabled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');
        $this->withToken($token)
            ->patchJson('/api/admin/users/999999/status', ['is_active' => false])
            ->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => true]);
    }

    public function test_only_system_admins_can_manage_users(): void
    {
        $target = User::factory()->create();
        $contentAdminToken = User::factory()->contentAdmin()->create()->createToken('users-content-admin')->plainTextToken;
        $providerToken = User::factory()->provider()->create()->createToken('users-provider')->plainTextToken;
        $travelerToken = User::factory()->create()->createToken('users-traveler')->plainTextToken;

        foreach ([$contentAdminToken, $providerToken, $travelerToken] as $token) {
            $this->withToken($token)->getJson('/api/admin/users')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/users/{$target->id}")->assertForbidden();
            $this->withToken($token)->patchJson("/api/admin/users/{$target->id}/status", ['is_active' => false])->assertForbidden();
        }
    }

    public function test_user_admin_api_requires_authentication(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
        $this->getJson('/api/admin/users/1')->assertUnauthorized();
        $this->patchJson('/api/admin/users/1/status', ['is_active' => false])->assertUnauthorized();
    }

    public function test_admin_can_deactivate_own_account_and_model_revokes_the_current_token(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $token = $admin->createToken('self-deactivation')->plainTextToken;

        $this->withToken($token)
            ->patchJson("/api/admin/users/{$admin->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => false]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => (int) explode('|', $token, 2)[0],
        ]);
    }
}
