<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
                'required', 'string', 'max:50',
                // unique, but ignore the category being edited
                Rule::unique('categories', 'name')->ignore($this->route('category')),
            ],
        ];
    }
}
