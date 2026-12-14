<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Http\Request;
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
            'related' => $related,
        ]);
    }
}
