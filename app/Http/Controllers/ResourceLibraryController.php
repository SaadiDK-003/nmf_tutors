<?php

namespace App\Http\Controllers;

use App\Models\LearningResource;
use App\Support\PrivateFileStorage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceLibraryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $resources = LearningResource::query()
            ->published()
            ->visibleTo($user)
            ->with(['course:id,title', 'uploader:id,name'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (LearningResource $resource) => [
                'id' => $resource->id,
                'title' => $resource->title,
                'type' => $resource->type,
                'type_label' => $resource->typeLabel(),
                'description' => $resource->description,
                'original_filename' => $resource->original_filename,
                'course' => $resource->course,
                'uploader' => $resource->uploader,
                'download_url' => route('resources.download', $resource),
            ]);

        return Inertia::render('Resources/Index', [
            'resources' => $resources,
        ]);
    }

    public function download(Request $request, LearningResource $resource): StreamedResponse
    {
        abort_unless($resource->isVisibleTo($request->user()), 403);
        abort_unless(PrivateFileStorage::exists($resource->file_path), 404);

        $filename = $resource->original_filename ?: basename((string) $resource->file_path);

        return PrivateFileStorage::download((string) $resource->file_path, $filename);
    }
}
