<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Used for both creating and renaming a category (admin routes only). */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the "admin" middleware already protects these routes
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => [
                'bail', 'required', 'string', 'max:50',
                // Unique whatever the case ("Dessert" = "dessert"), ignoring the category being edited.
                function (string $attribute, string $value, Closure $fail) {
                    $taken = Category::when($this->route('category'), fn ($query, Category $category) => $query->whereKeyNot($category->id))
                        ->pluck('name')
                        ->contains(fn (string $name) => Str::lower($name) === Str::lower($value));

                    if ($taken) {
                        $fail(__('This category already exists.'));
                    }
                },
            ],
        ];
    }
}
