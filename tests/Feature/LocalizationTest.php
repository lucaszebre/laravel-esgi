<?php

namespace Tests\Feature;

use App\Enums\Difficulty;
use App\Enums\MealType;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** French/English: the nav switch, the translated pages, and the completeness of the lang files. */
class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_site_is_in_english_by_default(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Latest recipes')
            ->assertSee('value="fr"', false)
            ->assertDontSee('value="en"', false);
    }

    public function test_the_switch_changes_the_language_and_is_remembered(): void
    {
        $this->from(route('recipes.index'))
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertRedirect(route('recipes.index'));

        $this->get(route('home'))->assertSee('<html lang="fr">', false)->assertSee('Dernières recettes');
        $this->get(route('recipes.index'))->assertSee('Rechercher')->assertDontSee('Search');

        $this->post(route('locale.update'), ['locale' => 'en']);
        $this->get(route('home'))->assertSee('Latest recipes');
    }

    public function test_an_unknown_language_is_rejected(): void
    {
        foreach (['de', '../fr', '', ['fr']] as $locale) {
            $this->post(route('locale.update'), ['locale' => $locale])->assertSessionHasErrors('locale');
        }

        $this->get(route('home'))->assertSee('<html lang="en">', false);
    }

    public function test_the_language_is_kept_after_logging_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post(route('locale.update'), ['locale' => 'fr']);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertSee('Déconnexion');

        $this->post(route('logout'));
        $this->assertGuest();
        $this->app->setLocale('en'); // requests of one test share the app: only the session may bring French back
        $this->get(route('home'))->assertSee('Connexion');
    }

    public function test_validation_errors_and_field_names_are_translated(): void
    {
        $this->withSession(['locale' => 'fr']);

        $this->post(route('register'), [])->assertSessionHasErrors([
            'name' => 'Le champ nom est obligatoire.',
            'password' => 'Le champ mot de passe est obligatoire.',
        ]);
        $this->post(route('login'), ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte.']);

        $this->actingAs(User::factory()->create())
            ->post(route('recipes.store'), ['prep_minutes' => 5000])
            ->assertSessionHasErrors([
                'prep_minutes' => 'Le champ temps doit être compris entre 1 et 1440.',
                'ingredients' => 'Ajoutez au moins un ingrédient.',
            ]);
    }

    public function test_flash_messages_dates_and_enum_labels_are_translated(): void
    {
        $this->withSession(['locale' => 'fr']);

        $recipe = Recipe::factory()->create(['title' => "Soupe à l'oignon", 'difficulty' => Difficulty::Easy]);
        $recipe->ingredients()->attach(Ingredient::factory()->create(), ['quantity' => 2, 'unit' => Unit::Tablespoon]);

        $this->get(route('recipes.show', $recipe))->assertSee('Facile')->assertSee('2 c. à s.');

        $this->actingAs($recipe->user)
            ->delete(route('recipes.destroy', $recipe))
            ->assertSessionHas('status', "« Soupe à l'oignon » a été supprimée.");

        $this->travel(2)->hours();
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.trash.index'))
            ->assertSee('supprimée il y a 2 heures');
    }

    /** Names typed by users end up inside translated strings: they must still be escaped. */
    public function test_user_text_in_translated_strings_is_escaped(): void
    {
        $category = Category::factory()->create(['name' => '"><script>x</script>']);

        $this->actingAs(User::factory()->admin()->create())->withSession(['locale' => 'fr']);

        $this->get(route('admin.categories.index'))->assertOk()->assertDontSee('<script>x</script>', false);
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertDontSee('<script>x</script>', false);
    }

    /** The sentence is printed unescaped (it contains a link): names and titles must be escaped by the view. */
    public function test_notifications_are_translated_and_escaped(): void
    {
        $recipe = Recipe::factory()->create(['title' => 'Soupe <b>maison</b>']);
        $fan = User::factory()->create(['name' => 'Zoé <script>x</script>']);

        $this->withSession(['locale' => 'fr'])->actingAs($fan);
        $this->post(route('recipes.favorite', $recipe));
        $this->post(route('recipes.reviews.store', $recipe), ['rating' => 4]);

        $this->actingAs($recipe->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('a ajouté votre recette Soupe <b>maison</b> à ses favoris.')
            ->assertSeeText('a donné la note de 4/5 à Soupe <b>maison</b>')
            ->assertSee(route('recipes.show', $recipe).'#reviews', false)
            ->assertDontSee('<script>x</script>', false)
            ->assertDontSee('<b>maison</b>', false);

        $recipe->delete();

        $this->get(route('notifications.index'))->assertOk()->assertSee('(supprimée)');
    }

    public function test_the_planner_and_shopping_list_are_translated(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create(['title' => 'Ratatouille', 'servings' => 2]);
        $recipe->ingredients()->attach(Ingredient::factory()->create(['name' => 'tomate']), ['quantity' => 3, 'unit' => Unit::Piece]);
        $recipe->ingredients()->attach(Ingredient::factory()->create(['name' => 'huile']), ['quantity' => 1, 'unit' => Unit::Tablespoon]);
        $sunday = now()->endOfWeek();

        $this->withSession(['locale' => 'fr'])->actingAs($user);

        $this->post(route('planner.store'), [
            'recipe_id' => $recipe->id,
            'planned_for' => $sunday->toDateString(),
            'meal_type' => MealType::Dinner->value,
            'servings' => 4,
        ])->assertSessionHas('status', 'Votre planning a été enregistré.');

        $this->get(route('planner.index'))
            ->assertOk()
            ->assertSee('Dimanche '.$sunday->format('d/m'))
            ->assertSee('Petit-déjeuner')
            ->assertSee('4 portion(s)')
            ->assertSee('data-confirm="Retirer ce repas de votre planning ?"', false);

        $this->get(route('shopping-list.index'))
            ->assertOk()
            ->assertSeeTextInOrder(['2 ingrédient(s) à acheter', 'huile', '2', 'c. à s.', 'tomate', '6'])
            ->assertDontSeeText('pièce');

        $this->get(route('recipes.show', $recipe))->assertSee('<option value="dinner">Dîner</option>', false);

        $this->post(route('planner.store'), ['planned_for' => '2020-01-01'])->assertSessionHasErrors(['recipe_id' => 'Le champ recette est obligatoire.', 'planned_for']);
    }

    public function test_favorites_and_profiles_are_translated(): void
    {
        $recipe = Recipe::factory()->create();
        $user = User::factory()->create();
        $user->favorites()->attach($recipe);

        $this->withSession(['locale' => 'fr'])->actingAs($user);

        $this->get(route('favorites.index'))->assertOk()->assertSee('Mes favoris')->assertSee('1 recette favorite');
        $this->get(route('users.show', $recipe->user))->assertOk()->assertSee('Profil public')->assertSee('Favoris reçus');
    }

    public function test_the_api_stays_in_english(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->postJson('/api/tokens', [])
            ->assertJsonPath('errors.email.0', 'The email field is required.');
    }

    /** Fails with the missing sentence when a new __('...') isn't added to lang/en.json and lang/fr.json. */
    public function test_every_translated_string_is_in_both_json_files(): void
    {
        $used = collect([...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))])
            ->flatMap(function ($file) {
                preg_match_all("/(?:__|trans_choice)\(\s*'((?:[^'\\\\]|\\\\.)+)'/", $file->getContents(), $matches);

                return array_map(stripslashes(...), $matches[1]);
            })
            ->reject(fn (string $key) => preg_match('/^(auth|pagination|passwords|validation)\.\w/', $key))
            ->concat(collect([...Difficulty::cases(), ...MealType::cases()])->map(fn ($case) => ucfirst($case->value)))
            ->concat(array_column(Unit::cases(), 'value'))
            ->unique();

        $this->assertGreaterThan(100, $used->count());

        foreach (array_keys(config('app.locales')) as $locale) {
            $translated = array_keys(File::json(lang_path("{$locale}.json")));

            $this->assertSame([], $used->diff($translated)->values()->all(), "Missing from lang/{$locale}.json");
        }
    }

    /** A placeholder lost in translation (":name") would silently drop the value. */
    public function test_french_files_have_the_same_keys_and_placeholders_as_english(): void
    {
        $pairs = ['json' => [File::json(lang_path('en.json')), File::json(lang_path('fr.json'))]];

        foreach (['auth', 'pagination', 'passwords', 'validation'] as $group) {
            $pairs[$group] = array_map(
                fn (string $locale) => Arr::dot(Arr::except(require lang_path("{$locale}/{$group}.php"), ['custom', 'attributes'])),
                ['en', 'fr'],
            );
        }

        $placeholders = function (string $text): array {
            preg_match_all('/:[a-z]+/', $text, $matches);

            return collect($matches[0])->unique()->sort()->values()->all();
        };

        foreach ($pairs as $group => [$english, $french]) {
            $this->assertEqualsCanonicalizing(array_keys($english), array_keys($french), "lang files: {$group}");

            foreach ($english as $key => $text) {
                $this->assertSame($placeholders($text), $placeholders($french[$key]), "{$group}: {$key}");
            }
        }
    }
}
