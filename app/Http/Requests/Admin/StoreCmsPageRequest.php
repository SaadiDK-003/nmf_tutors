<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\PurifiesHtmlBody;
use Illuminate\Foundation\Http\FormRequest;

class StoreCmsPageRequest extends FormRequest
{
    use PurifiesHtmlBody;

    public function authorize(): bool
    {
        return $this->user()?->canManageCms() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->purifyBodyField();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:cms_pages,slug'],
            'nav_label' => ['nullable', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['sometimes', 'boolean'],
            'show_in_nav' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
