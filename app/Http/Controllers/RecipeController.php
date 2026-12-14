<?php

namespace App\Http\Controllers;

use App\Enums\Difficulty;
use App\Enums\Unit;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RecipeController extends Controller
{
    /** GET /recipes?search=&category=&quick=1 */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'quick' => ['nullable', 'boolean'],
        ]);

        $recipes = Recipe::with(['user', 'category'])
            ->withAvg('reviews', 'rating')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($filters['category'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['quick'] ?? false, fn ($query) => $query->quick())
            ->latest()
            ->latest('id') // tiebreaker: seeded recipes share the same created_at
            ->paginate(6)
            ->withQueryString(); // keep the filters in the pagination links

        return view('recipes.index', [
            'recipes' => $recipes,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    /** GET /recipes/{recipe}: route model binding (soft-deleted recipes give a 404). */
    public function show(Recipe $recipe): View
    {
        $recipe->load([
            'user',
            'category',
            'ingredients' => fn ($query) => $query->orderBy('name'),
            'reviews' => fn ($query) => $query->latest(),
            'reviews.user',
        ]);

        // Collections: the rating stats come from the already-loaded reviews, no extra query.
        $reviews = $recipe->reviews;
        $ratingCounts = $reviews->countBy('rating');
        $ratingBreakdown = collect(range(5, 1))->mapWithKeys(fn (int $stars) => [
            $stars => $ratingCounts->get($stars, 0),
        ]);

        $related = $recipe->category
            ? $recipe->category->recipes()->whereKeyNot($recipe->id)->with(['user', 'category'])->withAvg('reviews', 'rating')->latest()->take(3)->get()
            : collect();

        return view('recipes.show', [
            'recipe' => $recipe,
            'averageRating' => $reviews->avg('rating'),
            'ratingBreakdown' => $ratingBreakdown,
            'userReview' => $reviews->firstWhere('user_id', auth()->id()), // null for guests
            'related' => $related,
        ]);
    }

    /** GET /recipes/create */
    public function create(): View
    {
        return view('recipes.create', $this->formData(new Recipe));
    }

    /** POST /recipes */
    public function store(StoreRecipeRequest $request): RedirectResponse
    {
        // Creating through the relationship sets user_id to the logged-in user.
        $recipe = $request->user()->recipes()->create([
            ...$request->recipeData(),
            'image_path' => $request->file('image')?->store('recipes', 'public'),
        ]);

        $recipe->ingredients()->sync($this->ingredientPivotData($request->ingredientRows()));

        return redirect()->route('recipes.show', $recipe)->with('status', 'Recipe created.');
    }

    /** GET /recipes/{recipe}/edit */
    public function edit(Recipe $recipe): View
    {
        Gate::authorize('update', $recipe);

        $recipe->load(['ingredients' => fn ($query) => $query->orderBy('name')]);

        return view('recipes.edit', $this->formData($recipe));
    }

    /** PUT /recipes/{recipe}: authorization is done in UpdateRecipeRequest::authorize(). */
    public function update(UpdateRecipeRequest $request, Recipe $recipe): RedirectResponse
    {
        $data = $request->recipeData();
        $oldImage = $recipe->image_path;
        $replaceImage = $request->hasFile('image') || $request->boolean('remove_image');

        if ($replaceImage) {
            $data['image_path'] = $request->file('image')?->store('recipes', 'public') ?: null;
        }

        $recipe->update($data);
        $recipe->ingredients()->sync($this->ingredientPivotData($request->ingredientRows()));

        // Delete the old photo only once the recipe points at the new one.
        if ($replaceImage && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('recipes.show', $recipe)->with('status', 'Recipe updated.');
    }

    /** DELETE /recipes/{recipe}: soft delete, so the image is kept (the recipe can be restored). */
    public function destroy(Recipe $recipe): RedirectResponse
    {
        Gate::authorize('delete', $recipe);

        $recipe->delete();

        return redirect()->route('recipes.index')->with('status', "\"{$recipe->title}\" was deleted.");
    }

    /**
     * Turn the form rows into the array sync() expects:
     * [ingredient_id => ['quantity' => ..., 'unit' => ...], ...]
     * Unknown ingredients are created on the fly.
     */
    private function ingredientPivotData(array $rows): array
    {
        return collect($rows)
            ->mapWithKeys(fn (array $row) => [
                Ingredient::firstOrCreate(['name' => Str::lower($row['name'])])->id => [
                    'quantity' => $row['quantity'],
                    'unit' => $row['unit'],
                ],
            ])
            ->all();
    }

    /** Shared data for the create and edit forms. */
    private function formData(Recipe $recipe): array
    {
        return [
            'recipe' => $recipe,
            'categories' => Category::orderBy('name')->get(),
            'difficulties' => Difficulty::cases(),
            'units' => Unit::cases(),
            'ingredientNames' => Ingredient::orderBy('name')->pluck('name'), // suggestions (datalist)
        ];
    }
}
