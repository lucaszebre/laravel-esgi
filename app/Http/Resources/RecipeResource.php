<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin \App\Models\Recipe */
class RecipeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'servings' => $this->servings,
            'prep_minutes' => $this->prep_minutes,
            'difficulty' => $this->difficulty->value,
            'image_url' => $this->imageUrl(),
            // withAvg() / withCount() aggregates, only when the query asked for them
            'average_rating' => $this->whenHas('reviews_avg_rating', fn ($avg) => $avg === null ? null : round((float) $avg, 1)),
            'reviews_count' => $this->whenCounted('reviews'),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'author' => new UserResource($this->whenLoaded('user')),
            // detail endpoint only (relationships loaded)
            'steps' => $this->when(
                $this->relationLoaded('ingredients'),
                fn () => Str::of($this->instructions)->explode("\n")->map(fn ($line) => trim($line))->filter()->values(),
            ),
            'ingredients' => IngredientResource::collection($this->whenLoaded('ingredients')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'links' => [
                'self' => route('api.recipes.show', $this->id),
                'web' => route('recipes.show', $this->id),
            ],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
