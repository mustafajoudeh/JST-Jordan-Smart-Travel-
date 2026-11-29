<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Governorate;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProvidersManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_providers_route_loads_the_dedicated_admin_page(): void
    {
        $this->get('/admin/providers')
            ->assertOk()
            ->assertSee('data-page="admin-providers"', false)
            ->assertSee('data-providers-page', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-verification-dialog', false);
    }

    public function test_system_admin_can_search_filter_sort_and_paginate_providers(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('providers-list')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $target = $this->provider($governorate, $category, [
            'display_name' => 'Petra Heritage Guides',
            'verification_status' => 'verified',
            'status' => 'approved',
        ]);
        $this->provider($governorate, $category, [
            'display_name' => 'Petra Desert Drivers',
            'verification_status' => 'unverified',
            'status' => 'pending',
        ]);
        $this->provider($governorate, $category, [
            'display_name' => 'Aqaba Sea Tours',
            'verification_status' => 'unverified',
            'status' => 'inactive',
        ]);

        $this->withToken($token)
            ->getJson('/api/admin/providers?search=Petra&verification_status=verified&business_status=approved&governorate_id='.$governorate->id.'&category_id='.$category->id.'&sort=display_name&direction=asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.display_name', 'Petra Heritage Guides')
            ->assertJsonPath('data.0.governorate.name', $governorate->name)
            ->assertJsonPath('data.0.category.name', $category->name)
            ->assertJsonPath('data.0.verification_status', 'verified')
            ->assertJsonPath('data.0.business_status', 'approved')
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)
            ->getJson('/api/admin/providers?sort=display_name&direction=asc&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_system_admin_can_view_provider_details_without_sensitive_fields(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('providers-details')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $provider = Provider::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'display_name' => 'Jerash Local Guides',
            'contact_email' => 'hello@jerash.test',
            'contact_phone' => '+962790000123',
            'website_url' => 'https://jerash.example.test',
            'address' => 'Jerash, Jordan',
            'languages' => ['Arabic', 'English'],
            'specializations' => ['history', 'culture'],
            'verification_status' => 'unverified',
            'status' => 'pending',
        ]);
        $provider->forceFill(['payout_account' => 'private-payout-reference', 'commission_rate' => '0.1500'])->save();
        Service::factory()->create(['provider_id' => $provider->id]);
        $provider->user->createToken('linked-provider-token');

        $this->withToken($token)
            ->getJson("/api/admin/providers/{$provider->id}")
            ->assertOk()
            ->assertJsonPath('data.display_name', 'Jerash Local Guides')
            ->assertJsonPath('data.contact.email', 'hello@jerash.test')
            ->assertJsonPath('data.contact.phone', '+962790000123')
            ->assertJsonPath('data.governorate.name', $governorate->name)
            ->assertJsonPath('data.category.name', $category->name)
            ->assertJsonPath('data.verification_status', 'unverified')
            ->assertJsonPath('data.business_status', 'pending')
            ->assertJsonPath('data.user.name', trim($provider->user->first_name.' '.$provider->user->last_name))
            ->assertJsonPath('data.user.email', $provider->user->email)
            ->assertJsonPath('data.user.is_active', true)
            ->assertJsonPath('data.related_counts.services', 1)
            ->assertJsonMissingPath('data.user.password_hash')
            ->assertJsonMissingPath('data.user.tokens')
            ->assertJsonMissingPath('data.payout_account')
            ->assertJsonMissingPath('data.commission_rate')
            ->assertJsonMissingPath('data.reviewed_by');

        $this->withToken($token)->getJson('/api/admin/providers/999999')->assertNotFound();
    }

    public function test_verification_transitions_change_only_the_verification_field(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('providers-verification')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $linkedUser = User::factory()->provider()->create(['is_active' => false]);
        $provider = Provider::factory()->bookable()->create([
            'user_id' => $linkedUser->id,
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'display_name' => 'Independent Petra Guides',
            'status' => 'approved',
            'verification_status' => 'unverified',
        ]);
        $service = Service::factory()->bookable()->create(['provider_id' => $provider->id]);
        $booking = Booking::factory()->create(['service_id' => $service->id]);
        $originalPayoutAccount = $provider->payout_account;
        $originalCommissionRate = $provider->commission_rate;
        $originalServiceStatus = $service->status;
        $originalBookingStatus = $booking->status;

        $this->withToken($token)
            ->patchJson("/api/admin/providers/{$provider->id}/verification-status", ['verification_status' => 'verified'])
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'verified')
            ->assertJsonPath('data.business_status', 'approved')
            ->assertJsonPath('data.user.is_active', false);

        $this->assertDatabaseHas('providers', [
            'id' => $provider->id,
            'verification_status' => 'verified',
            'status' => 'approved',
            'user_id' => $linkedUser->id,
            'display_name' => 'Independent Petra Guides',
        ]);
        $this->assertDatabaseHas('users', ['id' => $linkedUser->id, 'is_active' => false]);
        $this->assertDatabaseHas('services', ['id' => $service->id, 'provider_id' => $provider->id, 'status' => $originalServiceStatus]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'service_id' => $service->id, 'status' => $originalBookingStatus]);
        $this->assertSame($originalPayoutAccount, $provider->fresh()->payout_account);
        $this->assertSame($originalCommissionRate, $provider->fresh()->commission_rate);

        $this->withToken($token)
            ->patchJson("/api/admin/providers/{$provider->id}/verification-status", ['verification_status' => 'unverified'])
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'unverified');

        $this->assertDatabaseHas('providers', [
            'id' => $provider->id,
            'verification_status' => 'unverified',
            'status' => 'approved',
            'user_id' => $linkedUser->id,
            'display_name' => 'Independent Petra Guides',
        ]);
        $this->assertDatabaseHas('users', ['id' => $linkedUser->id, 'is_active' => false]);
        $this->assertDatabaseHas('services', ['id' => $service->id, 'provider_id' => $provider->id, 'status' => $originalServiceStatus]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'service_id' => $service->id, 'status' => $originalBookingStatus]);
        $this->assertSame($originalPayoutAccount, $provider->fresh()->payout_account);
        $this->assertSame($originalCommissionRate, $provider->fresh()->commission_rate);
    }

    public function test_verification_endpoint_rejects_other_statuses_and_unrelated_fields(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('providers-verification-validation')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $provider = $this->provider($governorate, $category);

        $this->withToken($token)
            ->patchJson("/api/admin/providers/{$provider->id}/verification-status", ['verification_status' => 'pending'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('verification_status');

        $this->withToken($token)
            ->patchJson("/api/admin/providers/{$provider->id}/verification-status", [
                'verification_status' => 'verified',
                'status' => 'inactive',
                'is_active' => false,
                'display_name' => 'Changed name',
                'user_id' => 999,
                'payout_account' => 'changed-payout-reference',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'is_active', 'display_name', 'user_id', 'payout_account']);

        $this->withToken($token)
            ->patchJson('/api/admin/providers/999999/verification-status', ['verification_status' => 'verified'])
            ->assertNotFound();
        $this->assertDatabaseHas('providers', [
            'id' => $provider->id,
            'verification_status' => 'unverified',
            'status' => 'pending',
            'display_name' => $provider->display_name,
        ]);
    }

    public function test_provider_management_is_limited_to_system_admins(): void
    {
        [$governorate, $category] = $this->taxonomy();
        $provider = $this->provider($governorate, $category);
        $tokens = [
            User::factory()->contentAdmin()->create()->createToken('providers-content-admin')->plainTextToken,
            User::factory()->provider()->create()->createToken('providers-provider')->plainTextToken,
            User::factory()->create()->createToken('providers-traveler')->plainTextToken,
        ];

        foreach ($tokens as $token) {
            $this->withToken($token)->getJson('/api/admin/providers')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/providers/{$provider->id}")->assertForbidden();
            $this->withToken($token)->patchJson("/api/admin/providers/{$provider->id}/verification-status", ['verification_status' => 'verified'])->assertForbidden();
        }
    }

    public function test_provider_management_api_requires_authentication(): void
    {
        $this->getJson('/api/admin/providers')->assertUnauthorized();
        $this->getJson('/api/admin/providers/1')->assertUnauthorized();
        $this->patchJson('/api/admin/providers/1/verification-status', ['verification_status' => 'verified'])->assertUnauthorized();
    }

    private function taxonomy(): array
    {
        $suffix = uniqid();
        $governorate = Governorate::query()->create(['name' => "Provider Gov {$suffix}", 'is_active' => true]);
        $category = Category::query()->create(['kind' => 'service', 'name' => "Provider Cat {$suffix}", 'is_active' => true]);

        return [$governorate, $category];
    }

    private function provider(Governorate $governorate, Category $category, array $attributes = []): Provider
    {
        $provider = Provider::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            ...$attributes,
        ]);

        $status = array_intersect_key($attributes, array_flip(['status', 'verification_status']));

        if ($status !== []) {
            $provider->forceFill($status)->save();
        }

        return $provider->refresh();
    }
}
