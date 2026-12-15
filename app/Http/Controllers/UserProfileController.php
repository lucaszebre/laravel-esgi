<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function show(User $user): View
    {
        $user->load([
            'recipes.user',
            'recipes.category',
            'recipes.reviews',
            'recipes.favoritedBy',
        ]);

        $recipes = $user->recipes;

        // Calculate each recipe's average rating for the recipe card.
        $recipes->each(function ($recipe) {
            $recipe->setAttribute(
                'reviews_avg_rating',
                $recipe->reviews->avg('rating')
            );
        });

        // Average rating across all reviews on all the user's recipes.
        $averageRating = $recipes
            ->flatMap
            ->reviews
            ->avg('rating');

        // Total favorites received by all the user's recipes.
        $favoritesReceived = $recipes->sum(
            fn ($recipe) => $recipe->favoritedBy->count()
        );

        return view('users.show', [
            'user' => $user,
            'recipes' => $recipes,
            'averageRating' => $averageRating,
            'favoritesReceived' => $favoritesReceived,
        ]);
    }
}
