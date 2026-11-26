<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\PurifiesHtmlBody;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlogPostRequest extends FormRequest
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
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:blog_posts,slug'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
