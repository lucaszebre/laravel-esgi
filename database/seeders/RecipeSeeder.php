<?php

namespace Database\Seeders;

use App\Enums\Difficulty;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Real recipes so the demo looks believable. Ingredients are shared between
 * recipes on purpose, so the shopping list has quantities to merge.
 */
class RecipeSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::firstOrFail();

        foreach ($this->recipes() as $data) {
            $category = Category::firstOrCreate(['name' => $data['category']]);

            $recipe = new Recipe([
                'title' => $data['title'],
                'description' => $data['description'],
                'instructions' => implode("\n", $data['steps']),
                'servings' => $data['servings'],
                'prep_minutes' => $data['minutes'],
                'difficulty' => $data['difficulty'],
            ]);
            $recipe->user()->associate($author);
            $recipe->category()->associate($category);
            $recipe->save();

            foreach ($data['ingredients'] as [$name, $quantity, $unit]) {
                $ingredient = Ingredient::firstOrCreate(['name' => $name]);
                $recipe->ingredients()->attach($ingredient->id, [
                    'quantity' => $quantity,
                    'unit' => $unit,
                ]);
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function recipes(): array
    {
        return [
            [
                'title' => 'Spaghetti carbonara',
                'category' => 'Pasta',
                'description' => 'The Roman classic: eggs, pecorino and crispy guanciale, no cream.',
                'servings' => 2, 'minutes' => 20, 'difficulty' => Difficulty::Easy,
                'steps' => ['Cook the spaghetti in salted water.', 'Fry the guanciale until crispy.', 'Mix eggs and pecorino.', 'Toss everything off the heat with a little pasta water.'],
                'ingredients' => [['spaghetti', 200, Unit::Gram], ['guanciale', 100, Unit::Gram], ['egg', 3, Unit::Piece], ['pecorino', 50, Unit::Gram], ['black pepper', 1, Unit::Pinch]],
            ],
            [
                'title' => 'Tomato basil pasta',
                'category' => 'Pasta',
                'description' => 'A quick weeknight pasta with a fresh tomato sauce.',
                'servings' => 2, 'minutes' => 25, 'difficulty' => Difficulty::Easy,
                'steps' => ['Soften garlic in olive oil.', 'Add the tomatoes and simmer 15 minutes.', 'Toss with the pasta and fresh basil.'],
                'ingredients' => [['spaghetti', 200, Unit::Gram], ['tomato', 4, Unit::Piece], ['garlic', 2, Unit::Piece], ['olive oil', 2, Unit::Tablespoon], ['basil', 10, Unit::Gram]],
            ],
            [
                'title' => 'Ratatouille',
                'category' => 'Vegetarian',
                'description' => 'Provençal stewed vegetables, even better the next day.',
                'servings' => 4, 'minutes' => 60, 'difficulty' => Difficulty::Medium,
                'steps' => ['Dice all the vegetables.', 'Cook each vegetable separately in olive oil.', 'Combine with tomatoes and herbs, simmer 30 minutes.'],
                'ingredients' => [['eggplant', 1, Unit::Piece], ['zucchini', 2, Unit::Piece], ['bell pepper', 2, Unit::Piece], ['tomato', 4, Unit::Piece], ['onion', 1, Unit::Piece], ['garlic', 3, Unit::Piece], ['olive oil', 4, Unit::Tablespoon]],
            ],
            [
                'title' => 'Chicken curry',
                'category' => 'Main course',
                'description' => 'Creamy coconut chicken curry served with rice.',
                'servings' => 4, 'minutes' => 45, 'difficulty' => Difficulty::Medium,
                'steps' => ['Brown the chicken pieces.', 'Cook onion, garlic and curry paste.', 'Add coconut milk and simmer 20 minutes.', 'Serve with rice.'],
                'ingredients' => [['chicken breast', 600, Unit::Gram], ['onion', 1, Unit::Piece], ['garlic', 2, Unit::Piece], ['curry paste', 2, Unit::Tablespoon], ['coconut milk', 400, Unit::Millilitre], ['rice', 300, Unit::Gram]],
            ],
            [
                'title' => 'Shakshuka',
                'category' => 'Breakfast',
                'description' => 'Eggs poached in a spiced tomato and pepper sauce.',
                'servings' => 2, 'minutes' => 30, 'difficulty' => Difficulty::Easy,
                'steps' => ['Cook onion and pepper in olive oil.', 'Add tomatoes and cumin, simmer 10 minutes.', 'Make wells and crack in the eggs, cover until set.'],
                'ingredients' => [['egg', 4, Unit::Piece], ['tomato', 3, Unit::Piece], ['bell pepper', 1, Unit::Piece], ['onion', 1, Unit::Piece], ['cumin', 1, Unit::Teaspoon], ['olive oil', 1, Unit::Tablespoon]],
            ],
            [
                'title' => 'Crêpes',
                'category' => 'Dessert',
                'description' => 'Thin French pancakes, sweet or savoury.',
                'servings' => 4, 'minutes' => 30, 'difficulty' => Difficulty::Easy,
                'steps' => ['Whisk flour, eggs and milk into a smooth batter.', 'Rest 30 minutes.', 'Cook thin crêpes in a buttered pan.'],
                'ingredients' => [['flour', 250, Unit::Gram], ['egg', 3, Unit::Piece], ['milk', 500, Unit::Millilitre], ['butter', 30, Unit::Gram], ['sugar', 1, Unit::Tablespoon]],
            ],
            [
                'title' => 'Beef bourguignon',
                'category' => 'Main course',
                'description' => 'Slow-cooked beef in red wine with mushrooms and bacon.',
                'servings' => 6, 'minutes' => 180, 'difficulty' => Difficulty::Hard,
                'steps' => ['Brown the beef in batches.', 'Cook bacon, onion and carrots.', 'Add wine and stock, simmer 2h30.', 'Add mushrooms for the last 30 minutes.'],
                'ingredients' => [['beef chuck', 1.2, Unit::Kilogram], ['red wine', 750, Unit::Millilitre], ['bacon', 150, Unit::Gram], ['mushroom', 250, Unit::Gram], ['carrot', 3, Unit::Piece], ['onion', 2, Unit::Piece], ['garlic', 2, Unit::Piece]],
            ],
            [
                'title' => 'Greek salad',
                'category' => 'Vegetarian',
                'description' => 'Tomatoes, cucumber, olives and feta, no cooking needed.',
                'servings' => 2, 'minutes' => 10, 'difficulty' => Difficulty::Easy,
                'steps' => ['Chop the vegetables.', 'Add olives and feta.', 'Dress with olive oil and oregano.'],
                'ingredients' => [['tomato', 3, Unit::Piece], ['cucumber', 1, Unit::Piece], ['feta', 150, Unit::Gram], ['black olives', 50, Unit::Gram], ['onion', 0.5, Unit::Piece], ['olive oil', 2, Unit::Tablespoon]],
            ],
        ];
    }
}
