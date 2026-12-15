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

    /** "200 g", "1.5 l", or just "3" for pieces. */
    public function amount(): string
    {
        $quantity = rtrim(rtrim(number_format($this->quantity, 2, '.', ''), '0'), '.');

        return $this->unit === Unit::Piece ? $quantity : "{$quantity} {$this->unit->label()}";
    }
}
