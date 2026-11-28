<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSettingsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_settings_route_uses_the_dedicated_page_and_value_templates(): void
    {
        $this->get('/admin/platform-settings')
            ->assertOk()
            ->assertSee('data-page="admin-platform-settings"', false)
            ->assertSee('data-platform-settings-page', false)
            ->assertSee('data-value-string', false)
            ->assertSee('data-value-decimal', false)
            ->assertSee('data-value-integer', false)
            ->assertSee('data-value-boolean', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-delete-dialog', false);
    }

    public function test_settings_listing_supports_search_groups_and_pagination(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('settings-list')->plainTextToken;
        PlatformSetting::query()->create(['key' => 'default_currency', 'value' => 'JOD', 'value_type' => 'string', 'description' => 'Platform currency']);
        PlatformSetting::query()->create(['key' => 'default_commission_rate', 'value' => '0.1500', 'value_type' => 'decimal', 'description' => 'Default commission']);
        PlatformSetting::query()->create(['key' => 'free_cancellation_hours', 'value' => '24', 'value_type' => 'integer', 'description' => 'Cancellation period']);
        PlatformSetting::query()->create(['key' => 'local_trip_buffer', 'value' => '2', 'value_type' => 'integer', 'description' => 'Local buffer']);

        $this->withToken($token)->getJson('/api/admin/platform-settings?group=booking_finance&search=currency')
            ->assertOk()
            ->assertJsonPath('data.0.key', 'default_currency')
            ->assertJsonPath('data.0.group', 'booking_finance')
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)->getJson('/api/admin/platform-settings?group=all&per_page=1&page=2&sort=key&direction=asc')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_protected_settings_allow_valid_value_updates_but_reject_type_changes_and_deletion(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $token = $admin->createToken('settings-protected')->plainTextToken;
        $setting = PlatformSetting::query()->create([
            'key' => 'default_currency',
            'value' => 'JOD',
            'value_type' => 'string',
            'description' => 'Currency used for bookings',
        ]);

        $this->withToken($token)->putJson('/api/admin/platform-settings/default_currency', [
            'value_type' => 'string',
            'value' => 'USD',
            'description' => 'Updated currency',
        ])->assertOk()
            ->assertJsonPath('data.value', 'USD')
            ->assertJsonPath('data.is_protected', true);

        $this->withToken($token)->putJson('/api/admin/platform-settings/default_currency', [
            'value_type' => 'integer',
            'value' => '12',
        ])->assertUnprocessable()->assertJsonValidationErrors('value_type');
        $this->withToken($token)->putJson('/api/admin/platform-settings/default_currency', [
            'value_type' => 'string',
            'value' => 'usd',
        ])->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->withToken($token)->deleteJson('/api/admin/platform-settings/default_currency')->assertConflict();

        $this->assertDatabaseHas('platform_settings', ['key' => $setting->key, 'value' => 'USD', 'updated_by' => $admin->id]);
    }

    public function test_sensitive_setting_values_are_masked_on_list_and_details_and_blank_update_keeps_them(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('settings-sensitive')->plainTextToken;
        $setting = PlatformSetting::query()->create([
            'key' => 'payment_api_token',
            'value' => 'private-test-secret',
            'value_type' => 'string',
            'description' => 'Credential used by payments',
        ]);

        $this->withToken($token)->getJson('/api/admin/platform-settings?group=other')
            ->assertOk()
            ->assertJsonPath('data.0.key', $setting->key)
            ->assertJsonPath('data.0.value', null)
            ->assertJsonPath('data.0.is_sensitive', true)
            ->assertJsonPath('data.0.has_value', true)
            ->assertDontSee('private-test-secret');

        $this->withToken($token)->getJson("/api/admin/platform-settings/{$setting->key}")
            ->assertOk()
            ->assertJsonPath('data.value', null)
            ->assertJsonPath('data.has_value', true)
            ->assertDontSee('private-test-secret');

        $this->withToken($token)->putJson("/api/admin/platform-settings/{$setting->key}", [
            'value_type' => 'string',
            'value' => '',
            'description' => 'Retain existing credential',
        ])->assertOk()->assertJsonPath('data.value', null);

        $this->assertDatabaseHas('platform_settings', ['key' => $setting->key, 'value' => 'private-test-secret']);
    }

    public function test_custom_settings_can_be_created_and_deleted_using_supported_endpoints(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('settings-custom')->plainTextToken;

        $this->withToken($token)->postJson('/api/admin/platform-settings', [
            'name' => 'Local trip buffer',
            'value_type' => 'integer',
            'value' => '2',
            'description' => 'Buffer between local trips',
        ])->assertCreated()->assertJsonPath('data.value', '2');

        $setting = PlatformSetting::query()->whereKey('local_trip_buffer')->firstOrFail();
        $this->assertDatabaseHas('platform_settings', ['key' => $setting->key, 'value' => '2', 'value_type' => 'integer']);

        $this->withToken($token)->deleteJson("/api/admin/platform-settings/{$setting->key}")->assertNoContent();
        $this->assertDatabaseMissing('platform_settings', ['key' => $setting->key]);
    }

    public function test_platform_settings_routes_require_authentication(): void
    {
        $this->getJson('/api/admin/platform-settings')->assertUnauthorized();
    }

    public function test_platform_settings_are_restricted_to_system_admins(): void
    {
        $token = User::factory()->contentAdmin()->create()->createToken('settings-content-admin')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/platform-settings')->assertForbidden();
    }
}
