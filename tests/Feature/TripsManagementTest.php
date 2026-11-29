<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\TripItems;
use App\Models\User;
use App\Models\Destination;
use App\Models\Governorate;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_trips_route_renders_dedicated_admin_page(): void
    {
        $this->get('/admin/trips')->assertOk()
            ->assertSee('data-page="admin-trips"', false)
            ->assertSee('data-trips-page', false)
            ->assertSee('Trips');
    }

    public function test_system_admin_can_search_filter_and_paginate_trips(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('trips-list')->plainTextToken;
        $traveler = User::factory()->create(['first_name' => 'Layla', 'last_name' => 'Haddad']);
        $target = Trip::factory()->for($traveler, 'user')->saved()->create(['title' => 'Southern desert journey']);
        Trip::factory()->create(['title' => 'Capital weekend']);

        $this->withToken($token)->getJson('/api/admin/trips?search=Layla%20Haddad&status=saved&per_page=1')
            ->assertOk()->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.traveler.name', 'Layla Haddad')
            ->assertJsonPath('data.0.status', 'saved')
            ->assertJsonPath('meta.total', 1);

        Trip::factory()->count(11)->create();
        $this->withToken($token)->getJson('/api/admin/trips?sort=title&direction=asc&per_page=5&page=2')
            ->assertOk()->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.per_page', 5)
            ->assertJsonCount(5, 'data');
    }

    public function test_trip_details_include_safe_traveler_and_ordered_itinerary_data(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('trips-details')->plainTextToken;
        $traveler = User::factory()->create(['email' => 'trip-owner@example.test']);
        $trip = Trip::factory()->for($traveler, 'user')->create(['title' => 'A carefully planned trip']);
        $destination = $this->destination($traveler);
        $first = TripItems::factory()->forDestination()->create(['trip_id' => $trip->id, 'destination_id' => $destination->id, 'day_number' => 1, 'position' => 1, 'start_time' => '09:00:00']);
        TripItems::factory()->forDestination()->create(['trip_id' => $trip->id, 'destination_id' => $destination->id, 'day_number' => 2, 'position' => 1]);

        $this->withToken($token)->getJson("/api/admin/trips/{$trip->id}")->assertOk()
            ->assertJsonPath('data.title', 'A carefully planned trip')
            ->assertJsonPath('data.traveler.email', 'trip-owner@example.test')
            ->assertJsonPath('data.itinerary_items_count', 2)
            ->assertJsonPath('data.itinerary_items.0.id', $first->id)
            ->assertJsonPath('data.itinerary_items.0.resource_type', 'destination')
            ->assertJsonMissingPath('data.traveler.password_hash')
            ->assertJsonMissingPath('data.traveler.tokens');

        $this->withToken($token)->getJson('/api/admin/trips/999999')->assertNotFound();
        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'user_id' => $traveler->id]);
        $this->assertDatabaseHas('trip_items', ['id' => $first->id, 'trip_id' => $trip->id, 'day_number' => 1, 'position' => 1]);
    }

    public function test_trip_management_is_restricted_to_system_admins(): void
    {
        $trip = Trip::factory()->create();
        foreach ([
            User::factory()->contentAdmin()->create(),
            User::factory()->provider()->create(),
            User::factory()->create(),
        ] as $user) {
            $token = $user->createToken('trip-forbidden')->plainTextToken;
            $this->withToken($token)->getJson('/api/admin/trips')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/trips/{$trip->id}")->assertForbidden();
        }
    }

    public function test_trip_admin_endpoints_require_authentication_and_validate_filters(): void
    {
        $this->getJson('/api/admin/trips')->assertUnauthorized();
        $this->getJson('/api/admin/trips/1')->assertUnauthorized();
        $token = User::factory()->systemAdmin()->create()->createToken('trip-validation')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/trips?status=cancelled')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->withToken($token)->getJson('/api/admin/trips?sort=password_hash')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->withToken($token)->getJson('/api/admin/trips?start_from=2026-12-20&start_to=2026-12-01')->assertUnprocessable()->assertJsonValidationErrors('start_to');
    }

    private function destination(User $creator): Destination
    {
        $suffix = substr(str_replace('.', '', uniqid('', true)), -8);
        $governorate = Governorate::query()->create(['name' => 'Trip region '.$suffix, 'is_active' => true]);
        $category = Category::query()->create(['kind' => 'tourism', 'name' => 'Trip type '.$suffix, 'is_active' => true]);

        return Destination::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'created_by' => $creator->id,
        ]);
    }
}
