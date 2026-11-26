<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLearningResourceRequest;
use App\Http\Requests\Admin\UpdateLearningResourceRequest;
use App\Models\Course;
use App\Models\LearningResource;
use App\Support\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LearningResourceController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();

        $query = LearningResource::query()
            ->with(['course:id,title', 'uploader:id,name'])
            ->orderByDesc('created_at');

        if ($user?->isTeacher()) {
            $query->where('uploaded_by', $user->id);
        }

        $resources = $query->get()->map(fn (LearningResource $resource) => [
            'id' => $resource->id,
            'title' => $resource->title,
            'type' => $resource->type,
            'type_label' => $resource->typeLabel(),
            'description' => $resource->description,
            'course_id' => $resource->course_id,
            'course' => $resource->course,
            'uploader' => $resource->uploader,
            'visibility' => $resource->visibility,
            'visibility_label' => $resource->visibilityLabel(),
            'is_published' => $resource->is_published,
            'original_filename' => $resource->original_filename,
            'download_url' => '/resources/'.$resource->id.'/download',
            'created_at' => $resource->created_at,
        ]);

        $courses = $user?->isTeacher()
            ? $user->taughtCourses()->orderBy('title')->get(['id', 'title'])
            : Course::query()->orderBy('title')->get(['id', 'title']);

        return Inertia::render('Admin/Resources', [
            'resources' => $resources,
            'courses' => $courses,
            'types' => [
                ['value' => 'worksheet', 'label' => 'Worksheet'],
                ['value' => 'notes', 'label' => 'Notes'],
                ['value' => 'reference', 'label' => 'Reference'],
            ],
            'visibilities' => [
                ['value' => 'course', 'label' => 'Students in this course'],
                ['value' => 'teachers', 'label' => 'Only me'],
            ],
            'manageUrl' => $user?->isTeacher() ? '/teacher/resources' : '/admin/resources',
        ]);
    }

    public function store(StoreLearningResourceRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $path = PrivateFileStorage::store($file, 'learning-resources');

        LearningResource::query()->create([
            'uploaded_by' => $request->user()->id,
            'course_id' => $request->input('course_id'),
            'title' => $request->string('title')->toString(),
            'type' => $request->string('type')->toString(),
            'description' => $request->input('description'),
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'visibility' => $request->string('visibility')->toString(),
            'is_published' => $request->boolean('is_published', true),
        ]);

        return redirect($this->indexUrl())->with('success', 'Resource uploaded.');
    }

    public function update(UpdateLearningResourceRequest $request, LearningResource $resource): RedirectResponse
    {
        abort_unless(
            $request->user()->isAdmin() || $resource->uploaded_by === $request->user()->id,
            403,
        );

        $data = [
            'course_id' => $request->input('course_id'),
            'title' => $request->string('title')->toString(),
            'type' => $request->string('type')->toString(),
            'description' => $request->input('description'),
            'visibility' => $request->string('visibility')->toString(),
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->hasFile('file')) {
            PrivateFileStorage::delete($resource->file_path);
            $file = $request->file('file');
            $data['file_path'] = PrivateFileStorage::store($file, 'learning-resources');
            $data['original_filename'] = $file->getClientOriginalName();
        }

        $resource->update($data);

        return redirect($this->indexUrl())->with('success', 'Resource updated.');
    }

    public function destroy(LearningResource $resource): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user?->isAdmin() || $resource->uploaded_by === $user?->id, 403);

        PrivateFileStorage::delete($resource->file_path);

        $resource->delete();

        return redirect($this->indexUrl())->with('success', 'Resource deleted.');
    }

    private function indexUrl(): string
    {
        return auth()->user()?->isTeacher() ? '/teacher/resources' : '/admin/resources';
    }
}
