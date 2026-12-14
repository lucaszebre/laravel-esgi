<?php

namespace App\Models;

use App\Enums\Unit;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Custom pivot model for ingredient_recipe so that $ingredient->pivot->unit
 * is cast to the Unit enum and quantity to a float.
 */
class IngredientRecipe extends Pivot
{
    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'unit' => Unit::class,
        ];
    }
}
