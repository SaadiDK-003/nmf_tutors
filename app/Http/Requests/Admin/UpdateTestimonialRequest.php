<?php

namespace App\Http\Requests\Admin;

use App\Support\YouTubeUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageCms() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'detail' => ['nullable', 'string', 'max:160'],
            'quote' => ['nullable', 'string', 'max:500'],
            'youtube_url' => ['required', 'string', 'max:500', 'url'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'youtube_url.url' => 'Enter a valid YouTube link (youtube.com or youtu.be).',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $url = $this->input('youtube_url');
            if (! is_string($url) || $url === '') {
                return;
            }

            if (YouTubeUrl::id($url) === null) {
                $validator->errors()->add(
                    'youtube_url',
                    'Enter a valid YouTube video URL (watch, youtu.be, embed, or shorts).',
                );
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $url = $this->input('youtube_url');
        if (! is_string($url) || trim($url) === '') {
            return;
        }

        $id = YouTubeUrl::id($url);
        if ($id !== null) {
            $this->merge([
                'youtube_url' => 'https://www.youtube.com/watch?v='.$id,
            ]);
        }
    }
}
