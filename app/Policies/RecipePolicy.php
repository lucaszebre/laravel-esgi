<?php

namespace App\Policies;

use App\Models\Recipe;
use App\Models\User;

/**
 * Auto-discovered by Laravel (App\Models\Recipe -> App\Policies\RecipePolicy).
 * Used with Gate::authorize() in controllers and @can in Blade.
 */
class RecipePolicy
{
    /** Only the author can edit their recipe. */
    public function update(User $user, Recipe $recipe): bool
    {
        return $recipe->user_id === $user->id;
    }

    /** Only the author can delete their recipe. */
    public function delete(User $user, Recipe $recipe): bool
    {
        return $recipe->user_id === $user->id;
    }
}
