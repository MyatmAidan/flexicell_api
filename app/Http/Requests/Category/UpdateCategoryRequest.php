<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'category_name')->ignore($this->route('id')),
            ],
            'color' => ['nullable', 'string', 'max:7'],
        ];
    }
}
