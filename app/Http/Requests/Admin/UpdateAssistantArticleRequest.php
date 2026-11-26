<?php

namespace App\Http\Requests\Admin;

use App\Enums\AssistantAudience;
use App\Models\AssistantArticle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssistantArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageSettings();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var AssistantArticle $article */
        $article = $this->route('assistantArticle');

        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => [
                'nullable',
                'string',
                'max:180',
                'alpha_dash',
                Rule::unique('assistant_articles', 'slug')->ignore($article->id),
            ],
            'category' => ['required', 'string', 'max:80'],
            'audience' => ['required', Rule::in(AssistantAudience::values())],
            'body' => ['required', 'string', 'max:20000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
