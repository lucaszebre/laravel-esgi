<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use App\Notifications\RecipeFavoritedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipeEventsAndAccessorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_is_notified_when_a_recipe_is_favorited(): void
    {
        Notification::fake();

        $author = User::factory()->create();
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($author)->create();

        $this->actingAs($user)
            ->post(route('recipes.favorite', $recipe));

        Notification::assertSentTo(
            $author,
            RecipeFavoritedNotification::class
        );
    }

    public function test_author_is_not_notified_when_a_favorite_is_removed(): void
    {
        Notification::fake();

        $author = User::factory()->create();
        $user = User::factory()->create();
        $recipe = Recipe::factory()->for($author)->create();

        $user->favorites()->attach($recipe);

        $this->actingAs($user)
            ->post(route('recipes.favorite', $recipe));

        Notification::assertNothingSent();
    }

    public function test_user_is_not_notified_when_favoriting_their_own_recipe(): void
    {
        Notification::fake();

        $author = User::factory()->create();
        $recipe = Recipe::factory()->for($author)->create();

        $this->actingAs($author)
            ->post(route('recipes.favorite', $recipe));

        Notification::assertNothingSent();
    }

    public function test_prep_time_accessor_formats_minutes(): void
    {
        $recipe = Recipe::factory()->create(['prep_minutes' => 90]);

        $this->assertSame('1h30', $recipe->prepTime);

        $recipe->prep_minutes = 60;
        $this->assertSame('1h', $recipe->prepTime);

        $recipe->prep_minutes = 20;
        $this->assertSame('20 min', $recipe->prepTime);

        $recipe->prep_minutes = 65;
        $this->assertSame('1h05', $recipe->prepTime);
    }

    public function test_steps_accessor_splits_and_cleans_instructions(): void
    {
        $recipe = Recipe::factory()->create([
            'instructions' => "  First step  \n\nSecond step\r\n Third step ",
        ]);

        $this->assertSame(
            ['First step', 'Second step', 'Third step'],
            $recipe->steps->all()
        );
    }

    public function test_user_initials_accessor_returns_two_initials(): void
    {
        $user = User::factory()->create([
            'name' => 'Pauline Dupont',
        ]);

        $this->assertSame('PD', $user->initials);

        $userWithAccent = User::factory()->create([
            'name' => 'Élodie Dupont',
        ]);

        $this->assertSame('ÉD', $userWithAccent->initials);
    }

    public function test_recipe_observer_deletes_photo_only_on_force_delete(): void
    {
        Storage::fake('public');

        $path = UploadedFile::fake()
            ->create('recipe.jpg', 10, 'image/jpeg')
            ->store('recipes', 'public');

        $recipe = Recipe::factory()->create([
            'image_path' => $path,
        ]);

        $recipe->delete();

        Storage::disk('public')->assertExists($path);

        $recipe->forceDelete();

        Storage::disk('public')->assertMissing($path);
    }
}
