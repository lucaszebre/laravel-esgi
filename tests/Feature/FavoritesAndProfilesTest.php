<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoritesAndProfilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_add_and_remove_a_favorite(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)
            ->post(route('recipes.favorite', $recipe))
            ->assertRedirect();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'recipe_id' => $recipe->id,
        ]);

        $this->actingAs($user)
            ->post(route('recipes.favorite', $recipe))
            ->assertRedirect();

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'recipe_id' => $recipe->id,
        ]);
    }

    public function test_guest_cannot_access_favorites_or_toggle_a_favorite(): void
    {
        $recipe = Recipe::factory()->create();

        $this->get(route('favorites.index'))
            ->assertRedirect(route('login'));

        $this->post(route('recipes.favorite', $recipe))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_their_favorites(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $user->favorites()->attach($recipe);

        $this->actingAs($user)
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSee($recipe->title);
    }

    public function test_public_profile_displays_recipes_and_statistics(): void
    {
        $owner = User::factory()->create();

        $reviewer = User::factory()->create();
        $fan = User::factory()->create();

        $recipe1 = Recipe::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Test recipe one',
        ]);

        $recipe2 = Recipe::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Test recipe two',
        ]);

        $review1 = Review::factory()
            ->for($recipe1)
            ->create(['rating' => 4]);

        $review1->user()->associate($reviewer);
        $review1->save();

        $review2 = Review::factory()
            ->for($recipe2)
            ->create(['rating' => 5]);

        $review2->user()->associate($reviewer);
        $review2->save();

        $recipe1->favoritedBy()->attach($fan);

        $this->get(route('users.show', $owner))
            ->assertOk()
            ->assertSee('Test recipe one')
            ->assertSee('Test recipe two')
            ->assertSee('Favorites received')
            ->assertSee('4.5 / 5');
    }
}
