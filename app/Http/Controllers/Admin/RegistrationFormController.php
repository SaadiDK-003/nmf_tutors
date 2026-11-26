<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomField;
use App\Models\RegistrationFormField;
use App\Services\RegistrationFormService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationFormController extends Controller
{
    public function edit(Request $request, RegistrationFormService $forms): Response
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $role = $request->string('role')->toString() ?: 'teacher';
        if (! in_array($role, ['teacher', 'student'], true)) {
            $role = 'teacher';
        }

        $forms->ensureDefaults();

        $attachedCustomIds = RegistrationFormField::query()
            ->forRole($role)
            ->where('source', 'custom')
            ->pluck('custom_field_id')
            ->filter()
            ->all();

        $availableCustomFields = CustomField::query()
            ->active()
            ->forRole($role)
            ->ordered()
            ->whereNotIn('id', $attachedCustomIds)
            ->get()
            ->map(fn (CustomField $field) => $field->toAdminArray())
            ->values()
            ->all();

        return Inertia::render('Admin/RegistrationForms', [
            'role' => $role,
            'fields' => $forms->adminPayload($role),
            'availableCustomFields' => $availableCustomFields,
        ]);
    }

    public function update(Request $request, RegistrationFormField $registrationFormField): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'label_override' => ['nullable', 'string', 'max:255'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_required' => ['sometimes', 'boolean'],
        ]);

        $isVisible = $request->boolean('is_visible');
        $isRequired = $request->boolean('is_required');

        if ($registrationFormField->isLockedSystemField()) {
            $isVisible = true;
            $isRequired = true;
        }

        $registrationFormField->update([
            'label_override' => $data['label_override'] ?? null,
            'is_visible' => $isVisible,
            'is_required' => $isRequired,
        ]);

        return back()->with('success', 'Registration field updated.');
    }

    public function destroy(Request $request, RegistrationFormField $registrationFormField): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);
        abort_if($registrationFormField->source === 'system', 403);

        $registrationFormField->delete();

        return back()->with('success', 'Field removed from registration form.');
    }

    public function reorder(Request $request, RegistrationFormService $forms): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'role' => ['required', Rule::in(['teacher', 'student'])],
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:registration_form_fields,id'],
        ]);

        $forms->reorder($data['role'], $data['order']);

        return back()->with('success', 'Form field order saved.');
    }

    public function attach(Request $request, RegistrationFormService $forms): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'role' => ['required', Rule::in(['teacher', 'student'])],
            'custom_field_id' => ['required', 'exists:custom_fields,id'],
            'is_required' => ['sometimes', 'boolean'],
        ]);

        $customField = CustomField::query()->findOrFail($data['custom_field_id']);
        $forms->attachCustomField($data['role'], $customField, $request->boolean('is_required'));

        return back()->with('success', 'Dynamic field added to the registration form.');
    }
}
