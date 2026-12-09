<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LearningResource;
use App\Support\PrivateFileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceController extends Controller
{
    public function index(Request $request): JsonResponse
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
                'course' => $resource->course?->only(['id', 'title']),
                'uploader' => $resource->uploader?->only(['id', 'name']),
                'download_url' => URL::temporarySignedRoute(
                    'api.v1.resources.download',
                    now()->addMinutes(30),
                    ['resource' => $resource->id],
                ),
            ])
            ->values();

        return response()->json([
            'resources' => $resources,
        ]);
    }

    public function download(Request $request, LearningResource $resource): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless(PrivateFileStorage::exists($resource->file_path), 404);

        $filename = $resource->original_filename ?: basename((string) $resource->file_path);

        return PrivateFileStorage::download((string) $resource->file_path, $filename);
    }
}
