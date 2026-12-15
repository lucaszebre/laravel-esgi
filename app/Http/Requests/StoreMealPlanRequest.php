<?php

namespace App\Http\Requests;

use App\Enums\MealType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMealPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'recipe_id' => [
                'required',
                'integer',
                Rule::exists('recipes', 'id')->withoutTrashed(),
            ],
            'planned_for' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.now()->startOfWeek()->toDateString(),
            ],
            'meal_type' => ['required', Rule::enum(MealType::class)],
            'servings' => ['required', 'integer', 'between:1,12'],
        ];
    }
}
