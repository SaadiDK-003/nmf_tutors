<?php

namespace App\Http\Requests\Admin;

use App\Support\CmsFrontPageDefaults;
use App\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;

class UploadCmsFrontImageRequest extends FormRequest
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
            'image' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.UploadLimits::cmsImageMaxKb()],
            'slot' => [
                'required',
                'string',
                'max:120',
                'regex:/^(heroImage|heroBackground|heroBackgroundMobile|storyImage|founders\.\d+\.photo|teachers\.\d+\.photo|custom_[A-Za-z0-9_]+)$/',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $slug = (string) $this->route('slug');

            if (! CmsFrontPageDefaults::supports($slug)) {
                $validator->errors()->add('slug', 'This page is not editable from the front site.');
            }
        });
    }
}
