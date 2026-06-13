<?php

namespace App\Http\Requests\Blog;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBlogRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'main_image_data' => ['nullable', 'string'],
            'thumbnail' => ['nullable', 'image'],
            'section_titles' => ['required', 'array', 'min:1'],
            'section_titles.*' => ['required', 'string', 'max:255'],
            'section_contents' => ['required', 'array', 'min:1'],
            'section_contents.*' => ['required', 'string'],
            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['nullable', 'integer'],
            'section_images_data' => ['nullable', 'array'],
            'section_images_data.*' => ['nullable', 'array'],
            'section_images_data.*.*' => ['nullable', 'string'],
            'removed_sections' => ['nullable', 'array'],
            'removed_sections.*' => ['integer'],
            'removed_images' => ['nullable', 'array'],
            'removed_images.*' => ['nullable', 'array'],
            'removed_images.*.*' => ['integer'],
        ];
    }
}
