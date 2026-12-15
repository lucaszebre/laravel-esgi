<?php

namespace Tests\Feature;

use App\Enums\Unit;
use App\Models\Ingredient;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;
use App\Services\ShoppingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingListTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_groups_ingredients_and_scales_quantities_by_servings(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::factory()->create(['name' => 'Tomato']);

        $firstRecipe = Recipe::factory()->create(['servings' => 2]);
        $firstRecipe->ingredients()->attach($ingredient->id, [
            'quantity' => 100,
            'unit' => Unit::Gram,
        ]);

        $secondRecipe = Recipe::factory()->create(['servings' => 4]);
        $secondRecipe->ingredients()->attach($ingredient->id, [
            'quantity' => 200,
            'unit' => Unit::Gram,
        ]);

        MealPlan::factory()->for($user)->for($firstRecipe, 'recipe')->create([
            'servings' => 4,
            'planned_for' => '2026-12-15',
        ]);

        MealPlan::factory()->for($user)->for($secondRecipe, 'recipe')->create([
            'servings' => 2,
            'planned_for' => '2026-12-16',
        ]);

        $mealPlans = $user->mealPlans()
            ->with('recipe.ingredients')
            ->get();

        $list = app(ShoppingList::class)->generate($mealPlans);

        $this->assertCount(1, $list);
        $this->assertSame('tomato', $list->first()['ingredient']->name);
        $this->assertSame(Unit::Gram, $list->first()['unit']);
        $this->assertEquals(300, $list->first()['quantity']);
        $this->assertCount(2, $list->first()['recipes']);
    }

    public function test_it_keeps_different_units_as_separate_items(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::factory()->create(['name' => 'Milk']);

        $gramRecipe = Recipe::factory()->create();
        $gramRecipe->ingredients()->attach($ingredient->id, [
            'quantity' => 200,
            'unit' => Unit::Gram,
        ]);

        $litreRecipe = Recipe::factory()->create();
        $litreRecipe->ingredients()->attach($ingredient->id, [
            'quantity' => 1,
            'unit' => Unit::Litre,
        ]);

        MealPlan::factory()->for($user)->for($gramRecipe, 'recipe')->create([
            'planned_for' => '2026-12-15',
        ]);

        MealPlan::factory()->for($user)->for($litreRecipe, 'recipe')->create([
            'planned_for' => '2026-12-16',
        ]);

        $mealPlans = $user->mealPlans()
            ->with('recipe.ingredients')
            ->get();

        $list = app(ShoppingList::class)->generate($mealPlans);

        $this->assertCount(2, $list);
        $this->assertEqualsCanonicalizing(
            [Unit::Gram, Unit::Litre],
            $list->pluck('unit')->all()
        );
    }

    public function test_it_sorts_ingredients_alphabetically(): void
    {
        $user = User::factory()->create();

        $zucchini = Ingredient::factory()->create(['name' => 'Zucchini']);
        $apple = Ingredient::factory()->create(['name' => 'Apple']);

        $recipe = Recipe::factory()->create();

        $recipe->ingredients()->attach([
            $zucchini->id => ['quantity' => 1, 'unit' => Unit::Piece],
            $apple->id => ['quantity' => 2, 'unit' => Unit::Piece],
        ]);

        MealPlan::factory()->for($user)->for($recipe, 'recipe')->create();

        $mealPlans = $user->mealPlans()
            ->with('recipe.ingredients')
            ->get();

        $list = app(ShoppingList::class)->generate($mealPlans);

        $this->assertSame(
            ['apple', 'zucchini'],
            $list->pluck('ingredient.name')->all()
        );
    }

    public function test_it_ignores_meal_plans_with_deleted_recipes(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        MealPlan::factory()->for($user)->for($recipe, 'recipe')->create();

        $recipe->delete();

        $mealPlans = $user->mealPlans()
            ->with('recipe.ingredients')
            ->get();

        $list = app(ShoppingList::class)->generate($mealPlans);

        $this->assertCount(0, $list);
    }
}
