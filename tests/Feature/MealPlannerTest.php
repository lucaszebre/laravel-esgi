<?php

namespace Tests\Feature;

use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MealPlannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_their_weekly_planner(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('planner.index'))
            ->assertOk()
            ->assertViewIs('planner.index');
    }

    public function test_user_can_add_a_meal_to_their_planner(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $plannedDate = now()->startOfWeek()->addWeek()->toDateString();

        $this->actingAs($user)
            ->post(route('planner.store'), [
                'recipe_id' => $recipe->id,
                'planned_for' => $plannedDate,
                'meal_type' => 'lunch',
                'servings' => 3,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('meal_plans', [
            'user_id' => $user->id,
            'recipe_id' => $recipe->id,
            'planned_for' => $plannedDate.' 00:00:00',
            'meal_type' => 'lunch',
            'servings' => 3,
        ]);
    }

    public function test_user_can_replace_an_existing_meal(): void
    {
        $user = User::factory()->create();
        $firstRecipe = Recipe::factory()->create();
        $secondRecipe = Recipe::factory()->create();

        $plannedDate = now()->startOfWeek()->addWeek()->toDateString();

        $mealPlan = MealPlan::factory()
            ->for($user)
            ->for($firstRecipe, 'recipe')
            ->create([
                'planned_for' => $plannedDate,
                'meal_type' => 'lunch',
                'servings' => 2,
            ]);

        $this->actingAs($user)
            ->post(route('planner.store'), [
                'recipe_id' => $secondRecipe->id,
                'planned_for' => $plannedDate,
                'meal_type' => 'lunch',
                'servings' => 4,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('meal_plans', 1);

        $this->assertDatabaseHas('meal_plans', [
            'id' => $mealPlan->id,
            'recipe_id' => $secondRecipe->id,
            'servings' => 4,
        ]);
    }

    public function test_user_can_delete_their_own_meal(): void
    {
        $user = User::factory()->create();

        $mealPlan = MealPlan::factory()->for($user)->create([
            'planned_for' => now()->startOfWeek()->toDateString(),
        ]);

        $this->actingAs($user)
            ->delete(route('planner.destroy', $mealPlan))
            ->assertRedirect();

        $this->assertDatabaseMissing('meal_plans', [
            'id' => $mealPlan->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_meal(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $mealPlan = MealPlan::factory()
            ->for($owner)
            ->create([
                'planned_for' => now()->startOfWeek()->toDateString(),
            ]);

        $this->actingAs($otherUser)
            ->delete(route('planner.destroy', $mealPlan))
            ->assertForbidden();

        $this->assertDatabaseHas('meal_plans', [
            'id' => $mealPlan->id,
        ]);
    }

    public function test_user_cannot_add_a_meal_to_a_past_week(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $pastDate = now()->startOfWeek()->subWeek()->toDateString();

        $this->actingAs($user)
            ->post(route('planner.store'), [
                'recipe_id' => $recipe->id,
                'planned_for' => $pastDate,
                'meal_type' => 'lunch',
                'servings' => 2,
            ])
            ->assertSessionHasErrors('planned_for');

        $this->assertDatabaseCount('meal_plans', 0);
    }

    public function test_user_cannot_delete_a_meal_from_a_past_week(): void
    {
        $user = User::factory()->create();

        $pastDate = now()->startOfWeek()->subWeek()->toDateString();

        $mealPlan = MealPlan::factory()
            ->for($user)
            ->create([
                'planned_for' => $pastDate,
            ]);

        $this->actingAs($user)
            ->delete(route('planner.destroy', $mealPlan))
            ->assertForbidden();

        $this->assertDatabaseHas('meal_plans', [
            'id' => $mealPlan->id,
        ]);
    }

    public function test_past_week_planner_is_read_only(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $pastDate = now()->startOfWeek()->subWeek()->toDateString();

        $mealPlan = MealPlan::factory()
            ->for($user)
            ->for($recipe, 'recipe')
            ->create([
                'planned_for' => $pastDate,
            ]);

        $this->actingAs($user)
            ->get(route('planner.index', ['week' => $pastDate]))
            ->assertOk()
            ->assertSee($recipe->title)
            ->assertSee('read-only mode')
            ->assertDontSee('name="recipe_id"', false)
            ->assertDontSee('name="servings"', false)
            ->assertDontSee(route('planner.destroy', $mealPlan))
            ->assertDontSee('Remove meal');
    }

    public function test_guest_cannot_access_the_planner(): void
    {
        $this->get(route('planner.index'))
            ->assertRedirect(route('login'));
    }

    public function test_sunday_meal_is_displayed_in_the_weekly_planner(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $weekStart = now()->startOfWeek()->addWeek();
        $sunday = $weekStart->copy()->endOfWeek();

        MealPlan::factory()->for($user)->for($recipe, 'recipe')->create([
            'planned_for' => $sunday->toDateString(),
            'meal_type' => 'dinner',
        ]);

        $this->actingAs($user)
            ->get(route('planner.index', ['week' => $weekStart->toDateString()]))
            ->assertOk()
            ->assertSee($recipe->title);
    }

    public function test_planner_handles_a_deleted_recipe_and_rejects_it_for_new_meals(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $plannedDate = now()->startOfWeek()->toDateString();

        MealPlan::factory()->for($user)->for($recipe, 'recipe')->create([
            'planned_for' => $plannedDate,
            'meal_type' => 'lunch',
        ]);

        $recipe->delete();

        $this->actingAs($user)
            ->get(route('planner.index'))
            ->assertOk()
            ->assertSee('Deleted recipe');

        $this->actingAs($user)
            ->post(route('planner.store'), [
                'recipe_id' => $recipe->id,
                'planned_for' => now()->startOfWeek()->addWeek()->toDateString(),
                'meal_type' => 'dinner',
                'servings' => 2,
            ])
            ->assertSessionHasErrors('recipe_id');
    }
}
