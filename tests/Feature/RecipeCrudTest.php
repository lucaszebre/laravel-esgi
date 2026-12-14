<?php

namespace Tests\Feature;

use App\Enums\Difficulty;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipeCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite(); // the pages render without a built manifest
        Storage::fake('public');
    }

    /** A valid form submission; override any field with $overrides. */
    private function validPayload(array $overrides = []): array
    {
        return [
            'title' => 'Tomato soup',
            'description' => 'A quick soup.',
            'instructions' => "Chop.\nCook.\nBlend.",
            'servings' => 2,
            'prep_minutes' => 25,
            'difficulty' => Difficulty::Easy->value,
            'category_id' => Category::factory()->create()->id,
            'ingredients' => [
                ['name' => 'tomato', 'quantity' => 4, 'unit' => Unit::Piece->value],
                ['name' => 'olive oil', 'quantity' => 1, 'unit' => Unit::Tablespoon->value],
            ],
            ...$overrides,
        ];
    }

    // ---------------------------------------------------------------- guests

    public function test_guests_are_sent_to_login_for_every_write_route(): void
    {
        $recipe = Recipe::factory()->create();

        $this->get(route('recipes.create'))->assertRedirect(route('login'));
        $this->post(route('recipes.store'), $this->validPayload())->assertRedirect(route('login'));
        $this->get(route('recipes.edit', $recipe))->assertRedirect(route('login'));
        $this->put(route('recipes.update', $recipe), $this->validPayload())->assertRedirect(route('login'));
        $this->delete(route('recipes.destroy', $recipe))->assertRedirect(route('login'));

        $this->assertDatabaseCount('recipes', 1);
        $this->assertNotSoftDeleted($recipe);
    }

    // ---------------------------------------------------------------- create

    public function test_the_create_form_is_shown_to_logged_in_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('recipes.create'))
            ->assertOk();
    }

    public function test_a_user_creates_a_recipe_with_its_ingredients(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('recipes.store'), $this->validPayload());

        $recipe = Recipe::sole();
        $response->assertRedirect(route('recipes.show', $recipe))->assertSessionHas('status');

        $this->assertSame($user->id, $recipe->user_id);
        $this->assertSame('Tomato soup', $recipe->title);
        $this->assertSame(
            ['olive oil' => [1.0, 'tbsp'], 'tomato' => [4.0, 'piece']],
            $recipe->ingredients->sortBy('name')
                ->mapWithKeys(fn (Ingredient $i) => [$i->name => [
                    (float) $i->pivot->getRawOriginal('quantity'), // SQLite gives "4", MySQL "4.00"
                    $i->pivot->getRawOriginal('unit'),
                ]])
                ->all(),
        );
    }

    public function test_the_author_is_always_the_logged_in_user(): void
    {
        $user = User::factory()->create();
        $someoneElse = User::factory()->create();

        $this->actingAs($user)->post(route('recipes.store'), $this->validPayload(['user_id' => $someoneElse->id]));

        $this->assertSame($user->id, Recipe::sole()->user_id);
    }

    public function test_an_uploaded_photo_is_stored(): void
    {
        $this->actingAs(User::factory()->create())->post(route('recipes.store'), $this->validPayload([
            'image' => UploadedFile::fake()->create('soup.jpg', 100, 'image/jpeg'),
        ]));

        $recipe = Recipe::sole();
        $this->assertNotNull($recipe->image_path);
        Storage::disk('public')->assertExists($recipe->image_path);
    }

    public function test_existing_ingredients_are_reused_whatever_the_case_or_spacing(): void
    {
        $user = User::factory()->create();
        $olive = Ingredient::factory()->create(['name' => 'olive oil']);

        $this->actingAs($user)->post(route('recipes.store'), $this->validPayload([
            'ingredients' => [
                ['name' => 'Olive  Oil', 'quantity' => 1, 'unit' => Unit::Tablespoon->value],
                ['name' => 'TOMATO', 'quantity' => 2, 'unit' => Unit::Piece->value],
            ],
        ]))->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('recipes.store'), $this->validPayload([
            'title' => 'Second soup',
            'ingredients' => [['name' => 'tomato', 'quantity' => 3, 'unit' => Unit::Piece->value]],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['olive oil', 'tomato'], Ingredient::orderBy('name')->pluck('name')->all());
        $this->assertTrue(Recipe::where('title', 'Tomato soup')->sole()->ingredients->contains($olive));
    }

    // ------------------------------------------------------------ validation

    public function test_required_fields_and_ranges_are_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('recipes.store'), $this->validPayload([
                'title' => '',
                'description' => '',
                'instructions' => '',
                'servings' => 0,
                'prep_minutes' => 2000,
                'difficulty' => 'impossible',
                'category_id' => 999,
            ]))
            ->assertSessionHasErrors([
                'title', 'description', 'instructions', 'servings', 'prep_minutes', 'difficulty', 'category_id',
            ]);

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_a_recipe_needs_at_least_one_ingredient(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('recipes.store'), $this->validPayload(['ingredients' => []]))
            ->assertSessionHasErrors(['ingredients' => 'Add at least one ingredient.']);

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_empty_spare_rows_are_ignored(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('recipes.store'), $this->validPayload([
                'ingredients' => [
                    ['name' => 'tomato', 'quantity' => 4, 'unit' => Unit::Piece->value],
                    ['name' => '', 'quantity' => '', 'unit' => Unit::Gram->value],
                    ['name' => '', 'quantity' => '', 'unit' => Unit::Gram->value],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertCount(1, Recipe::sole()->ingredients);
    }

    public function test_ingredient_errors_point_at_the_row_that_was_filled_in(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('recipes.store'), $this->validPayload([
                'ingredients' => [
                    ['name' => 'tomato', 'quantity' => 4, 'unit' => Unit::Piece->value],
                    ['name' => '', 'quantity' => '', 'unit' => Unit::Gram->value],
                    ['name' => 'salt', 'quantity' => 0, 'unit' => 'bucket'],
                ],
            ]))
            ->assertSessionHasErrors(['ingredients.2.quantity', 'ingredients.2.unit'])
            ->assertSessionDoesntHaveErrors(['ingredients.1.name', 'ingredients.0.name']);
    }

    public function test_the_same_ingredient_cannot_be_listed_twice(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('recipes.store'), $this->validPayload([
                'ingredients' => [
                    ['name' => 'olive oil', 'quantity' => 1, 'unit' => Unit::Tablespoon->value],
                    ['name' => 'Olive  Oil', 'quantity' => 2, 'unit' => Unit::Tablespoon->value],
                ],
            ]))
            ->assertSessionHasErrors(['ingredients.1.name' => 'This ingredient is listed twice.']);

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_the_photo_must_be_an_image(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('recipes.store'), $this->validPayload([
                'image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('image');
    }

    // ---------------------------------------------------------------- update

    public function test_the_author_sees_the_edit_form(): void
    {
        $recipe = Recipe::factory()->create();

        $this->actingAs($recipe->user)->get(route('recipes.edit', $recipe))->assertOk();
    }

    public function test_the_author_updates_the_recipe_and_its_ingredients_are_replaced(): void
    {
        $recipe = Recipe::factory()->create(['title' => 'Old title']);
        $old = Ingredient::factory()->create(['name' => 'butter']);
        $recipe->ingredients()->attach($old, ['quantity' => 50, 'unit' => Unit::Gram->value]);

        $this->actingAs($recipe->user)
            ->put(route('recipes.update', $recipe), $this->validPayload([
                'title' => 'New title',
                'ingredients' => [['name' => 'tomato', 'quantity' => 3, 'unit' => Unit::Piece->value]],
            ]))
            ->assertRedirect(route('recipes.show', $recipe))
            ->assertSessionHasNoErrors();

        $recipe->refresh();
        $this->assertSame('New title', $recipe->title);
        $this->assertSame(['tomato'], $recipe->ingredients->pluck('name')->all());
        $this->assertDatabaseHas('ingredients', ['name' => 'butter']); // only the link is removed, not the ingredient
    }

    public function test_a_new_photo_replaces_the_old_one(): void
    {
        $recipe = Recipe::factory()->create(['image_path' => 'recipes/old.jpg']);
        Storage::disk('public')->put('recipes/old.jpg', 'old');

        $this->actingAs($recipe->user)->put(route('recipes.update', $recipe), $this->validPayload([
            'image' => UploadedFile::fake()->create('new.jpg', 100, 'image/jpeg'),
        ]))->assertSessionHasNoErrors();

        $recipe->refresh();
        $this->assertNotSame('recipes/old.jpg', $recipe->image_path);
        Storage::disk('public')->assertExists($recipe->image_path);
        Storage::disk('public')->assertMissing('recipes/old.jpg');
    }

    public function test_the_photo_can_be_removed(): void
    {
        $recipe = Recipe::factory()->create(['image_path' => 'recipes/old.jpg']);
        Storage::disk('public')->put('recipes/old.jpg', 'old');

        $this->actingAs($recipe->user)->put(route('recipes.update', $recipe), $this->validPayload([
            'remove_image' => '1',
        ]))->assertSessionHasNoErrors();

        $this->assertNull($recipe->refresh()->image_path);
        Storage::disk('public')->assertMissing('recipes/old.jpg');
    }

    public function test_updates_are_validated_too(): void
    {
        $recipe = Recipe::factory()->create(['title' => 'Kept']);

        $this->actingAs($recipe->user)
            ->put(route('recipes.update', $recipe), $this->validPayload(['title' => '', 'ingredients' => []]))
            ->assertSessionHasErrors(['title', 'ingredients']);

        $this->assertSame('Kept', $recipe->refresh()->title);
    }

    // --------------------------------------------------------- authorization

    public function test_other_users_cannot_edit_update_or_delete_a_recipe(): void
    {
        $recipe = Recipe::factory()->create(['title' => 'Mine']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('recipes.edit', $recipe))->assertForbidden();
        $this->actingAs($intruder)->put(route('recipes.update', $recipe), $this->validPayload(['title' => 'Hacked']))->assertForbidden();
        $this->actingAs($intruder)->delete(route('recipes.destroy', $recipe))->assertForbidden();

        $this->assertSame('Mine', $recipe->refresh()->title);
        $this->assertNotSoftDeleted($recipe);
    }

    // ---------------------------------------------------------------- delete

    public function test_the_author_deletes_the_recipe_softly(): void
    {
        $recipe = Recipe::factory()->create(['image_path' => 'recipes/kept.jpg']);
        Storage::disk('public')->put('recipes/kept.jpg', 'photo');

        $this->actingAs($recipe->user)
            ->delete(route('recipes.destroy', $recipe))
            ->assertRedirect(route('recipes.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted($recipe);
        Storage::disk('public')->assertExists('recipes/kept.jpg'); // kept so the recipe can be restored
        $this->get(route('recipes.show', $recipe))->assertNotFound();
    }
}
