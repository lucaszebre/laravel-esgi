<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(15),
            'instructions' => implode("\n", fake()->sentences(5)),
            'servings' => fake()->numberBetween(1, 6),
            'prep_minutes' => fake()->randomElement([10, 15, 20, 30, 45, 60, 90]),
            'difficulty' => fake()->randomElement(Difficulty::cases()),
        ];
    }
}
