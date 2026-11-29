<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Governorate;
use App\Models\Provider;
use App\Models\Service;
use App\Models\Trip;
use App\Models\TripItems;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_route_uses_the_dedicated_admin_page(): void
    {
        $this->get('/admin/services')
            ->assertOk()
            ->assertSee('data-page="admin-services"', false)
            ->assertSee('data-services-page', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-status-dialog', false);
    }

    public function test_system_admin_can_search_filter_sort_and_paginate_services(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('services-list')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $provider = $this->provider($governorate, $category, ['display_name' => 'Petra Heritage Guides']);
        $target = $this->service($provider, $category, ['name' => 'Petra sunrise walk', 'status' => 'approved']);
        $this->service($provider, $category, ['name' => 'Petra cooking class', 'status' => 'pending']);
        $this->service($provider, $category, ['name' => 'Aqaba reef trip', 'status' => 'inactive']);

        $this->withToken($token)
            ->getJson('/api/admin/services?search=Petra&status=approved&provider_id='.$provider->id.'&destination_id='.$target->destination_id.'&category_id='.$category->id.'&sort=name&direction=asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.name', 'Petra sunrise walk')
            ->assertJsonPath('data.0.provider.name', 'Petra Heritage Guides')
            ->assertJsonPath('data.0.category.name', $category->name)
            ->assertJsonPath('data.0.status', 'approved')
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)
            ->getJson('/api/admin/services?sort=name&direction=asc&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_system_admin_can_view_service_details_without_internal_fields(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('services-details')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $provider = $this->provider($governorate, $category, [
            'display_name' => 'Wadi Rum Local Guides',
            'status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $service = $this->service($provider, $category, [
            'name' => 'Wadi Rum stargazing',
            'description' => 'An evening experience with a local guide.',
            'status' => 'approved',
        ]);
        $service->forceFill(['booking_enabled' => true, 'commission_rate' => '0.1500'])->save();
        Booking::factory()->create(['service_id' => $service->id]);

        $this->withToken($token)
            ->getJson("/api/admin/services/{$service->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $service->id)
            ->assertJsonPath('data.name', 'Wadi Rum stargazing')
            ->assertJsonPath('data.provider.name', 'Wadi Rum Local Guides')
            ->assertJsonPath('data.provider.verification_status', 'verified')
            ->assertJsonPath('data.provider.business_status', 'approved')
            ->assertJsonPath('data.category.name', $category->name)
            ->assertJsonPath('data.booking_enabled', true)
            ->assertJsonPath('data.related_counts.bookings', 1)
            ->assertJsonMissingPath('data.commission_rate')
            ->assertJsonMissingPath('data.reviewed_by')
            ->assertJsonMissingPath('data.payout_account');

        $this->withToken($token)->getJson('/api/admin/services/999999')->assertNotFound();
    }

    public function test_status_changes_accept_supported_values_and_change_only_service_status(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('services-status')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $linkedUser = User::factory()->provider()->create(['is_active' => false]);
        $provider = $this->provider($governorate, $category, [
            'user_id' => $linkedUser->id,
            'status' => 'approved',
            'verification_status' => 'verified',
        ]);
        $service = $this->service($provider, $category, ['status' => 'pending']);
        $service->forceFill(['booking_enabled' => true, 'commission_rate' => '0.1500'])->save();
        $booking = Booking::factory()->create(['service_id' => $service->id]);
        $trip = Trip::factory()->create();
        $tripItem = TripItems::factory()->forBooking($booking)->create(['trip_id' => $trip->id]);
        $favorite = Favorite::factory()->forService()->create([
            'service_id' => $service->id,
            'user_id' => User::factory()->create()->id,
        ]);
        $originalBooking = $booking->only(['status', 'payment_status', 'total_price', 'commission_amount', 'provider_net']);
        $originalService = $service->only(['provider_id', 'destination_id', 'category_id', 'name', 'price', 'commission_rate', 'booking_enabled']);

        foreach (['approved', 'rejected', 'inactive', 'pending'] as $target) {
            $this->withToken($token)
                ->patchJson("/api/admin/services/{$service->id}/status", ['status' => $target])
                ->assertOk()
                ->assertJsonPath('data.status', $target);
            $service->refresh();
            $booking->refresh();
            $this->assertSame($target, $service->status);
            $this->assertSame($originalService, $service->only(array_keys($originalService)));
            $this->assertSame($originalBooking, $booking->only(array_keys($originalBooking)));
            $this->assertDatabaseHas('trip_items', ['id' => $tripItem->id, 'service_id' => $service->id, 'booking_id' => $booking->id]);
            $this->assertDatabaseHas('favorites', ['id' => $favorite->id, 'service_id' => $service->id]);
            $this->assertDatabaseHas('providers', ['id' => $provider->id, 'status' => 'approved', 'verification_status' => 'verified']);
            $this->assertDatabaseHas('users', ['id' => $linkedUser->id, 'is_active' => false]);
        }
    }

    public function test_status_endpoint_rejects_unsupported_values_and_unrelated_fields(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('services-status-validation')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $provider = $this->provider($governorate, $category);
        $service = $this->service($provider, $category, ['status' => 'pending']);

        $this->withToken($token)
            ->patchJson("/api/admin/services/{$service->id}/status", ['status' => 'published'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->withToken($token)
            ->patchJson("/api/admin/services/{$service->id}/status", [
                'status' => 'approved',
                'name' => 'Changed service name',
                'price' => 0,
                'provider_id' => 999,
                'booking_enabled' => false,
                'commission_rate' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'provider_id', 'booking_enabled', 'commission_rate']);

        $this->withToken($token)->patchJson('/api/admin/services/999999/status', ['status' => 'approved'])->assertNotFound();
        $this->assertDatabaseHas('services', ['id' => $service->id, 'status' => 'pending', 'name' => $service->name]);
    }

    public function test_services_management_is_limited_to_system_admins(): void
    {
        [$governorate, $category] = $this->taxonomy();
        $provider = $this->provider($governorate, $category);
        $service = $this->service($provider, $category);
        $tokens = [
            User::factory()->contentAdmin()->create()->createToken('services-content-admin')->plainTextToken,
            User::factory()->provider()->create()->createToken('services-provider')->plainTextToken,
            User::factory()->create()->createToken('services-traveler')->plainTextToken,
        ];

        foreach ($tokens as $token) {
            $this->withToken($token)->getJson('/api/admin/services')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/services/{$service->id}")->assertForbidden();
            $this->withToken($token)->patchJson("/api/admin/services/{$service->id}/status", ['status' => 'approved'])->assertForbidden();
        }
    }

    public function test_services_management_api_requires_authentication(): void
    {
        $this->getJson('/api/admin/services')->assertUnauthorized();
        $this->getJson('/api/admin/services/1')->assertUnauthorized();
        $this->patchJson('/api/admin/services/1/status', ['status' => 'approved'])->assertUnauthorized();
    }

    private function taxonomy(): array
    {
        $suffix = uniqid();
        $governorate = Governorate::query()->create(['name' => "Service Gov {$suffix}", 'is_active' => true]);
        $category = Category::query()->create(['kind' => 'service', 'name' => "Service Cat {$suffix}", 'is_active' => true]);
        $destination = Destination::factory()->create(['governorate_id' => $governorate->id, 'category_id' => $category->id]);

        return [$governorate, $category, $destination];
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

    private function service(Provider $provider, Category $category, array $attributes = []): Service
    {
        [, , $destination] = $this->taxonomyForService($provider, $category);
        $service = Service::factory()->create([
            'provider_id' => $provider->id,
            'destination_id' => $destination->id,
            'category_id' => $category->id,
            ...$attributes,
        ]);
        $status = array_intersect_key($attributes, array_flip(['status']));

        if ($status !== []) {
            $service->forceFill($status)->save();
        }

        return $service->refresh();
    }

    private function taxonomyForService(Provider $provider, Category $category): array
    {
        $governorate = Governorate::query()->findOrFail($provider->governorate_id);
        $destination = Destination::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
        ]);

        return [$governorate, $category, $destination];
    }
}
