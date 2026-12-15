<?php

namespace App\Observers;

use App\Models\Recipe;
use Illuminate\Support\Facades\Storage;

class RecipeObserver
{
    /**
     * Handle the Recipe "forceDeleted" event.
     */
    public function forceDeleted(Recipe $recipe): void
    {
        if ($recipe->image_path) {
            Storage::disk('public')->delete($recipe->image_path);
        }
    }
}
