<?php

namespace App\Policies;

use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * Authors can't review their own recipe.
     * Called with the recipe as an extra argument: Gate::allows('create', [Review::class, $recipe]).
     */
    public function create(User $user, Recipe $recipe): bool
    {
        return $recipe->user_id !== $user->id;
    }

    /** Only the person who wrote the review can delete it. */
    public function delete(User $user, Review $review): bool
    {
        return $review->user_id === $user->id;
    }
}
