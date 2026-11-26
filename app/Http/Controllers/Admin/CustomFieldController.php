<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CustomFieldType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderCustomFieldsRequest;
use App\Http\Requests\Admin\StoreCustomFieldRequest;
use App\Http\Requests\Admin\UpdateCustomFieldRequest;
use App\Models\CustomField;
use App\Services\CustomFieldService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CustomFieldController extends Controller
{
    public function index(CustomFieldService $service): Response
    {
        return Inertia::render('Admin/CustomFields', [
            'fields' => $service->adminPayload(),
            'types' => collect(CustomFieldType::cases())->map(fn (CustomFieldType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
                'requires_options' => $type->requiresOptions(),
            ]),
            'appliesToOptions' => [
                ['value' => 'both', 'label' => 'Teachers & students'],
                ['value' => 'teacher', 'label' => 'Teachers only'],
                ['value' => 'student', 'label' => 'Students only'],
            ],
        ]);
    }

    public function store(StoreCustomFieldRequest $request, CustomFieldService $service): RedirectResponse
    {
        $service->create($request->validated());

        return redirect()
            ->route('admin.custom-fields.index')
            ->with('success', 'Custom field created.');
    }

    public function update(
        UpdateCustomFieldRequest $request,
        CustomField $customField,
        CustomFieldService $service,
    ): RedirectResponse {
        $service->update($customField, $request->validated());

        return redirect()
            ->route('admin.custom-fields.index')
            ->with('success', 'Custom field updated.');
    }

    public function destroy(CustomField $customField, CustomFieldService $service): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $service->delete($customField);

        return redirect()
            ->route('admin.custom-fields.index')
            ->with('success', 'Custom field deleted.');
    }

    public function reorder(ReorderCustomFieldsRequest $request, CustomFieldService $service): RedirectResponse
    {
        $service->reorder($request->validated('order'));

        return back()->with('success', 'Field order saved.');
    }
}
