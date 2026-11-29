<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Event;
use App\Models\Governorate;
use App\Models\Trip;
use App\Models\TripItems;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_route_renders_the_dedicated_management_page(): void
    {
        $this->get('/admin/events')
            ->assertOk()
            ->assertSee('data-page="admin-events"', false)
            ->assertSee('data-events-page', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-status-dialog', false)
            ->assertSee('All event types')
            ->assertSee('Events</span>', false);
    }

    public function test_system_admin_can_search_filter_sort_and_paginate_events(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('events-list')->plainTextToken;
        [$governorate, $category] = $this->location('Event Gov Listing');
        $destination = $this->destination($governorate, $category, 'Event Destination Listing');
        $event = $this->event($governorate, [
            'destination_id' => $destination->id,
            'name' => 'Petra winter arts festival',
            'event_type' => 'festival',
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-12',
        ]);
        $this->event($governorate, ['name' => 'Petra spring exhibition', 'event_type' => 'exhibition']);
        [$otherGovernorate] = $this->location('Event Gov Other');
        $this->event($otherGovernorate, ['name' => 'Aqaba food market', 'event_type' => 'food_art']);

        $this->withToken($token)
            ->getJson('/api/admin/events?search=Petra&status=draft&event_type=festival&governorate_id='.$governorate->id.'&destination_id='.$destination->id.'&date_from=2027-01-11&date_to=2027-01-11&sort=start_date&direction=asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $event->id)
            ->assertJsonPath('data.0.name', 'Petra winter arts festival')
            ->assertJsonPath('data.0.destination.name', $destination->name)
            ->assertJsonPath('data.0.governorate.name', $governorate->name)
            ->assertJsonPath('data.0.event_type', 'festival')
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)
            ->getJson('/api/admin/events?sort=name&direction=asc&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');

        $this->withToken($token)
            ->getJson('/api/admin/events?date_from=2027-02-01&date_to=2027-01-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');
    }

    public function test_system_admin_and_content_admin_can_view_event_details_safely(): void
    {
        [$governorate, $category] = $this->location('Event Gov Details');
        $destination = $this->destination($governorate, $category, 'Event Destination Details');
        $event = $this->event($governorate, [
            'destination_id' => $destination->id,
            'name' => 'Jerash cultural evening',
            'description' => 'A local music and heritage gathering.',
            'event_type' => 'cultural',
            'start_date' => '2027-05-04',
            'end_date' => '2027-05-04',
            'start_time' => '18:30:00',
            'end_time' => '21:00:00',
            'source_url' => 'https://events.example.test/jerash',
        ]);
        $tokens = [
            User::factory()->systemAdmin()->create()->createToken('events-details-admin')->plainTextToken,
            User::factory()->contentAdmin()->create()->createToken('events-details-content')->plainTextToken,
        ];

        foreach ($tokens as $token) {
            $this->withToken($token)
                ->getJson("/api/admin/events/{$event->id}")
                ->assertOk()
                ->assertJsonPath('data.id', $event->id)
                ->assertJsonPath('data.name', 'Jerash cultural evening')
                ->assertJsonPath('data.destination.id', $destination->id)
                ->assertJsonPath('data.governorate.name', $governorate->name)
                ->assertJsonPath('data.start_date', '2027-05-04')
                ->assertJsonPath('data.start_time', '18:30:00')
                ->assertJsonPath('data.publication_ready', true)
                ->assertJsonMissingPath('data.created_by')
                ->assertJsonMissingPath('data.creator')
                ->assertJsonMissingPath('data.provider');
        }

        $withoutDestination = $this->event($governorate, ['destination_id' => null, 'venue_name' => null]);
        $this->withToken($tokens[0])
            ->getJson("/api/admin/events/{$withoutDestination->id}")
            ->assertOk()
            ->assertJsonPath('data.destination', null)
            ->assertJsonPath('data.publication_ready', false);
        $this->withToken($tokens[0])->getJson('/api/admin/events/999999')->assertNotFound();
    }

    public function test_content_admin_can_moderate_event_status_without_changing_related_records(): void
    {
        $contentToken = User::factory()->contentAdmin()->create()->createToken('events-content-status')->plainTextToken;
        $systemToken = User::factory()->systemAdmin()->create()->createToken('events-system-status')->plainTextToken;
        [$governorate, $category] = $this->location('Event Gov Status');
        $destination = $this->destination($governorate, $category, 'Event Destination Status', ['status' => 'published']);
        $event = $this->event($governorate, [
            'destination_id' => $destination->id,
            'name' => 'Aqaba national celebration',
            'description' => 'Original event details remain unchanged.',
            'start_date' => '2027-06-01',
            'end_date' => '2027-06-02',
            'start_time' => '17:00:00',
            'venue_name' => null,
        ]);
        $trip = Trip::factory()->create();
        $tripItem = TripItems::factory()->forEvent()->create([
            'trip_id' => $trip->id,
            'event_id' => $event->id,
            'destination_id' => null,
        ]);
        $eventFields = ['name', 'description', 'governorate_id', 'destination_id', 'event_type', 'start_date', 'end_date', 'start_time', 'end_time', 'venue_name', 'latitude', 'longitude', 'source_url'];
        $originalEvent = collect($eventFields)->mapWithKeys(fn (string $field) => [$field => $event->getRawOriginal($field)])->all();

        $this->withToken($contentToken)
            ->patchJson("/api/admin/events/{$event->id}/status", ['status' => 'published'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertDatabaseHas('events', ['id' => $event->id, 'status' => 'draft']);

        $event->forceFill(['source_url' => 'https://events.example.test/aqaba-celebration'])->save();
        $event->refresh();
        $originalEvent = collect($eventFields)->mapWithKeys(fn (string $field) => [$field => $event->getRawOriginal($field)])->all();

        $this->withToken($systemToken)
            ->patchJson("/api/admin/events/{$event->id}/status", ['status' => 'inactive'])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');

        foreach (['published', 'inactive', 'draft'] as $status) {
            $this->withToken($contentToken)
                ->patchJson("/api/admin/events/{$event->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('data.status', $status);
            $event->refresh();
            $this->assertSame($status, $event->status);
            $this->assertSame($originalEvent, collect($eventFields)->mapWithKeys(fn (string $field) => [$field => $event->getRawOriginal($field)])->all());
            $this->assertDatabaseHas('destinations', ['id' => $destination->id, 'status' => 'published']);
            $this->assertDatabaseHas('trip_items', ['id' => $tripItem->id, 'event_id' => $event->id]);
        }
    }

    public function test_event_status_endpoint_rejects_unsupported_and_additional_fields(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('events-status-validation')->plainTextToken;
        [$governorate] = $this->location('Event Gov Validation');
        $event = $this->event($governorate);

        $this->withToken($token)
            ->patchJson("/api/admin/events/{$event->id}/status", ['status' => 'pending'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->withToken($token)
            ->patchJson("/api/admin/events/{$event->id}/status", [
                'status' => 'inactive',
                'name' => 'Changed event name',
                'destination_id' => null,
                'governorate_id' => 999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'destination_id', 'governorate_id']);

        $this->withToken($token)->patchJson('/api/admin/events/999999/status', ['status' => 'inactive'])->assertNotFound();
        $this->assertDatabaseHas('events', ['id' => $event->id, 'name' => $event->name, 'status' => 'draft']);
    }

    public function test_event_management_authorization_matches_content_moderation_roles(): void
    {
        [$governorate] = $this->location('Event Gov Access');
        $event = $this->event($governorate);
        $tokens = [
            User::factory()->provider()->create()->createToken('events-provider')->plainTextToken,
            User::factory()->create()->createToken('events-traveler')->plainTextToken,
        ];

        foreach ($tokens as $token) {
            $this->withToken($token)->getJson('/api/admin/events')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/events/{$event->id}")->assertForbidden();
            $this->withToken($token)->patchJson("/api/admin/events/{$event->id}/status", ['status' => 'inactive'])->assertForbidden();
        }
    }

    public function test_event_admin_endpoints_require_authentication_and_public_destination_access_remains_available(): void
    {
        $this->getJson('/api/admin/events')->assertUnauthorized();
        $this->getJson('/api/admin/events/1')->assertUnauthorized();
        $this->patchJson('/api/admin/events/1/status', ['status' => 'inactive'])->assertUnauthorized();

        [$governorate, $category] = $this->location('Event Gov Public Regression');
        $destination = $this->destination($governorate, $category, 'Event Public Destination', ['status' => 'published']);
        $travelerToken = User::factory()->create()->createToken('events-public-destinations')->plainTextToken;
        $this->withToken($travelerToken)
            ->getJson('/api/destinations?search=Event%20Public%20Destination')
            ->assertOk()
            ->assertJsonPath('data.0.id', $destination->id);
    }

    private function location(string $prefix): array
    {
        $suffix = substr(str_replace('.', '', uniqid('', true)), -8);
        $governorate = Governorate::query()->create([
            'name' => $prefix.' '.$suffix,
            'is_active' => true,
        ]);
        $category = Category::query()->create([
            'kind' => 'tourism',
            'name' => 'Event category '.$suffix,
            'is_active' => true,
        ]);

        return [$governorate, $category];
    }

    private function destination(Governorate $governorate, Category $category, string $name, array $attributes = []): Destination
    {
        $destination = Destination::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'name' => $name.' '.uniqid('', true),
            ...$attributes,
        ]);

        return $destination;
    }

    private function event(Governorate $governorate, array $attributes = []): Event
    {
        return Event::factory()->create([
            'governorate_id' => $governorate->id,
            'name' => 'Event fixture '.uniqid('', true),
            ...$attributes,
        ]);
    }
}
