<?php

namespace App\Models;

use App\Enums\MealType;
use Database\Factories\MealPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One recipe planned for one meal slot (day + breakfast/lunch/dinner) of a user.
 * `servings` can differ from the recipe's servings: the shopping list scales
 * each ingredient by servings / recipe->servings.
 */
#[Fillable(['recipe_id', 'planned_for', 'meal_type', 'servings'])]
class MealPlan extends Model
{
    /** @use HasFactory<MealPlanFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'planned_for' => 'date',
            'meal_type' => MealType::class,
            'servings' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}
