<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Read-only, public. */
class RecipeController extends Controller
{
    /** GET /api/recipes?search=&category=&quick=1&page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'quick' => ['nullable', 'boolean'],
        ]);

        $recipes = Recipe::with(['user', 'category'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->filter($filters) // same scope as the website
            ->latest()
            ->latest('id') // tiebreaker: seeded recipes share the same created_at
            ->paginate(10)
            ->withQueryString();

        // A paginated collection adds "links" and "meta" (current_page, total, ...) to the JSON.
        return RecipeResource::collection($recipes);
    }

    /** GET /api/recipes/{recipe} */
    public function show(Recipe $recipe): RecipeResource
    {
        $recipe->load(['user', 'category', 'ingredients', 'reviews.user'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        return new RecipeResource($recipe);
    }
}
