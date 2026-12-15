<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreReviewRequest extends FormRequest
{
    /** ReviewPolicy::create: you can't review your own recipe (403). */
    public function authorize(): bool
    {
        return $this->user()->can('create', [Review::class, $this->route('recipe')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** One review per user per recipe (there's also a unique index on the table). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $alreadyReviewed = $this->route('recipe')->reviews()->whereBelongsTo($this->user())->exists();

                if ($alreadyReviewed) {
                    $validator->errors()->add('rating', __('You have already reviewed this recipe.'));
                }
            },
        ];
    }
}
