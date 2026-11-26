<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assistant\StoreAssistantMessageRequest;
use App\Models\AssistantConversation;
use App\Services\Assistant\AssistantAvailability;
use App\Services\Assistant\PortalAssistantService;
use Illuminate\Http\JsonResponse;

class MessageController extends Controller
{
    public function store(
        StoreAssistantMessageRequest $request,
        AssistantConversation $conversation,
        PortalAssistantService $assistant,
        AssistantAvailability $availability,
    ): JsonResponse {
        abort_unless($availability->enabledFor($request->user()), 404);

        abort_unless(
            $conversation->isOwnedBy($request->user(), null),
            403
        );

        $result = $assistant->ask($conversation, $request->validated('message'));

        return response()->json([
            'message' => [
                'id' => $result['message']->id,
                'role' => $result['message']->role,
                'content' => $result['message']->content,
                'created_at' => $result['message']->created_at?->toIso8601String(),
            ],
            'used_fallback' => $result['used_fallback'],
            'articles_used' => $result['articles_used'],
            'follow_ups' => $result['follow_ups'] ?? [],
        ]);
    }
}
