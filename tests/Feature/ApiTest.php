<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    /** Sends the token like a real client, and forgets the user resolved by the previous request. */
    private function withApiToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    // ---------------------------------------------------------------- tokens

    public function test_valid_credentials_return_a_working_token(): void
    {
        $user = User::factory()->create(['email' => 'alice@example.com']);

        $token = $this->postJson(route('api.tokens.store'), [
            'email' => 'alice@example.com',
            'password' => 'password',
            'device_name' => 'phone',
        ])
            ->assertCreated()
            ->assertJsonPath('user.id', $user->id)
            ->json('token');

        $this->assertSame('phone', $user->tokens()->sole()->name);

        $this->withApiToken($token)
            ->getJson(route('api.me'))
            ->assertOk()
            ->assertJsonPath('data.email', 'alice@example.com');
    }

    public function test_wrong_credentials_get_the_same_error_whether_or_not_the_account_exists(): void
    {
        User::factory()->create(['email' => 'alice@example.com']);

        foreach (['alice@example.com', 'nobody@example.com'] as $email) {
            $this->postJson(route('api.tokens.store'), ['email' => $email, 'password' => 'wrong'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.email.0', __('auth.failed'));
        }

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_token_requests_are_validated(): void
    {
        $this->postJson(route('api.tokens.store'))->assertJsonValidationErrors(['email', 'password']);

        // an array as email must give a 422, not crash the rate limiter
        $this->postJson(route('api.tokens.store'), ['email' => ['a@example.com'], 'password' => 'x'])
            ->assertJsonValidationErrors('email');
    }

    public function test_login_attempts_are_limited_per_email(): void
    {
        $attempt = fn (string $email) => $this->postJson(route('api.tokens.store'), ['email' => $email, 'password' => 'wrong']);

        foreach (range(1, 5) as $ignored) {
            $attempt('alice@example.com')->assertUnprocessable();
        }

        $attempt('ALICE@example.com')->assertTooManyRequests(); // changing the case doesn't help
        $attempt('bob@example.com')->assertUnprocessable();
    }

    public function test_deleting_a_token_only_revokes_that_one(): void
    {
        $user = User::factory()->create();
        $phone = $this->tokenFor($user);
        $laptop = $this->tokenFor($user);

        $this->withApiToken($phone)->deleteJson(route('api.tokens.destroy'))->assertNoContent();

        $this->withApiToken($phone)->getJson(route('api.me'))->assertUnauthorized();
        $this->withApiToken($laptop)->getJson(route('api.me'))->assertOk();
    }

    public function test_tokens_expire_after_seven_days(): void
    {
        $token = $this->tokenFor(User::factory()->create());

        $this->travel(6)->days();
        $this->withApiToken($token)->getJson(route('api.me'))->assertOk();

        $this->travel(2)->days();
        $this->withApiToken($token)->getJson(route('api.me'))->assertUnauthorized();
    }

    public function test_private_endpoints_need_a_token(): void
    {
        // plain requests on purpose: the API answers in JSON even without an Accept header
        $this->get(route('api.me'))->assertUnauthorized()->assertJsonStructure(['message']);
        $this->get(route('api.me.meal-plans'))->assertUnauthorized();
        $this->delete(route('api.tokens.destroy'))->assertUnauthorized();
    }

    // ---------------------------------------------------------------- recipes

    public function test_the_recipe_list_is_public_and_paginated(): void
    {
        Recipe::factory()->count(12)->create();

        $this->getJson(route('api.recipes.index'))
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonStructure(['data' => [['id', 'title', 'difficulty', 'category' => ['id', 'name'], 'author' => ['id', 'name'], 'links']]])
            ->assertJsonMissingPath('data.0.ingredients') // detail endpoint only
            ->assertJsonMissingPath('data.0.steps')
            ->assertJsonMissingPath('data.0.author.email');

        $this->getJson(route('api.recipes.index', ['page' => 2]))->assertJsonCount(2, 'data');
    }

    public function test_recipes_created_at_the_same_time_keep_a_stable_order_across_pages(): void
    {
        $recipes = Recipe::factory()->count(12)->create(['created_at' => now()]);

        $ids = collect([1, 2])->flatMap(
            fn (int $page) => $this->getJson(route('api.recipes.index', ['page' => $page]))->json('data.*.id'),
        );

        $this->assertSame($recipes->pluck('id')->sortDesc()->values()->all(), $ids->all());
    }

    public function test_the_recipe_list_is_filtered(): void
    {
        $soups = Category::factory()->create();
        $match = Recipe::factory()->for($soups)->create(['title' => 'Tomato soup', 'prep_minutes' => 20]);
        Recipe::factory()->for($soups)->create(['title' => 'Onion soup', 'prep_minutes' => 20]);
        Recipe::factory()->for($soups)->create(['title' => 'Slow tomato soup', 'prep_minutes' => 90]);
        Recipe::factory()->create(['title' => 'Tomato salad', 'prep_minutes' => 10]);

        $total = fn (array $filters) => $this->getJson(route('api.recipes.index', $filters))->assertOk()->json('meta.total');

        $this->assertSame(3, $total(['search' => 'tomato']));
        $this->assertSame(3, $total(['category' => $soups->id]));
        $this->assertSame(3, $total(['quick' => 1]));

        $this->getJson(route('api.recipes.index', ['search' => 'tomato', 'category' => $soups->id, 'quick' => 1]))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->getJson(route('api.recipes.index', ['category' => 999, 'quick' => 'maybe', 'search' => str_repeat('a', 101)]))
            ->assertJsonValidationErrors(['category', 'quick', 'search']);
    }

    public function test_the_recipe_detail_includes_steps_ingredients_and_reviews(): void
    {
        $recipe = Recipe::factory()->create(['instructions' => "Chop.\r\n\r\n Cook. \nBlend."]);
        $recipe->ingredients()->attach(Ingredient::factory()->create(['name' => 'tomato']), ['quantity' => 4, 'unit' => 'piece']);
        Review::factory()->for($recipe)->create(['rating' => 4]);
        Review::factory()->for($recipe)->create(['rating' => 5]);

        $response = $this->getJson(route('api.recipes.show', $recipe))
            ->assertOk()
            ->assertJsonPath('data.id', $recipe->id)
            ->assertJsonPath('data.steps', ['Chop.', 'Cook.', 'Blend.'])
            ->assertJsonPath('data.ingredients.0.name', 'tomato')
            ->assertJsonPath('data.ingredients.0.unit', 'piece')
            ->assertJsonPath('data.average_rating', 4.5)
            ->assertJsonPath('data.reviews_count', 2)
            ->assertJsonCount(2, 'data.reviews')
            ->assertJsonMissingPath('data.reviews.0.author.email');

        $this->assertEquals(4, $response->json('data.ingredients.0.quantity'));
    }

    public function test_a_recipe_without_reviews_has_a_null_average(): void
    {
        $this->getJson(route('api.recipes.show', Recipe::factory()->create()))
            ->assertJsonPath('data.average_rating', null)
            ->assertJsonPath('data.reviews_count', 0);
    }

    public function test_missing_and_deleted_recipes_return_a_json_404(): void
    {
        $recipe = Recipe::factory()->create();
        $recipe->delete();

        $this->get(route('api.recipes.show', $recipe))->assertNotFound()->assertJsonStructure(['message']);
        $this->get(route('api.recipes.show', 999))->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson(route('api.recipes.index'))->assertJsonCount(0, 'data');
    }

    // ---------------------------------------------------------------- meal plans

    public function test_meal_plans_are_the_users_own_from_today_sorted_by_date(): void
    {
        $this->travelTo('2026-12-16 10:00');
        $user = User::factory()->create();
        MealPlan::factory()->for($user)->create(['planned_for' => '2026-12-20']);
        MealPlan::factory()->for($user)->create(['planned_for' => '2026-12-16']); // today is included
        MealPlan::factory()->for($user)->create(['planned_for' => '2026-12-15']);
        MealPlan::factory()->create(['planned_for' => '2026-12-17']); // someone else's

        $response = $this->withApiToken($this->tokenFor($user))
            ->getJson(route('api.me.meal-plans'))
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'date', 'meal_type', 'servings', 'recipe' => ['id', 'title']]]]);

        $this->assertSame(['2026-12-16', '2026-12-20'], $response->json('data.*.date'));
    }

    public function test_meal_plans_can_start_from_another_date(): void
    {
        $this->travelTo('2026-12-16 10:00');
        $user = User::factory()->create();
        MealPlan::factory()->for($user)->create(['planned_for' => '2026-12-13']);
        MealPlan::factory()->for($user)->create(['planned_for' => '2026-12-14']);
        $this->withApiToken($this->tokenFor($user));

        foreach (['2026-12-14', '14-12-2026'] as $from) {
            $response = $this->getJson(route('api.me.meal-plans', ['from' => $from]))->assertOk();
            $this->assertSame(['2026-12-14'], $response->json('data.*.date'));
        }

        $this->getJson(route('api.me.meal-plans', ['from' => 'someday']))->assertJsonValidationErrors('from');
    }

    public function test_a_meal_plan_whose_recipe_was_deleted_is_still_listed(): void
    {
        $mealPlan = MealPlan::factory()->create(['planned_for' => today()]);
        $mealPlan->recipe->delete();

        $this->withApiToken($this->tokenFor($mealPlan->user))
            ->getJson(route('api.me.meal-plans'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $mealPlan->id)
            ->assertJsonPath('data.0.recipe', null);
    }
}
