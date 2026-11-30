<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class UpdateRssSourceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $source = $this->route('rss_source');

        return [
            'name' => 'required|string|max:100',
            'slug' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('rss_sources', 'slug')->ignore($source),
            ],
            'logo_url' => 'nullable|url|max:500',
            'url' => 'required|url|max:500',
            'category_id' => 'required|integer|exists:categories,id',
            'publish_mode' => 'required|in:auto,pending',
            'title_selector' => 'nullable|string|max:255',
            'summary_selector' => 'nullable|string|max:255',
            'content_selector' => 'nullable|string|max:255',
            'image_selector' => 'nullable|string|max:255',
            'strip_selectors' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên nguồn báo.',
            'url.required' => 'Vui lòng nhập URL RSS Feed.',
            'category_id.required' => 'Vui lòng chọn danh mục.',
        ];
    }
}
