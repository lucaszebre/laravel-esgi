<?php

namespace App\Http\Controllers;

use App\Events\RecipeFavorited;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function toggle(Recipe $recipe): RedirectResponse
    {
        $result = auth()->user()->favorites()->toggle($recipe);

        if (! empty($result['attached'])) {
            RecipeFavorited::dispatch(auth()->user(), $recipe);
        }

        return back();
    }

    public function index(): View
    {
        $favorites = auth()->user()
            ->favorites()
            ->with(['user', 'category'])
            ->withAvg('reviews', 'rating')
            ->latest('recipes.created_at')
            ->paginate(9);

        return view('favorites.index', [
            'favorites' => $favorites,
        ]);
    }
}
