<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Called directly, not over HTTP: the TrimStrings middleware already trims
 * request input, so only these tests prove the model does the work itself.
 */
class IngredientTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_are_trimmed_squished_and_lowercased(): void
    {
        $this->assertSame('tomato', Ingredient::normalizeName(' Tomato '));
        $this->assertSame('olive oil', Ingredient::normalizeName("  Olive \t Oil\n"));
    }

    public function test_find_or_create_reuses_the_same_row_whatever_the_spelling(): void
    {
        $first = Ingredient::findOrCreateByName('tomato');

        foreach ([' Tomato ', 'TOMATO', "tomato\n"] as $spelling) {
            $this->assertTrue(Ingredient::findOrCreateByName($spelling)->is($first), "\"{$spelling}\" created a new row");
        }

        Ingredient::findOrCreateByName('Olive  Oil');
        Ingredient::findOrCreateByName('olive oil');

        $this->assertSame(['olive oil', 'tomato'], Ingredient::orderBy('name')->pluck('name')->all());
    }

    public function test_the_name_is_normalized_on_save_whatever_the_code_path(): void
    {
        $ingredient = Ingredient::create(['name' => '  Black   Pepper ']);

        $this->assertSame('black pepper', $ingredient->name);
        $this->assertDatabaseHas('ingredients', ['name' => 'black pepper']);
    }
}
