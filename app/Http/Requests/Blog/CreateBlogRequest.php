<?php

namespace App\Http\Requests\Blog;

use Illuminate\Foundation\Http\FormRequest;

class CreateBlogRequest extends FormRequest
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
            'section_images_data' => ['nullable', 'array'],
            'section_images_data.*' => ['nullable', 'array'],
            'section_images_data.*.*' => ['nullable', 'string'],
        ];
    }
}
