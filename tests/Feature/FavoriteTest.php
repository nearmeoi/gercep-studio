<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserFavorite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_and_remove_a_favorite(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('favorites.toggle'), [
                'path' => '/projects/1/kanban',
                'label' => 'Kanban · Website Kopi Nusa',
                'icon' => 'folder',
            ])
            ->assertOk()
            ->assertJsonPath('favorited', true)
            ->assertJsonPath('favorites.0.label', 'Kanban · Website Kopi Nusa')
            ->assertJsonPath('favorites.0.path', '/projects/1/kanban');

        $favorite = $user->favorites()->firstOrFail();

        $this->assertSame('folder', $favorite->icon);
        $this->assertStringContainsString('/favorites/'.$favorite->id, $favorite->toPayload()['deleteUrl']);

        $this->actingAs($user)
            ->postJson(route('favorites.toggle'), [
                'path' => '/projects/1/kanban',
                'label' => 'Kanban · Website Kopi Nusa',
                'icon' => 'folder',
            ])
            ->assertOk()
            ->assertJsonPath('favorited', false)
            ->assertJsonCount(0, 'favorites');

        $this->assertSame(0, $user->favorites()->count());
    }

    public function test_favorite_paths_must_stay_inside_the_application(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('favorites.toggle'), [
                'path' => 'https://evil.test/phishing',
                'label' => 'Bukan halaman aplikasi',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');

        $this->actingAs($user)
            ->postJson(route('favorites.toggle'), [
                'path' => '//evil.test/phishing',
                'label' => 'Bukan halaman aplikasi',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');

        $this->actingAs($user)
            ->postJson(route('favorites.toggle'), [
                'path' => '/\\evil.test',
                'label' => 'Bukan halaman aplikasi',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');

        $this->assertSame(0, $user->favorites()->count());
    }

    public function test_user_cannot_delete_another_users_favorite(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $favorite = $owner->favorites()->create([
            'label' => 'Dashboard',
            'path' => '/',
            'icon' => 'dashboard',
        ]);

        $this->actingAs($other)
            ->deleteJson(route('favorites.destroy', $favorite))
            ->assertForbidden();

        $this->assertDatabaseHas('user_favorites', ['id' => $favorite->id]);
    }

    public function test_user_can_delete_their_own_favorite(): void
    {
        $user = User::factory()->create();
        $favorite = $user->favorites()->create([
            'label' => 'Dashboard',
            'path' => '/',
            'icon' => 'dashboard',
        ]);

        $this->actingAs($user)
            ->deleteJson(route('favorites.destroy', $favorite))
            ->assertOk()
            ->assertJsonCount(0, 'favorites');

        $this->assertDatabaseMissing('user_favorites', ['id' => $favorite->id]);
    }

    public function test_favorites_are_limited_per_user(): void
    {
        $user = User::factory()->create();

        foreach (range(1, UserFavorite::LIMIT) as $index) {
            $user->favorites()->create([
                'label' => 'Halaman '.$index,
                'path' => '/halaman-'.$index,
                'icon' => 'star',
            ]);
        }

        $this->actingAs($user)
            ->postJson(route('favorites.toggle'), [
                'path' => '/halaman-baru',
                'label' => 'Halaman baru',
                'icon' => 'star',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');

        $this->assertSame(UserFavorite::LIMIT, $user->favorites()->count());
    }

    public function test_guest_cannot_manage_favorites(): void
    {
        $this->postJson(route('favorites.toggle'), [
            'path' => '/',
            'label' => 'Dashboard',
        ])->assertUnauthorized();
    }
}
