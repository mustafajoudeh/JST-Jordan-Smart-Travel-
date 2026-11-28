<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Governorate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GovernoratesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_governorates_route_uses_the_dedicated_page(): void
    {
        $this->get('/admin/governorates')
            ->assertOk()
            ->assertSee('data-governorates-page', false)
            ->assertSee('data-form-dialog', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-delete-dialog', false);
    }

    public function test_governorate_listing_supports_search_status_and_pagination(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('governorates-list')->plainTextToken;
        Governorate::factory()->create(['name' => 'Amman', 'description' => 'Capital region']);
        Governorate::factory()->inactive()->create(['name' => 'Aqaba', 'description' => 'Coastal region']);
        Governorate::factory()->create(['name' => 'Irbid']);

        $this->withToken($token)->getJson('/api/admin/governorates?search=region&status=active&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Amman')
            ->assertJsonPath('data.0.is_active', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1);

        $this->withToken($token)->getJson('/api/admin/governorates?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_governorate_details_and_crud_return_the_api_resource(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('governorates-crud')->plainTextToken;
        $existing = Governorate::factory()->create(['name' => 'Ajloun', 'description' => 'Northern highlands']);

        $this->withToken($token)->getJson("/api/admin/governorates/{$existing->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $existing->id)
            ->assertJsonPath('data.name', 'Ajloun')
            ->assertJsonPath('data.related_counts.destinations', 0);

        $this->withToken($token)->postJson('/api/admin/governorates', [
            'name' => 'Madaba',
            'description' => 'Historic town',
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('data.name', 'Madaba');
        $created = Governorate::query()->where('name', 'Madaba')->firstOrFail();

        $this->withToken($token)->putJson("/api/admin/governorates/{$created->id}", [
            'name' => 'Madaba Heritage',
            'description' => 'Updated description',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Madaba Heritage')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('governorates', [
            'id' => $created->id,
            'name' => 'Madaba Heritage',
            'is_active' => false,
        ]);
    }

    public function test_governorate_validation_authorization_and_delete_conflicts_are_preserved(): void
    {
        $adminToken = User::factory()->systemAdmin()->create()->createToken('governorates-validation')->plainTextToken;
        $used = Governorate::factory()->create(['name' => 'Karak']);

        $this->withToken($adminToken)->postJson('/api/admin/governorates', [
            'name' => 'Karak',
            'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('name');

        Destination::factory()->create(['governorate_id' => $used->id]);
        $this->withToken($adminToken)->deleteJson("/api/admin/governorates/{$used->id}")
            ->assertConflict()
            ->assertJsonPath('dependencies.Destinations', 1);
        $this->assertDatabaseHas('governorates', ['id' => $used->id]);

        $unused = Governorate::factory()->create(['name' => 'Tafilah']);
        $this->withToken($adminToken)->deleteJson("/api/admin/governorates/{$unused->id}")->assertNoContent();
        $this->assertDatabaseMissing('governorates', ['id' => $unused->id]);
    }

    public function test_governorate_routes_require_authentication(): void
    {
        $this->getJson('/api/admin/governorates')->assertUnauthorized();
    }

    public function test_governorate_routes_reject_providers(): void
    {
        $token = User::factory()->provider()->create()->createToken('governorates-provider')->plainTextToken;

        $this->withToken($token)->getJson('/api/admin/governorates')->assertForbidden();
    }
}
