<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Experience;
use App\Models\Favorite;
use App\Models\Governorate;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExperiencesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_experiences_route_renders_the_dedicated_management_page(): void
    {
        $this->get('/admin/experiences')
            ->assertOk()
            ->assertSee('data-page="admin-experiences"', false)
            ->assertSee('data-experiences-page', false)
            ->assertSee('data-details-dialog', false)
            ->assertSee('data-status-dialog', false)
            ->assertSee('All statuses')
            ->assertSee('Experiences</span>', false);
    }

    public function test_authorized_administrators_can_search_filter_sort_and_paginate_experiences(): void
    {
        $token = User::factory()->contentAdmin()->create()->createToken('experiences-list')->plainTextToken;
        [$governorate, $category] = $this->location('Experience Listing');
        $destination = $this->destination($governorate, $category, 'Listing Petra destination');
        $target = $this->experience($destination, [
            'title' => 'Petra at first light',
            'body' => 'A quiet morning among the rose-colored facades.',
            'rating' => 5,
            'status' => 'approved',
        ]);
        $this->experience($destination, ['title' => 'Petra with my family', 'status' => 'pending']);
        [$otherGovernorate, $otherCategory] = $this->location('Experience Other');
        $otherDestination = $this->destination($otherGovernorate, $otherCategory, 'Aqaba shoreline');
        $this->experience($otherDestination, ['title' => 'Aqaba on a quiet day', 'status' => 'hidden']);

        $this->withToken($token)
            ->getJson('/api/admin/experiences?search=Petra&status=approved&destination_id='.$destination->id.'&sort=rating&direction=desc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $target->id)
            ->assertJsonPath('data.0.title', 'Petra at first light')
            ->assertJsonPath('data.0.destination.name', $destination->name)
            ->assertJsonPath('data.0.destination.governorate.name', $governorate->name)
            ->assertJsonPath('data.0.rating', 5)
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)
            ->getJson('/api/admin/experiences?sort=title&direction=asc&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_system_and_content_admins_can_view_safe_experience_details(): void
    {
        [$governorate, $category] = $this->location('Experience Details');
        $destination = $this->destination($governorate, $category, 'Details destination');
        $owner = User::factory()->create(['first_name' => 'Private', 'last_name' => 'Traveler']);
        $experience = $this->experience($destination, [
            'user_id' => $owner->id,
            'title' => 'The old city at dusk',
            'body' => 'The lanes were peaceful and the view stretched across the hills.',
            'rating' => 4,
            'social_url' => 'https://social.example.test/story',
            'tags' => ['history', 'sunset'],
        ]);
        Favorite::factory()->forExperience()->create([
            'experience_id' => $experience->id,
            'user_id' => User::factory()->create()->id,
        ]);
        Storage::fake('public');
        Storage::disk('public')->put('experience-media/cover.png', 'image-bytes');
        Media::factory()->forExistingPublicFile('experience-media/cover.png')->forExperience()->create([
            'experience_id' => $experience->id,
            'uploaded_by' => $owner->id,
        ]);
        $tokens = [
            User::factory()->systemAdmin()->create()->createToken('experiences-details-system')->plainTextToken,
            User::factory()->contentAdmin()->create()->createToken('experiences-details-content')->plainTextToken,
        ];

        foreach ($tokens as $token) {
            $this->withToken($token)
                ->getJson("/api/admin/experiences/{$experience->id}")
                ->assertOk()
                ->assertJsonPath('data.id', $experience->id)
                ->assertJsonPath('data.title', 'The old city at dusk')
                ->assertJsonPath('data.destination.name', $destination->name)
                ->assertJsonPath('data.destination.governorate.name', $governorate->name)
                ->assertJsonPath('data.rating', 4)
                ->assertJsonPath('data.tags.0', 'history')
                ->assertJsonPath('data.related_counts.favorites', 1)
                ->assertJsonPath('data.related_counts.media', 1)
                ->assertJsonMissingPath('data.user')
                ->assertJsonMissingPath('data.user_id')
                ->assertJsonMissingPath('data.moderated_by')
                ->assertJsonMissingPath('data.email')
                ->assertJsonMissingPath('data.file_path');
        }

        $this->withToken($tokens[0])->getJson('/api/admin/experiences/999999')->assertNotFound();
    }

    public function test_moderators_can_change_only_experience_status_and_preserve_related_records(): void
    {
        [$governorate, $category] = $this->location('Experience Status');
        $destination = $this->destination($governorate, $category, 'Status destination', ['status' => 'published']);
        $owner = User::factory()->create(['is_active' => true]);
        $experience = $this->experience($destination, [
            'user_id' => $owner->id,
            'title' => 'A family visit to the museum',
            'body' => 'Original story body remains intact.',
            'rating' => 5,
            'social_url' => 'https://social.example.test/original',
            'tags' => ['family', 'culture'],
        ]);
        Favorite::factory()->forExperience()->create([
            'experience_id' => $experience->id,
            'user_id' => User::factory()->create()->id,
        ]);
        Storage::fake('public');
        Storage::disk('public')->put('experience-media/status.png', 'image-bytes');
        $media = Media::factory()->forExistingPublicFile('experience-media/status.png')->forExperience()->create([
            'experience_id' => $experience->id,
            'uploaded_by' => $owner->id,
        ]);
        $fields = ['user_id', 'destination_id', 'title', 'body', 'rating', 'social_url', 'tags', 'moderated_by', 'moderated_at'];
        $original = collect($fields)->mapWithKeys(fn (string $field) => [$field => $experience->getRawOriginal($field)])->all();
        $tokens = [
            User::factory()->systemAdmin()->create()->createToken('experience-status-system')->plainTextToken,
            User::factory()->contentAdmin()->create()->createToken('experience-status-content')->plainTextToken,
        ];

        foreach (['approved', 'rejected', 'hidden', 'pending'] as $status) {
            $this->withToken($tokens[0])
                ->patchJson("/api/admin/experiences/{$experience->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('data.status', $status);
            $experience->refresh();
            $this->assertSame($status, $experience->status);
            $this->assertSame($original, collect($fields)->mapWithKeys(fn (string $field) => [$field => $experience->getRawOriginal($field)])->all());
            $this->assertDatabaseHas('users', ['id' => $owner->id, 'is_active' => true]);
            $this->assertDatabaseHas('destinations', ['id' => $destination->id, 'status' => 'published']);
            $this->assertDatabaseHas('favorites', ['experience_id' => $experience->id]);
            $this->assertDatabaseHas('media', ['id' => $media->id, 'experience_id' => $experience->id]);
        }

        $this->withToken($tokens[1])
            ->patchJson("/api/admin/experiences/{$experience->id}/status", ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }

    public function test_experience_status_validation_rejects_unknown_values_and_extra_fields(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('experiences-status-validation')->plainTextToken;
        [$governorate, $category] = $this->location('Experience Validation');
        $destination = $this->destination($governorate, $category, 'Validation destination');
        $experience = $this->experience($destination);

        $this->withToken($token)
            ->patchJson("/api/admin/experiences/{$experience->id}/status", ['status' => 'published'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->withToken($token)
            ->patchJson("/api/admin/experiences/{$experience->id}/status", [
                'status' => 'approved',
                'title' => 'Changed title',
                'body' => 'Changed story',
                'destination_id' => 999,
                'user_id' => 999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'body', 'destination_id', 'user_id']);

        $this->withToken($token)->patchJson('/api/admin/experiences/999999/status', ['status' => 'hidden'])->assertNotFound();
        $this->assertDatabaseHas('experiences', ['id' => $experience->id, 'status' => 'pending', 'title' => $experience->title]);
    }

    public function test_experience_admin_endpoints_require_moderator_roles(): void
    {
        [$governorate, $category] = $this->location('Experience Access');
        $destination = $this->destination($governorate, $category, 'Access destination');
        $experience = $this->experience($destination);
        $tokens = [
            User::factory()->provider()->create()->createToken('experiences-provider')->plainTextToken,
            User::factory()->create()->createToken('experiences-traveler')->plainTextToken,
        ];

        foreach ($tokens as $token) {
            $this->withToken($token)->getJson('/api/admin/experiences')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/experiences/{$experience->id}")->assertForbidden();
            $this->withToken($token)->patchJson("/api/admin/experiences/{$experience->id}/status", ['status' => 'hidden'])->assertForbidden();
        }

    }

    public function test_experience_admin_endpoints_require_authentication(): void
    {
        $this->getJson('/api/admin/experiences')->assertUnauthorized();
        $this->getJson('/api/admin/experiences/1')->assertUnauthorized();
        $this->patchJson('/api/admin/experiences/1/status', ['status' => 'hidden'])->assertUnauthorized();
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
            'name' => 'Experience category '.$suffix,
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

    private function experience(Destination $destination, array $attributes = []): Experience
    {
        $experience = Experience::factory()->create([
            'destination_id' => $destination->id,
            'title' => 'Experience fixture '.uniqid('', true),
            ...$attributes,
        ]);
        $status = array_intersect_key($attributes, array_flip(['status']));

        if ($status !== []) {
            $experience->forceFill($status)->save();
        }

        return $experience->refresh();
    }
}
