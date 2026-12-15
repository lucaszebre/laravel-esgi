<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\MealPlan */
class MealPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->planned_for->toDateString(),
            'meal_type' => $this->meal_type->value,
            'servings' => $this->servings,
            'recipe' => new RecipeResource($this->whenLoaded('recipe')),
        ];
    }
}
