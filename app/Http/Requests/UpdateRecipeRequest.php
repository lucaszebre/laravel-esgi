<?php

namespace App\Http\Requests;

/** Same rules as creating, plus the policy check and a "remove image" checkbox. */
class UpdateRecipeRequest extends StoreRecipeRequest
{
    /** Only the author can update (RecipePolicy::update). */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('recipe'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'remove_image' => ['nullable', 'boolean'],
        ];
    }
}
