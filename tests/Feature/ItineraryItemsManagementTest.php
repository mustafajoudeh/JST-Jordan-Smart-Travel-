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

class ItineraryItemsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_itinerary_items_route_renders_dedicated_admin_page(): void
    {
        $this->get('/admin/itinerary-items')->assertOk()
            ->assertSee('data-page="admin-itinerary-items"', false)
            ->assertSee('data-itinerary-items-page', false)
            ->assertSee('Itinerary items');
    }

    public function test_system_admin_can_filter_items_by_trip_traveler_and_resource_type(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('itinerary-list')->plainTextToken;
        $traveler = User::factory()->create();
        $trip = Trip::factory()->for($traveler, 'user')->create();
        $destination = $this->destination($traveler);
        $target = TripItems::factory()->forDestination()->create(['trip_id' => $trip->id, 'destination_id' => $destination->id, 'day_number' => 2, 'position' => 3, 'start_time' => '11:30:00', 'end_time' => '12:30:00']);
        TripItems::factory()->forDestination()->create(['trip_id' => $trip->id, 'destination_id' => $destination->id, 'day_number' => 3, 'position' => 1]);
        $otherTrip = Trip::factory()->create();
        TripItems::factory()->forDestination()->create(['trip_id' => $otherTrip->id, 'destination_id' => $destination->id, 'day_number' => 1, 'position' => 1]);

        $this->withToken($token)->getJson("/api/admin/itinerary-items?trip_id={$trip->id}&traveler_id={$traveler->id}&resource_type=destination&per_page=1")
            ->assertOk()->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.resource_type', 'destination')
            ->assertJsonPath('data.0.traveler.name', trim($traveler->first_name.' '.$traveler->last_name))
            ->assertJsonPath('data.0.day_number', 2)
            ->assertJsonPath('data.0.position', 3)
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)->getJson("/api/admin/itinerary-items?trip_id={$trip->id}&page=2&per_page=1")
            ->assertOk()->assertJsonPath('meta.current_page', 2)->assertJsonCount(1, 'data');
    }

    public function test_item_details_resolve_resource_trip_schedule_and_safe_booking_summary(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('itinerary-details')->plainTextToken;
        $traveler = User::factory()->create(['email' => 'itinerary-owner@example.test']);
        $trip = Trip::factory()->for($traveler, 'user')->create(['start_date' => '2027-04-10', 'end_date' => '2027-04-15']);
        $destination = $this->destination($traveler);
        $item = TripItems::factory()->forDestination()->create([
            'trip_id' => $trip->id,
            'destination_id' => $destination->id,
            'day_number' => 3,
            'position' => 2,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'notes' => 'Allow time for the visit.',
        ]);

        $this->withToken($token)->getJson("/api/admin/itinerary-items/{$item->id}")->assertOk()
            ->assertJsonPath('data.id', $item->id)
            ->assertJsonPath('data.trip.title', $trip->title)
            ->assertJsonPath('data.traveler.email', 'itinerary-owner@example.test')
            ->assertJsonPath('data.resource.name', $item->destination->name)
            ->assertJsonPath('data.resource_type', 'destination')
            ->assertJsonPath('data.scheduled_date', '2027-04-12')
            ->assertJsonPath('data.start_time', '10:00:00')
            ->assertJsonPath('data.notes', 'Allow time for the visit.')
            ->assertJsonMissingPath('data.booking.payment_status');

        $this->withToken($token)->getJson('/api/admin/itinerary-items/999999')->assertNotFound();
        $this->assertDatabaseHas('trip_items', ['id' => $item->id, 'trip_id' => $trip->id, 'day_number' => 3, 'position' => 2]);
    }

    public function test_itinerary_item_management_is_restricted_to_system_admins(): void
    {
        $item = TripItems::factory()->create();
        foreach ([
            User::factory()->contentAdmin()->create(),
            User::factory()->provider()->create(),
            User::factory()->create(),
        ] as $user) {
            $token = $user->createToken('itinerary-forbidden')->plainTextToken;
            $this->withToken($token)->getJson('/api/admin/itinerary-items')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/itinerary-items/{$item->id}")->assertForbidden();
        }
    }

    public function test_itinerary_item_endpoints_require_authentication_and_reject_invalid_filters(): void
    {
        $this->getJson('/api/admin/itinerary-items')->assertUnauthorized();
        $this->getJson('/api/admin/itinerary-items/1')->assertUnauthorized();
        $token = User::factory()->systemAdmin()->create()->createToken('itinerary-validation')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/itinerary-items?resource_type=experience')->assertUnprocessable()->assertJsonValidationErrors('resource_type');
        $this->withToken($token)->getJson('/api/admin/itinerary-items?sort=booking_id')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->withToken($token)->getJson('/api/admin/itinerary-items?trip_id=999999')->assertUnprocessable()->assertJsonValidationErrors('trip_id');
    }

    private function destination(User $creator): Destination
    {
        $suffix = substr(str_replace('.', '', uniqid('', true)), -8);
        $governorate = Governorate::query()->create(['name' => 'Itinerary region '.$suffix, 'is_active' => true]);
        $category = Category::query()->create(['kind' => 'tourism', 'name' => 'Itinerary type '.$suffix, 'is_active' => true]);

        return Destination::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'created_by' => $creator->id,
        ]);
    }
}
