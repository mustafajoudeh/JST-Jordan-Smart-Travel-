<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Governorate;
use App\Models\Media;
use App\Models\Trip;
use App\Models\TripItems;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivitiesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_activities_route_renders_the_dedicated_management_page(): void
    {
        $this->get('/admin/activities')
            ->assertOk()
            ->assertSee('data-page="admin-activities"', false)
            ->assertSee('data-activities-page', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-status-dialog', false)
            ->assertSee('All statuses')
            ->assertSee('Activities</span>', false);
    }

    public function test_system_admin_can_search_filter_sort_and_paginate_activities(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('activities-list')->plainTextToken;
        [$governorate, $category] = $this->location('Activity Listing');
        $destination = $this->destination($governorate, $category, 'Petra activity destination');
        $target = $this->activity($destination, $category, [
            'name' => 'Petra sunrise walk',
            'description' => 'A calm start to the day among the rose-colored facades.',
            'estimated_cost' => '12.50',
            'status' => 'published',
        ]);
        $this->activity($destination, $category, ['name' => 'Petra evening viewpoint', 'status' => 'draft']);
        [$otherGovernorate, $otherCategory] = $this->location('Activity Other');
        $otherDestination = $this->destination($otherGovernorate, $otherCategory, 'Aqaba activity destination');
        $this->activity($otherDestination, $otherCategory, ['name' => 'Aqaba family swim', 'status' => 'inactive']);

        $this->withToken($token)
            ->getJson('/api/admin/activities?search=Petra&status=published&destination_id='.$destination->id.'&category_id='.$category->id.'&sort=estimated_cost&direction=asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.name', 'Petra sunrise walk')
            ->assertJsonPath('data.0.destination.name', $destination->name)
            ->assertJsonPath('data.0.category.name', $category->name)
            ->assertJsonPath('data.0.estimated_cost', 12.5)
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)
            ->getJson('/api/admin/activities?sort=name&direction=asc&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_system_admin_can_view_details_and_nullable_activity_fields_safely(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('activities-details')->plainTextToken;
        [$governorate, $category] = $this->location('Activity Details');
        $destination = $this->destination($governorate, $category, 'Details destination', ['status' => 'published']);
        $activity = $this->activity($destination, $category, [
            'name' => 'The old city walk',
            'description' => 'A guided walk through the old city lanes.',
            'duration_min' => null,
            'estimated_cost' => null,
            'available_times' => ['morning' => ['08:00', '10:00'], 'evening' => ['17:00']],
            'source_type' => 'official',
            'source_url' => 'https://activities.example.test/old-city-walk',
            'last_verified_at' => '2026-10-12',
            'status' => 'published',
        ]);
        $trip = Trip::factory()->create();
        TripItems::factory()->forActivity()->create([
            'trip_id' => $trip->id,
            'activity_id' => $activity->id,
            'destination_id' => null,
        ]);
        Storage::fake('public');
        Storage::disk('public')->put('activity-media/detail.png', 'image-bytes');
        Media::factory()->forExistingPublicFile('activity-media/detail.png')->forActivity()->create([
            'activity_id' => $activity->id,
            'uploaded_by' => User::factory()->create()->id,
        ]);

        $this->withToken($token)
            ->getJson("/api/admin/activities/{$activity->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $activity->id)
            ->assertJsonPath('data.name', 'The old city walk')
            ->assertJsonPath('data.destination.name', $destination->name)
            ->assertJsonPath('data.destination.governorate.name', $governorate->name)
            ->assertJsonPath('data.destination.status', 'published')
            ->assertJsonPath('data.category.name', $category->name)
            ->assertJsonPath('data.category.kind', 'tourism')
            ->assertJsonPath('data.category.is_active', true)
            ->assertJsonPath('data.duration_min', null)
            ->assertJsonPath('data.estimated_cost', null)
            ->assertJsonPath('data.related_counts.trip_items', 1)
            ->assertJsonPath('data.related_counts.media', 1)
            ->assertJsonMissingPath('data.created_by')
            ->assertJsonMissingPath('data.creator')
            ->assertJsonMissingPath('data.file_path')
            ->assertJsonMissingPath('data.password_hash');

        $this->withToken($token)->getJson('/api/admin/activities/999999')->assertNotFound();
    }

    public function test_activity_status_changes_modify_only_status_and_preserve_related_records(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('activities-status')->plainTextToken;
        [$governorate, $category] = $this->location('Activity Status');
        $destination = $this->destination($governorate, $category, 'Status destination', ['status' => 'published']);
        $creator = User::factory()->create(['is_active' => true]);
        $activity = $this->activity($destination, $category, [
            'created_by' => $creator->id,
            'name' => 'Family visit to the museum',
            'description' => 'Original activity description.',
            'duration_min' => 90,
            'estimated_cost' => '18.50',
            'available_times' => ['morning' => ['09:00']],
            'status' => 'draft',
        ]);
        $trip = Trip::factory()->create();
        $tripItem = TripItems::factory()->forActivity()->create([
            'trip_id' => $trip->id,
            'activity_id' => $activity->id,
            'destination_id' => null,
        ]);
        Storage::fake('public');
        Storage::disk('public')->put('activity-media/status.png', 'image-bytes');
        $media = Media::factory()->forExistingPublicFile('activity-media/status.png')->forActivity()->create([
            'activity_id' => $activity->id,
            'uploaded_by' => $creator->id,
        ]);
        $fields = ['destination_id', 'category_id', 'name', 'description', 'duration_min', 'estimated_cost', 'available_times', 'source_type', 'source_url', 'last_verified_at', 'created_by'];
        $original = collect($fields)->mapWithKeys(fn (string $field) => [$field => $activity->getRawOriginal($field)])->all();

        foreach (['published', 'inactive', 'draft'] as $status) {
            $this->withToken($token)
                ->patchJson("/api/admin/activities/{$activity->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('data.status', $status);
            $activity->refresh();
            $this->assertSame($status, $activity->status);
            $this->assertSame($original, collect($fields)->mapWithKeys(fn (string $field) => [$field => $activity->getRawOriginal($field)])->all());
            $this->assertDatabaseHas('destinations', ['id' => $destination->id, 'status' => 'published']);
            $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_active' => true]);
            $this->assertDatabaseHas('users', ['id' => $creator->id, 'is_active' => true]);
            $this->assertDatabaseHas('trip_items', ['id' => $tripItem->id, 'activity_id' => $activity->id]);
            $this->assertDatabaseHas('media', ['id' => $media->id, 'activity_id' => $activity->id]);
        }
    }

    public function test_activity_status_endpoint_rejects_unknown_values_and_extra_fields(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('activities-status-validation')->plainTextToken;
        [$governorate, $category] = $this->location('Activity Validation');
        $destination = $this->destination($governorate, $category, 'Validation destination');
        $activity = $this->activity($destination, $category);

        $this->withToken($token)
            ->patchJson("/api/admin/activities/{$activity->id}/status", ['status' => 'pending'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->withToken($token)
            ->patchJson("/api/admin/activities/{$activity->id}/status", [
                'status' => 'published',
                'name' => 'Changed name',
                'description' => 'Changed description',
                'destination_id' => 999,
                'category_id' => 999,
                'created_by' => 999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'description', 'destination_id', 'category_id', 'created_by']);

        $this->withToken($token)->patchJson('/api/admin/activities/999999/status', ['status' => 'inactive'])->assertNotFound();
        $this->assertDatabaseHas('activities', ['id' => $activity->id, 'status' => 'draft', 'name' => $activity->name]);
    }

    public function test_activity_management_is_restricted_to_system_admins(): void
    {
        [$governorate, $category] = $this->location('Activity Access');
        $destination = $this->destination($governorate, $category, 'Access destination');
        $activity = $this->activity($destination, $category);
        $tokens = [
            User::factory()->contentAdmin()->create()->createToken('activities-content-admin')->plainTextToken,
            User::factory()->provider()->create()->createToken('activities-provider')->plainTextToken,
            User::factory()->create()->createToken('activities-traveler')->plainTextToken,
        ];

        foreach ($tokens as $token) {
            $this->withToken($token)->getJson('/api/admin/activities')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/activities/{$activity->id}")->assertForbidden();
            $this->withToken($token)->patchJson("/api/admin/activities/{$activity->id}/status", ['status' => 'inactive'])->assertForbidden();
        }
    }

    public function test_activity_admin_endpoints_require_authentication(): void
    {
        $this->getJson('/api/admin/activities')->assertUnauthorized();
        $this->getJson('/api/admin/activities/1')->assertUnauthorized();
        $this->patchJson('/api/admin/activities/1/status', ['status' => 'inactive'])->assertUnauthorized();
    }

    private function location(string $label): array
    {
        $suffix = substr(str_replace('.', '', uniqid('', true)), -8);
        $governorate = Governorate::query()->create([
            'name' => $label.' '.$suffix,
            'is_active' => true,
        ]);
        $category = Category::query()->create([
            'kind' => 'tourism',
            'name' => 'Activity category '.$suffix,
            'is_active' => true,
        ]);

        return [$governorate, $category];
    }

    private function destination(Governorate $governorate, Category $category, string $label, array $attributes = []): Destination
    {
        return Destination::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'name' => $label.' '.uniqid('', true),
            ...$attributes,
        ]);
    }

    private function activity(Destination $destination, Category $category, array $attributes = []): Activity
    {
        $activity = Activity::factory()->create([
            'destination_id' => $destination->id,
            'category_id' => $category->id,
            'name' => 'Activity fixture '.uniqid('', true),
            ...$attributes,
        ]);
        $status = array_intersect_key($attributes, array_flip(['status']));

        if ($status !== []) {
            $activity->forceFill($status)->save();
        }

        return $activity->refresh();
    }
}
