<?php

namespace App\Http\Requests;

use App\Enums\Difficulty;
use App\Enums\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreRecipeRequest extends FormRequest
{
    /** Any logged-in user can create a recipe (the route is behind the auth middleware). */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The form always shows a few spare ingredient rows: drop the ones left empty
     * before validating, so they don't trigger "required" errors.
     * Keys are kept (no ->values()) so an error like "ingredients.4.name" still
     * points at the row the user filled in.
     */
    protected function prepareForValidation(): void
    {
        $rows = collect($this->input('ingredients', []))
            ->filter(fn ($row) => is_array($row) && (filled($row['name'] ?? null) || filled($row['quantity'] ?? null)))
            // Collapse inner spaces so "distinct" sees "olive  oil" and "olive oil" as the same ingredient.
            ->map(fn (array $row) => is_string($row['name'] ?? null) ? [...$row, 'name' => Str::squish($row['name'])] : $row)
            ->all();

        $this->merge(['ingredients' => $rows]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'instructions' => ['required', 'string', 'max:5000'],
            'servings' => ['required', 'integer', 'between:1,20'],
            'prep_minutes' => ['required', 'integer', 'between:1,1440'],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'ingredients' => ['required', 'array', 'min:1', 'max:30'],
            'ingredients.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'ingredients.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'], // column is decimal(8,2)
            'ingredients.*.unit' => ['required', Rule::enum(Unit::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ingredients.required' => __('Add at least one ingredient.'),
            'ingredients.*.name.required' => __('Each ingredient needs a name.'),
            'ingredients.*.name.distinct' => __('This ingredient is listed twice.'),
            'ingredients.*.quantity.required' => __('Each ingredient needs a quantity.'),
            'ingredients.*.quantity.min' => __('The quantity must be at least 0.01.'),
        ];
    }

    /** Field names used in the error messages ("The time field is required."). */
    public function attributes(): array
    {
        return [
            'prep_minutes' => __('time'),
            'category_id' => __('category'),
            'image' => __('photo'),
            'ingredients.*.name' => __('ingredient'),
            'ingredients.*.quantity' => __('quantity'),
            'ingredients.*.unit' => __('unit'),
        ];
    }

    /** Validated recipe columns only (no image file, no ingredient rows). */
    public function recipeData(): array
    {
        return collect($this->validated())->except(['image', 'ingredients', 'remove_image'])->all();
    }

    /** @return array<int, array{name: string, quantity: float, unit: string}> */
    public function ingredientRows(): array
    {
        return $this->validated('ingredients');
    }
}
