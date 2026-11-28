<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_route_uses_the_dedicated_page(): void
    {
        $this->get('/admin/categories')
            ->assertOk()
            ->assertSee('data-categories-page', false)
            ->assertSee('data-form-dialog', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-delete-dialog', false);
    }

    public function test_category_listing_supports_search_kind_status_and_pagination(): void
    {
        $token = User::factory()->contentAdmin()->create()->createToken('categories-list')->plainTextToken;
        Category::query()->create(['kind' => 'tourism', 'name' => 'Jordan heritage', 'description' => 'Historic places', 'is_active' => true]);
        Category::query()->create(['kind' => 'service', 'name' => 'Local transport', 'description' => 'Getting around', 'is_active' => true]);
        Category::query()->create(['kind' => 'tourism', 'name' => 'Inactive heritage', 'description' => 'Historic places', 'is_active' => false]);

        $this->withToken($token)->getJson('/api/admin/categories?search=heritage&kind=tourism&status=active&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Jordan heritage')
            ->assertJsonPath('data.0.kind', 'tourism')
            ->assertJsonPath('data.0.is_active', true)
            ->assertJsonPath('data.0.id', Category::query()->where('name', 'Jordan heritage')->value('id'))
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)->getJson('/api/admin/categories?per_page=1&page=2&sort=kind&direction=desc')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_category_details_create_and_update_use_the_existing_resource_and_validation(): void
    {
        $token = User::factory()->contentAdmin()->create()->createToken('categories-crud')->plainTextToken;
        $existing = Category::query()->create(['kind' => 'tourism', 'name' => 'Architecture', 'description' => 'Built heritage', 'is_active' => true]);

        $this->withToken($token)->getJson("/api/admin/categories/{$existing->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $existing->id)
            ->assertJsonPath('data.kind', 'tourism')
            ->assertJsonPath('data.related_counts.destinations', 0)
            ->assertJsonPath('data.related_counts.travelers', 0);

        $this->withToken($token)->postJson('/api/admin/categories', [
            'kind' => 'service',
            'name' => 'Local transport',
            'description' => 'Move around Jordan',
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('data.kind', 'service');
        $created = Category::query()->where('name', 'Local transport')->firstOrFail();

        $this->withToken($token)->putJson("/api/admin/categories/{$created->id}", [
            'kind' => 'tourism',
            'name' => 'Local transport experiences',
            'description' => null,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Local transport experiences')
            ->assertJsonPath('data.kind', 'tourism')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.is_active', false);

        $this->withToken($token)->postJson('/api/admin/categories', [
            'kind' => 'invalid',
            'name' => '',
            'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['kind', 'name']);

        $this->assertDatabaseHas('categories', ['id' => $created->id, 'kind' => 'tourism', 'is_active' => false]);
    }

    public function test_category_relationships_protect_type_changes_and_deletion(): void
    {
        $token = User::factory()->contentAdmin()->create()->createToken('categories-dependencies')->plainTextToken;
        $used = Category::query()->create(['kind' => 'tourism', 'name' => 'Nature and trails', 'is_active' => true]);
        Activity::factory()->create(['category_id' => $used->id]);

        $this->withToken($token)->putJson("/api/admin/categories/{$used->id}", [
            'kind' => 'service',
            'name' => 'Nature guide services',
            'is_active' => true,
        ])->assertConflict()
            ->assertJsonPath('dependencies.Activities', 1);

        $this->withToken($token)->deleteJson("/api/admin/categories/{$used->id}")
            ->assertConflict()
            ->assertJsonPath('dependencies.Activities', 1);
        $this->assertDatabaseHas('categories', ['id' => $used->id]);

        $unused = Category::query()->create(['kind' => 'service', 'name' => 'Unused classification', 'is_active' => true]);
        $this->withToken($token)->deleteJson("/api/admin/categories/{$unused->id}")->assertNoContent();
        $this->assertDatabaseMissing('categories', ['id' => $unused->id]);
    }

    public function test_category_routes_require_authentication_and_reject_providers(): void
    {
        $this->getJson('/api/admin/categories')->assertUnauthorized();
    }

    public function test_category_routes_allow_content_admins(): void
    {
        $token = User::factory()->contentAdmin()->create()->createToken('categories-content-admin')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/categories')->assertOk();
    }

    public function test_category_routes_reject_provider_role(): void
    {
        $token = User::factory()->provider()->create()->createToken('categories-provider')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/categories')->assertForbidden();
    }
}
