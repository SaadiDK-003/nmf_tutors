<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Controller;
use App\Models\AssistantConversation;
use App\Services\Assistant\AssistantAvailability;
use App\Services\Assistant\PortalAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function store(Request $request, PortalAssistantService $assistant, AssistantAvailability $availability): JsonResponse
    {
        abort_unless($availability->enabledFor($request->user()), 404);

        $user = $request->user();
        $roleContext = $user->isTeacher() ? 'teacher' : 'student';

        $conversation = $assistant->startConversation($user, $roleContext);

        return response()->json([
            'conversation' => [
                'uuid' => $conversation->uuid,
                'role_context' => $conversation->role_context,
            ],
            'guest_token' => null,
            'messages' => [],
        ], 201);
    }

    public function show(Request $request, AssistantConversation $conversation, AssistantAvailability $availability): JsonResponse
    {
        abort_unless($availability->enabledFor($request->user()), 404);
        $this->authorizeConversation($request, $conversation);

        return response()->json([
            'conversation' => [
                'uuid' => $conversation->uuid,
                'role_context' => $conversation->role_context,
            ],
            'messages' => $conversation->messages()
                ->get(['id', 'role', 'content', 'created_at'])
                ->map(fn ($message) => [
                    'id' => $message->id,
                    'role' => $message->role,
                    'content' => $message->content,
                    'created_at' => $message->created_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function destroy(Request $request, AssistantConversation $conversation, PortalAssistantService $assistant, AssistantAvailability $availability): JsonResponse
    {
        abort_unless($availability->enabledFor($request->user()), 404);
        $this->authorizeConversation($request, $conversation);

        $assistant->clearConversation($conversation);

        return response()->json([
            'conversation' => [
                'uuid' => $conversation->uuid,
                'role_context' => $conversation->role_context,
            ],
            'messages' => [],
        ]);
    }

    protected function authorizeConversation(Request $request, AssistantConversation $conversation): void
    {
        abort_unless(
            $conversation->isOwnedBy($request->user(), null),
            403
        );
    }
}
