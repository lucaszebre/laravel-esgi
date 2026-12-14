<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Ingredient */
class IngredientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // only present when the ingredient was loaded through a recipe (pivot table ingredient_recipe)
            'quantity' => $this->whenPivotLoaded('ingredient_recipe', fn () => $this->pivot->quantity),
            'unit' => $this->whenPivotLoaded('ingredient_recipe', fn () => $this->pivot->unit->value),
        ];
    }
}
