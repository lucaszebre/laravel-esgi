<?php

namespace App\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable(['name'])]
class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory;

    /**
     * The one place an ingredient name is cleaned up: trimmed, inner spaces
     * collapsed, lowercased. " Olive  Oil " -> "olive oil".
     */
    public static function normalizeName(string $name): string
    {
        return Str::of($name)->squish()->lower()->value();
    }

    /**
     * Find an ingredient by name, or create it.
     * The name is normalized before the lookup, not only on save: otherwise
     * "Tomato" would miss the existing "tomato" row and the insert would hit
     * the unique index.
     */
    public static function findOrCreateByName(string $name): self
    {
        return static::firstOrCreate(['name' => static::normalizeName($name)]);
    }

    /** Safety net: the name is normalized whatever code path saves it. */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value) => static::normalizeName($value));
    }

    /** Recipes using this ingredient, with the quantity/unit stored on the pivot. */
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class)
            ->using(IngredientRecipe::class)
            ->withPivot(['quantity', 'unit'])
            ->withTimestamps();
    }
}
