<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Governorate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestinationsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_destinations_route_uses_the_dedicated_page(): void
    {
        $this->get('/admin/destinations')
            ->assertOk()
            ->assertSee('data-page="admin-destinations"', false)
            ->assertSee('data-destinations-page', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-status-dialog', false);
    }

    public function test_listing_supports_admin_data_search_filters_sorting_and_pagination(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $token = $admin->createToken('destinations-list')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $published = $this->destination($governorate, $category, ['name' => 'Wadi Rum camp', 'status' => 'published']);
        $this->destination($governorate, $category, ['name' => 'Wadi Rum reserve', 'status' => 'inactive']);
        $this->destination($governorate, $category, ['name' => 'Petra viewpoint', 'status' => 'draft']);

        $this->withToken($token)->getJson('/api/destinations?search=Wadi&status=published&governorate_id='.$governorate->id.'&category_id='.$category->id.'&sort=name&direction=asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.0.governorate.name', $governorate->name)
            ->assertJsonPath('data.0.category.name', $category->name)
            ->assertJsonPath('data.0.status', 'published')
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)->getJson('/api/destinations?per_page=1&page=2&sort=status&direction=desc')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_details_include_destination_resource_relationships(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $token = $admin->createToken('destination-details')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $destination = $this->destination($governorate, $category, [
            'name' => 'Amman citadel',
            'description' => 'A hilltop historic site.',
            'opening_hours' => ['monday' => '09:00–17:00'],
            'source_url' => 'https://example.test/amman-citadel',
            'status' => 'published',
            'created_by' => $admin->id,
        ]);

        $this->withToken($token)->getJson("/api/destinations/{$destination->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $destination->id)
            ->assertJsonPath('data.description', 'A hilltop historic site.')
            ->assertJsonPath('data.governorate.name', $governorate->name)
            ->assertJsonPath('data.category.name', $category->name)
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.visit_info.opening_hours.monday', '09:00–17:00')
            ->assertJsonPath('data.source.url', 'https://example.test/amman-citadel')
            ->assertJsonPath('data.creator.name', $admin->name)
            ->assertJsonPath('data.location.latitude', 31.95);

        $this->withToken($token)->getJson('/api/destinations/999999')->assertNotFound();
    }

    public function test_travelers_only_list_and_view_published_destinations(): void
    {
        $traveler = User::factory()->create();
        $token = $traveler->createToken('traveler-destinations')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $published = $this->destination($governorate, $category, ['name' => 'Published place', 'status' => 'published']);
        $draft = $this->destination($governorate, $category, ['name' => 'Draft place', 'status' => 'draft']);
        $this->destination($governorate, $category, ['name' => 'Inactive place', 'status' => 'inactive']);

        $this->withToken($token)->getJson('/api/destinations?status=all&per_page=50')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('meta.total', 1);
        $this->withToken($token)->getJson("/api/destinations/{$published->id}")->assertOk();
        $this->withToken($token)->getJson("/api/destinations/{$draft->id}")->assertNotFound();
    }

    public function test_system_admin_can_update_published_and_inactive_statuses(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('destination-status-system-admin')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $destination = $this->destination($governorate, $category, ['status' => 'published']);

        $this->withToken($token)->patchJson("/api/admin/destinations/{$destination->id}/status", ['status' => 'inactive'])
            ->assertOk()->assertJsonPath('data.status', 'inactive');
        $this->assertDatabaseHas('destinations', ['id' => $destination->id, 'status' => 'inactive']);

        $this->withToken($token)->patchJson("/api/admin/destinations/{$destination->id}/status", ['status' => 'published'])
            ->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_content_admin_can_update_destination_status(): void
    {
        $token = User::factory()->contentAdmin()->create()->createToken('destination-status-content-admin')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $destination = $this->destination($governorate, $category, ['status' => 'inactive']);

        $this->withToken($token)->patchJson("/api/admin/destinations/{$destination->id}/status", ['status' => 'published'])
            ->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_status_updates_reject_invalid_or_unsupported_transitions(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('destination-status-validation')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $published = $this->destination($governorate, $category, ['name' => 'Published destination', 'status' => 'published']);
        $draft = $this->destination($governorate, $category, ['name' => 'Draft destination', 'status' => 'draft']);

        $this->withToken($token)->patchJson("/api/admin/destinations/{$published->id}/status", ['status' => 'draft'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->withToken($token)->patchJson("/api/admin/destinations/{$published->id}/status", ['status' => 'published'])
            ->assertConflict();
        $this->withToken($token)->patchJson("/api/admin/destinations/{$draft->id}/status", ['status' => 'published'])
            ->assertUnprocessable();
        $this->withToken($token)->patchJson('/api/admin/destinations/999999/status', ['status' => 'published'])
            ->assertNotFound();
        $this->assertDatabaseHas('destinations', ['id' => $draft->id, 'status' => 'draft']);
    }

    public function test_status_endpoint_requires_authentication(): void
    {
        $this->patchJson('/api/admin/destinations/1/status', ['status' => 'published'])->assertUnauthorized();
    }

    public function test_provider_cannot_update_destination_publication_status(): void
    {
        $provider = User::factory()->provider()->create();
        $token = $provider->createToken('provider-destination-status')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $destination = $this->destination($governorate, $category, ['created_by' => $provider->id, 'status' => 'draft']);
        $payload = $this->updatePayload($destination);

        $this->withToken($token)->putJson("/api/provider/destinations/{$destination->id}", $payload)
            ->assertOk()->assertJsonPath('data.status', 'draft');

        $this->withToken($token)->putJson("/api/provider/destinations/{$destination->id}", [
            ...$payload,
            'status' => 'published',
        ])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertDatabaseHas('destinations', ['id' => $destination->id, 'status' => 'draft']);

        $this->withToken($token)->patchJson("/api/admin/destinations/{$destination->id}/status", ['status' => 'published'])
            ->assertForbidden();
    }

    public function test_travelers_cannot_update_destination_publication_status(): void
    {
        $token = User::factory()->create()->createToken('traveler-destination-status')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $destination = $this->destination($governorate, $category, ['status' => 'inactive']);

        $this->withToken($token)->patchJson("/api/admin/destinations/{$destination->id}/status", ['status' => 'published'])->assertForbidden();
    }

    public function test_provider_destination_create_list_and_delete_operations_remain_available(): void
    {
        $provider = User::factory()->provider()->create();
        $token = $provider->createToken('provider-destination-regression')->plainTextToken;
        [$governorate, $category] = $this->taxonomy();
        $payload = [
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'name' => 'Provider created destination',
            'description' => 'A provider submitted destination.',
            'latitude' => 31.95,
            'longitude' => 35.91,
            'source_type' => 'curated',
            'status' => 'draft',
        ];

        $created = $this->withToken($token)->postJson('/api/provider/destinations', $payload)
            ->assertCreated()->assertJsonPath('data.status', 'draft');
        $destinationId = $created->json('data.id');
        $this->assertDatabaseHas('destinations', ['id' => $destinationId, 'created_by' => $provider->id]);

        $this->withToken($token)->getJson('/api/destinations?search=Provider%20created')
            ->assertOk()->assertJsonPath('data.0.id', $destinationId);
        $this->withToken($token)->deleteJson("/api/provider/destinations/{$destinationId}")->assertNoContent();
        $this->assertDatabaseMissing('destinations', ['id' => $destinationId]);
    }

    private function taxonomy(): array
    {
        $governorate = Governorate::query()->create(['name' => 'Amman', 'is_active' => true]);
        $category = Category::query()->create(['kind' => 'tourism', 'name' => 'Historical', 'is_active' => true]);

        return [$governorate, $category];
    }

    private function destination(Governorate $governorate, Category $category, array $attributes = []): Destination
    {
        return Destination::factory()->create([
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
            'name' => 'Jordan place '.uniqid('', true),
            'latitude' => '31.950000',
            'longitude' => '35.910000',
            ...$attributes,
        ]);
    }

    private function updatePayload(Destination $destination): array
    {
        return [
            'governorate_id' => $destination->governorate_id,
            'category_id' => $destination->category_id,
            'name' => $destination->name.' updated',
            'description' => $destination->description,
            'latitude' => $destination->latitude,
            'longitude' => $destination->longitude,
            'address' => $destination->address,
            'suggested_duration_min' => $destination->suggested_duration_min,
            'estimated_cost' => $destination->estimated_cost,
            'opening_hours' => $destination->opening_hours,
            'tags' => $destination->tags,
            'source_type' => $destination->source_type,
            'source_url' => $destination->source_url,
            'last_verified_at' => $destination->last_verified_at?->toDateString(),
            'status' => $destination->status,
        ];
    }
}
