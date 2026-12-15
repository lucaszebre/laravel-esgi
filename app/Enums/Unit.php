<?php

namespace App\Enums;

/**
 * Units used on the ingredient_recipe pivot.
 * Quantities can only be summed (e.g. in the shopping list) when the unit matches.
 */
enum Unit: string
{
    case Gram = 'g';
    case Kilogram = 'kg';
    case Millilitre = 'ml';
    case Litre = 'l';
    case Piece = 'piece';
    case Tablespoon = 'tbsp';
    case Teaspoon = 'tsp';
    case Pinch = 'pinch';

    /** Shown to the user; ->value stays the same in every language (database, API). */
    public function label(): string
    {
        return __($this->value); // "tbsp" => "c. à s." in lang/fr.json
    }
}
