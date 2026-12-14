<?php

namespace Database\Seeders;

use App\Enums\MealType;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Demo login: demo@example.com / password (admin)
     */
    public function run(): void
    {
        $demo = User::factory()->admin()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
        ]);
        $others = User::factory(5)->create();

        $this->call(RecipeSeeder::class);

        $recipes = Recipe::all();

        // Spread recipe ownership across users (Eloquent: associate + save).
        $authors = $others->concat([$demo]); // concat returns a new collection; push() would mutate $others
        $recipes->each(function (Recipe $recipe) use ($authors) {
            $recipe->user()->associate($authors->random())->save();
        });

        // Each "other" user reviews a few distinct recipes (unique user/recipe), never their own.
        $others->each(function (User $user) use ($recipes) {
            $recipes->where('user_id', '!=', $user->id)->shuffle()->take(3)->each(fn (Recipe $recipe) => Review::factory()->create([
                'user_id' => $user->id,
                'recipe_id' => $recipe->id,
            ]));
        });

        // Demo user's favorites (many-to-many attach on the favorites pivot).
        $demo->favorites()->attach($recipes->random(3)->pluck('id'));

        // Demo user's meal plan for the current week: lunch + dinner Mon..Fri.
        $monday = now()->startOfWeek();
        foreach (range(0, 4) as $day) {
            foreach ([MealType::Lunch, MealType::Dinner] as $mealType) {
                MealPlan::factory()->create([
                    'user_id' => $demo->id,
                    'recipe_id' => $recipes->random()->id,
                    'planned_for' => $monday->copy()->addDays($day),
                    'meal_type' => $mealType,
                    'servings' => 2,
                ]);
            }
        }
    }
}
