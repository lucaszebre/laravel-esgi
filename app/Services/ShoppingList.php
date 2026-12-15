<?php

namespace App\Services;

use App\Enums\Unit;
use App\Models\Ingredient;
use App\Models\MealPlan;
use Illuminate\Support\Collection;

class ShoppingList
{
    /**
     * Build a shopping list from a collection of meal plans.
     *
     * @param  Collection<int, MealPlan>  $mealPlans
     * @return Collection<int, array{
     *     ingredient: Ingredient,
     *     unit: Unit,
     *     quantity: float,
     *     recipes: Collection<int, string>
     * }>
     */
    public function generate(Collection $mealPlans): Collection
    {
        return $mealPlans
            ->flatMap(function (MealPlan $mealPlan) {
                $recipe = $mealPlan->recipe;

                // A recipe may have been soft-deleted.
                if (! $recipe || $recipe->servings < 1) {
                    return [];
                }

                $multiplier = $mealPlan->servings / $recipe->servings;

                return $recipe->ingredients->map(
                    fn (Ingredient $ingredient) => [
                        'ingredient' => $ingredient,
                        'unit' => $ingredient->pivot->unit,
                        'quantity' => $ingredient->pivot->quantity * $multiplier,
                        'recipe' => $recipe->title,
                    ]
                );
            })
            // An ingredient with a different unit is a separate item.
            ->groupBy(fn (array $row) => $row['ingredient']->id.'_'.$row['unit']->value
            )
            ->map(function (Collection $items) {
                $first = $items->first();

                return [
                    'ingredient' => $first['ingredient'],
                    'unit' => $first['unit'],
                    'quantity' => round($items->sum('quantity'), 2),
                    'recipes' => $items
                        ->pluck('recipe')
                        ->unique()
                        ->sort()
                        ->values(),
                ];
            })
            ->sortBy(fn (array $item) => $item['ingredient']->name)
            ->values();
    }
}
