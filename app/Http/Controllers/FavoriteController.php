<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function toggle(Recipe $recipe): RedirectResponse
    {
        auth()->user()->favorites()->toggle($recipe);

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
