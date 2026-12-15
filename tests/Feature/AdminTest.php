<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite(); // the pages render without a built manifest
        Storage::fake('public');
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function trashedRecipe(array $attributes = []): Recipe
    {
        $recipe = Recipe::factory()->create($attributes);
        $recipe->delete();

        return $recipe;
    }

    // ---------------------------------------------------------------- access

    /** Every admin route: method, name, and the model its URL needs. */
    public static function adminRoutes(): array
    {
        return [
            'home' => ['get', 'admin.home', null],
            'category list' => ['get', 'admin.categories.index', null],
            'category create form' => ['get', 'admin.categories.create', null],
            'category store' => ['post', 'admin.categories.store', null],
            'category edit form' => ['get', 'admin.categories.edit', 'category'],
            'category update' => ['put', 'admin.categories.update', 'category'],
            'category delete' => ['delete', 'admin.categories.destroy', 'category'],
            'trash list' => ['get', 'admin.trash.index', null],
            'trash restore' => ['patch', 'admin.trash.restore', 'recipe'],
            'trash delete' => ['delete', 'admin.trash.destroy', 'recipe'],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_only_admins_reach_the_admin_area(string $method, string $route, ?string $model): void
    {
        $category = Category::factory()->create(['name' => 'Dessert']);
        $recipe = $this->trashedRecipe();
        $url = route($route, match ($model) {
            'category' => $category,
            'recipe' => $recipe,
            null => [],
        });

        $this->{$method}($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->{$method}($url)->assertForbidden();

        $this->assertModelExists($category);
        $this->assertSoftDeleted($recipe);
    }

    public function test_the_admin_link_is_only_shown_to_admins(): void
    {
        $this->get(route('home'))->assertDontSee(route('admin.home'));
        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee(route('admin.home'));
        $this->actingAsAdmin()->get(route('home'))->assertSee(route('admin.home'));
    }

    public function test_users_cannot_make_themselves_admin_when_registering(): void
    {
        $this->post(route('register'), [
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'password' => 'a-long-password-1',
            'password_confirmation' => 'a-long-password-1',
            'is_admin' => true,
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::where('email', 'mallory@example.com')->sole()->is_admin);
    }

    // ---------------------------------------------------------------- categories

    public function test_the_category_list_shows_the_number_of_recipes(): void
    {
        $category = Category::factory()->create(['name' => 'Dessert']);
        Recipe::factory()->count(3)->for($category)->create();
        Recipe::factory()->for($category)->create()->delete(); // in the trash: not counted

        $this->actingAsAdmin()
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Dessert')
            ->assertViewHas('categories', fn ($categories) => $categories->sole()->recipes_count === 3);
    }

    public function test_an_admin_creates_a_category(): void
    {
        $this->actingAsAdmin();

        $this->get(route('admin.categories.create'))->assertOk();
        $this->post(route('admin.categories.store'), ['name' => 'Dessert'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Dessert']);
    }

    public function test_an_admin_renames_a_category(): void
    {
        $category = Category::factory()->create(['name' => 'Desert']);
        $this->actingAsAdmin();

        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Desert');
        $this->put(route('admin.categories.update', $category), ['name' => 'Dessert'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('Dessert', $category->fresh()->name);
    }

    public function test_category_names_are_required_short_and_unique_whatever_the_case(): void
    {
        Category::factory()->create(['name' => 'Dessert']);
        $this->actingAsAdmin();

        foreach (['', str_repeat('a', 51), 'Dessert', 'dESSERT'] as $name) {
            $this->post(route('admin.categories.store'), ['name' => $name])->assertSessionHasErrors('name');
        }

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_renaming_ignores_the_category_itself_but_not_the_others(): void
    {
        $category = Category::factory()->create(['name' => 'dessert']);
        Category::factory()->create(['name' => 'Soup']);
        $this->actingAsAdmin();

        $this->put(route('admin.categories.update', $category), ['name' => 'Dessert'])->assertSessionHasNoErrors();
        $this->put(route('admin.categories.update', $category), ['name' => 'soup'])->assertSessionHasErrors('name');

        $this->assertSame('Dessert', $category->fresh()->name);
    }

    public function test_deleting_a_category_keeps_its_recipes(): void
    {
        $category = Category::factory()->create();
        $recipe = Recipe::factory()->for($category)->create();

        $this->actingAsAdmin()
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertModelMissing($category);
        $this->assertNull($recipe->fresh()->category_id);
        $this->get(route('recipes.show', $recipe))->assertOk()->assertSee('Uncategorized');
    }

    // ---------------------------------------------------------------- trash

    public function test_the_trash_only_lists_deleted_recipes(): void
    {
        $this->trashedRecipe(['title' => 'Old soup']);
        Recipe::factory()->create(['title' => 'Fresh salad']);

        $this->actingAsAdmin()
            ->get(route('admin.trash.index'))
            ->assertOk()
            ->assertSee('Old soup')
            ->assertDontSee('Fresh salad');
    }

    public function test_an_admin_restores_a_recipe(): void
    {
        $recipe = $this->trashedRecipe();

        $this->actingAsAdmin()
            ->patch(route('admin.trash.restore', $recipe))
            ->assertRedirect(route('admin.trash.index'));

        $this->assertNotSoftDeleted($recipe);
        $this->get(route('recipes.show', $recipe))->assertOk();
    }

    public function test_an_admin_permanently_deletes_a_recipe_with_its_photo_and_related_rows(): void
    {
        $path = UploadedFile::fake()->create('soup.jpg', 10, 'image/jpeg')->store('recipes', 'public');
        $recipe = Recipe::factory()->create(['image_path' => $path]);
        $ingredient = Ingredient::factory()->create();
        $recipe->ingredients()->attach($ingredient, ['quantity' => 1, 'unit' => 'piece']);
        $review = Review::factory()->for($recipe)->create();
        $recipe->favoritedBy()->attach(User::factory()->create());
        $recipe->delete();
        Storage::disk('public')->assertExists($path); // still there while it's in the trash

        $this->actingAsAdmin()
            ->delete(route('admin.trash.destroy', $recipe))
            ->assertRedirect(route('admin.trash.index'));

        $this->assertModelMissing($recipe);
        $this->assertModelMissing($review);
        $this->assertDatabaseCount('ingredient_recipe', 0);
        $this->assertDatabaseCount('favorites', 0);
        $this->assertModelExists($ingredient); // shared with other recipes
        Storage::disk('public')->assertMissing($path);
    }

    public function test_a_recipe_that_is_not_in_the_trash_cannot_be_restored_or_erased(): void
    {
        $recipe = Recipe::factory()->create();
        $this->actingAsAdmin();

        $this->patch(route('admin.trash.restore', $recipe))->assertNotFound();
        $this->delete(route('admin.trash.destroy', $recipe))->assertNotFound();

        $this->assertNotSoftDeleted($recipe);
    }
}
