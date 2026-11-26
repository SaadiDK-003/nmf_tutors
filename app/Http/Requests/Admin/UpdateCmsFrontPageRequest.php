<?php

namespace App\Http\Requests\Admin;

use App\Support\CmsFrontPageDefaults;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCmsFrontPageRequest extends FormRequest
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
        $slug = (string) $this->route('slug');
        $layout = CmsFrontPageDefaults::layoutFor($slug);

        $fontFamilies = ['Fraunces', 'DM Sans', 'Georgia', 'System', 'ui-sans-serif', 'system-ui'];
        $fontSizes = [
            '0.875rem', '1rem', '1.125rem', '1.25rem', '1.5rem',
            '1.875rem', '2rem', '2.25rem', '3rem', '3.5rem', '4rem',
        ];

        $textAligns = ['left', 'center', 'right'];

        $textNode = function (string $prefix) use ($fontFamilies, $fontSizes, $textAligns): array {
            return [
                $prefix => ['required', 'array'],
                "{$prefix}.text" => ['required', 'string', 'max:5000'],
                "{$prefix}.style" => ['required', 'array'],
                "{$prefix}.style.fontSize" => ['required', 'string', Rule::in($fontSizes)],
                "{$prefix}.style.fontFamily" => ['required', 'string', Rule::in($fontFamilies)],
                "{$prefix}.style.color" => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                "{$prefix}.style.textAlign" => ['required', 'string', Rule::in($textAligns)],
            ];
        };

        $imageNode = function (string $prefix): array {
            return [
                $prefix => ['required', 'array'],
                "{$prefix}.src" => ['nullable', 'string', 'max:2048'],
                "{$prefix}.alt" => ['required', 'string', 'max:255'],
            ];
        };

        $itemList = function (string $prefix, int $min, int $max) use ($textNode): array {
            return [
                $prefix => ['required', 'array', 'min:'.$min, 'max:'.$max],
                ...$textNode("{$prefix}.*.title"),
                ...$textNode("{$prefix}.*.body"),
            ];
        };

        $customSections = [
            'content_blocks.customSections' => ['present', 'array', 'max:30'],
            'content_blocks.customSections.*.id' => ['required', 'string', 'max:64'],
            'content_blocks.customSections.*.type' => ['required', 'string', Rule::in(['columns'])],
            'content_blocks.customSections.*.insertAfter' => ['required', 'string', 'max:64'],
            'content_blocks.customSections.*.columns' => ['required', 'integer', 'min:1', 'max:3'],
            'content_blocks.customSections.*.cells' => ['required', 'array', 'min:1', 'max:3'],
            'content_blocks.customSections.*.cells.*.id' => ['required', 'string', 'max:64'],
            'content_blocks.customSections.*.cells.*.elements' => ['present', 'array', 'max:20'],
            'content_blocks.customSections.*.cells.*.elements.*.id' => ['required', 'string', 'max:64'],
            'content_blocks.customSections.*.cells.*.elements.*.type' => [
                'required',
                'string',
                Rule::in(['heading', 'paragraph', 'image']),
            ],
            'content_blocks.customSections.*.cells.*.elements.*.text' => ['nullable', 'string', 'max:5000'],
            'content_blocks.customSections.*.cells.*.elements.*.style' => ['nullable', 'array'],
            'content_blocks.customSections.*.cells.*.elements.*.style.fontSize' => [
                'nullable',
                'string',
                Rule::in($fontSizes),
            ],
            'content_blocks.customSections.*.cells.*.elements.*.style.fontFamily' => [
                'nullable',
                'string',
                Rule::in($fontFamilies),
            ],
            'content_blocks.customSections.*.cells.*.elements.*.style.color' => [
                'nullable',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
            'content_blocks.customSections.*.cells.*.elements.*.style.textAlign' => [
                'nullable',
                'string',
                Rule::in($textAligns),
            ],
            'content_blocks.customSections.*.cells.*.elements.*.src' => ['nullable', 'string', 'max:2048'],
            'content_blocks.customSections.*.cells.*.elements.*.alt' => ['nullable', 'string', 'max:255'],
        ];

        $base = [
            'content_blocks' => ['required', 'array'],
            'content_blocks.layout' => ['required', 'string', Rule::in([$layout])],
            'content_blocks.version' => ['required', 'integer'],
            ...$textNode('content_blocks.heroTitle'),
            ...$textNode('content_blocks.heroLead'),
            ...$customSections,
        ];

        return match ($layout) {
            'home' => [
                ...$base,
                ...$textNode('content_blocks.heroIntro'),
                ...$textNode('content_blocks.heroPrimaryCta'),
                ...$textNode('content_blocks.heroSecondaryCta'),
                ...$imageNode('content_blocks.heroBackground'),
                ...$imageNode('content_blocks.heroBackgroundMobile'),
                ...$textNode('content_blocks.programmesHeading'),
                ...$textNode('content_blocks.programmesLead'),
                ...$itemList('content_blocks.programmes', 1, 12),
                ...$textNode('content_blocks.whyHeading'),
                ...$textNode('content_blocks.whyLead'),
                ...$itemList('content_blocks.whyChoose', 1, 12),
                ...$textNode('content_blocks.missionVisionHeading'),
                ...$textNode('content_blocks.missionTitle'),
                ...$textNode('content_blocks.missionBody'),
                ...$textNode('content_blocks.visionTitle'),
                ...$textNode('content_blocks.visionBody'),
                ...$textNode('content_blocks.foundersHeading'),
                ...$textNode('content_blocks.foundersLead'),
                'content_blocks.founders' => ['required', 'array', 'min:1', 'max:8'],
                ...$textNode('content_blocks.founders.*.name'),
                ...$textNode('content_blocks.founders.*.role'),
                ...$textNode('content_blocks.founders.*.qualifications'),
                ...$textNode('content_blocks.founders.*.experience'),
                ...$textNode('content_blocks.founders.*.intro'),
                ...$imageNode('content_blocks.founders.*.photo'),
                ...$textNode('content_blocks.teachersHeading'),
                ...$textNode('content_blocks.teachersLead'),
                'content_blocks.teachers' => ['required', 'array', 'min:1', 'max:48'],
                ...$textNode('content_blocks.teachers.*.name'),
                ...$textNode('content_blocks.teachers.*.qualifications'),
                ...$textNode('content_blocks.teachers.*.subjects'),
                ...$textNode('content_blocks.teachers.*.experience'),
                ...$imageNode('content_blocks.teachers.*.photo'),
                ...$textNode('content_blocks.testimonialsHeading'),
                ...$textNode('content_blocks.testimonialsLead'),
                ...$textNode('content_blocks.finalHeading'),
                ...$textNode('content_blocks.finalLead'),
                ...$textNode('content_blocks.finalStudentCta'),
                ...$textNode('content_blocks.finalTeacherCta'),
            ],
            'about' => [
                ...$base,
                ...$imageNode('content_blocks.heroImage'),
                ...$textNode('content_blocks.storyHeading'),
                ...$textNode('content_blocks.storyBody'),
                ...$imageNode('content_blocks.storyImage'),
                ...$textNode('content_blocks.pillarsHeading'),
                ...$itemList('content_blocks.pillars', 1, 12),
            ],
            'curriculum' => [
                ...$base,
                ...$textNode('content_blocks.introHeading'),
                ...$textNode('content_blocks.introBody'),
                ...$textNode('content_blocks.subjectsHeading'),
                ...$itemList('content_blocks.subjects', 1, 12),
                ...$textNode('content_blocks.levelsHeading'),
                ...$itemList('content_blocks.levels', 1, 12),
            ],
            'steps' => [
                ...$base,
                ...$textNode('content_blocks.stepsHeading'),
                ...$itemList('content_blocks.steps', 1, 12),
                ...$textNode('content_blocks.closingHeading'),
                ...$textNode('content_blocks.closingBody'),
            ],
            'policies' => [
                ...$base,
                ...$textNode('content_blocks.sectionsHeading'),
                ...$itemList('content_blocks.sections', 1, 12),
            ],
            'privacy' => [
                ...$base,
                ...$textNode('content_blocks.introHeading'),
                ...$textNode('content_blocks.introBody'),
                ...$textNode('content_blocks.practicesHeading'),
                ...$itemList('content_blocks.practices', 1, 12),
                ...$textNode('content_blocks.contactNote'),
            ],
            'terms' => [
                ...$base,
                ...$textNode('content_blocks.introBody'),
                ...$textNode('content_blocks.clausesHeading'),
                ...$itemList('content_blocks.clauses', 1, 12),
            ],
            default => $base,
        };
    }

    protected function prepareForValidation(): void
    {
        $blocks = $this->input('content_blocks');

        if (! is_array($blocks)) {
            return;
        }

        if (! array_key_exists('customSections', $blocks)) {
            $blocks['customSections'] = [];
        }

        $this->merge([
            'content_blocks' => $this->ensureTextAlignDefaults($blocks),
        ]);
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    protected function ensureTextAlignDefaults(array $value): array
    {
        foreach ($value as $key => $child) {
            if (! is_array($child)) {
                continue;
            }

            if (
                $key === 'style'
                && array_key_exists('fontSize', $child)
                && ! array_key_exists('textAlign', $child)
            ) {
                $child['textAlign'] = 'left';
            }

            $value[$key] = $this->ensureTextAlignDefaults($child);
        }

        return $value;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $slug = (string) $this->route('slug');

            if (! CmsFrontPageDefaults::supports($slug)) {
                $validator->errors()->add('slug', 'This page is not editable from the front site.');
            }

            $sections = $this->input('content_blocks.customSections', []);

            if (! is_array($sections)) {
                return;
            }

            foreach ($sections as $sectionIndex => $section) {
                if (! is_array($section)) {
                    continue;
                }

                $columns = (int) ($section['columns'] ?? 0);
                $cells = $section['cells'] ?? null;

                if (! is_array($cells) || count($cells) !== $columns) {
                    $validator->errors()->add(
                        "content_blocks.customSections.{$sectionIndex}.cells",
                        'Each section must have exactly as many cells as columns.',
                    );
                }

                foreach (is_array($cells) ? $cells : [] as $cellIndex => $cell) {
                    foreach ($cell['elements'] ?? [] as $elementIndex => $element) {
                        if (! is_array($element)) {
                            continue;
                        }

                        $prefix = "content_blocks.customSections.{$sectionIndex}.cells.{$cellIndex}.elements.{$elementIndex}";
                        $type = $element['type'] ?? null;

                        if (in_array($type, ['heading', 'paragraph'], true)) {
                            if (! is_string($element['text'] ?? null)) {
                                $validator->errors()->add("{$prefix}.text", 'Text is required for this block.');
                            }
                            if (! is_array($element['style'] ?? null)) {
                                $validator->errors()->add("{$prefix}.style", 'Style is required for this block.');
                            }
                        }

                        if ($type === 'image' && ! is_string($element['alt'] ?? null)) {
                            $validator->errors()->add("{$prefix}.alt", 'Alt text is required for images.');
                        }
                    }
                }
            }
        });
    }
}
