<?php

namespace App\Http\Requests\Admin;

use App\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHomeHeroBannerRequest extends FormRequest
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
            'alt' => ['required', 'string', 'max:255'],
            'desktop_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.UploadLimits::cmsImageMaxKb()],
            'mobile_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.UploadLimits::cmsImageMaxKb()],
        ];
    }
}
