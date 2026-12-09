<?php

namespace App\Services\Assistant;

use App\Models\AssistantArticle;
use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PortalAssistantService
{
    public const FALLBACK_MESSAGE = "I couldn't find enough information to answer that accurately. Please contact our support team for further assistance.";

    /**
     * @var array<string, list<string>>
     */
    protected const STUDENT_FOLLOW_UPS = [
        'classes' => [
            'How do I open my timetable?',
            'How do I request a makeup class?',
            'Where do I find my assignments?',
        ],
        'assignments' => [
            'How do I open my timetable?',
            'Where do I find my progress?',
            'Where do I find learning resources?',
        ],
        'learning' => [
            'Where do I find my assignments?',
            'How do I open my timetable?',
            'How do I join my live class?',
        ],
        'account' => [
            'How do I join my live class?',
            'How do I open my timetable?',
            'Where do I find my assignments?',
        ],
        'getting-started' => [
            'How do I join my live class?',
            'How do I open my timetable?',
            'Where do I find my assignments?',
        ],
        'resources' => [
            'Where do I find my assignments?',
            'Where do I find my progress?',
            'How do I open my timetable?',
        ],
    ];

    /**
     * @var array<string, list<string>>
     */
    protected const TEACHER_FOLLOW_UPS = [
        'classes' => [
            'How do I manage my availability?',
            'How do I mark student attendance?',
            'How do I open a support ticket?',
        ],
        'teaching' => [
            'How do I open my timetable?',
            'How do I mark student attendance?',
            'How do I manage assignments?',
        ],
        'assignments' => [
            'How do I open my timetable?',
            'How do I manage my availability?',
            'How do I open a support ticket?',
        ],
        'support' => [
            'How do I open my timetable?',
            'How do I manage my availability?',
            'How do I mark student attendance?',
        ],
        'getting-started' => [
            'How do I open my timetable?',
            'How do I manage my availability?',
            'How do I open a support ticket?',
        ],
        'resources' => [
            'How do I open my timetable?',
            'How do I manage assignments?',
            'How do I open a support ticket?',
        ],
    ];

    public function __construct(
        protected AiProvider $ai,
        protected KnowledgeRetriever $retriever,
    ) {}

    public function startConversation(?User $user, string $roleContext, ?string $guestToken = null): AssistantConversation
    {
        return AssistantConversation::query()->create([
            'user_id' => $user?->id,
            'guest_token' => $user ? null : ($guestToken ?: Str::random(40)),
            'role_context' => $roleContext,
        ]);
    }

    /**
     * @return array{reply: string, message: AssistantMessage, used_fallback: bool, articles_used: int, follow_ups: list<string>}
     */
    public function ask(AssistantConversation $conversation, string $question): array
    {
        $question = trim($question);

        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $question,
        ]);

        if ($chitchat = $this->chitchatReply($question)) {
            $assistantMessage = $this->storeAssistantReply($conversation, $chitchat);

            return [
                'reply' => $chitchat,
                'message' => $assistantMessage,
                'used_fallback' => false,
                'articles_used' => 0,
                'follow_ups' => [],
            ];
        }

        $articles = $this->retriever->retrieve($question, $conversation->role_context);
        $context = $this->retriever->formatContext($articles);

        $usedFallback = false;
        $reply = self::FALLBACK_MESSAGE;

        if ($context === '') {
            $usedFallback = true;
        } else {
            try {
                $history = $conversation->messages()
                    ->where('id', '!=', $userMessage->id)
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get()
                    ->reverse()
                    ->map(fn (AssistantMessage $message): array => [
                        'role' => $message->role === 'assistant' ? 'assistant' : 'user',
                        'content' => $message->content,
                    ])
                    ->values()
                    ->all();

                $history[] = [
                    'role' => 'user',
                    'content' => $question,
                ];

                $generated = $this->ai->generate(
                    $this->systemPrompt($conversation->role_context, $context),
                    $history
                );

                if ($this->looksLikeInsufficientKnowledge($generated)) {
                    $usedFallback = true;
                    $reply = self::FALLBACK_MESSAGE;
                } else {
                    $reply = $generated;
                }
            } catch (Throwable $exception) {
                report($exception);
                $reply = $this->knowledgeBasedReply($articles);
                $usedFallback = $reply === self::FALLBACK_MESSAGE;
            }
        }

        $assistantMessage = $this->storeAssistantReply($conversation, $reply);

        return [
            'reply' => $reply,
            'message' => $assistantMessage,
            'used_fallback' => $usedFallback,
            'articles_used' => $articles->count(),
            'follow_ups' => $this->followUpsFor(
                $conversation->role_context,
                $articles,
                $question,
                $usedFallback,
            ),
        ];
    }

    public function clearConversation(AssistantConversation $conversation): void
    {
        $conversation->messages()->delete();
        $conversation->touch();
    }

    protected function storeAssistantReply(AssistantConversation $conversation, string $reply): AssistantMessage
    {
        return DB::transaction(function () use ($conversation, $reply): AssistantMessage {
            $message = $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $reply,
            ]);

            $conversation->touch();

            return $message;
        });
    }

    protected function chitchatReply(string $question): ?string
    {
        $normalized = Str::lower(trim($question));
        $normalized = trim(preg_replace('/[!?.]+$/u', '', $normalized) ?? $normalized);

        return match (true) {
            in_array($normalized, ['hi', 'hello', 'hey', 'hiya', 'good morning', 'good afternoon', 'good evening'], true) => 'Hi! I can help with portal how-tos — joining classes, timetable, assignments, and more. What do you need?',
            in_array($normalized, ['thanks', 'thank you', 'thankyou', 'thx', 'ty', 'thanks a lot'], true) => "You're welcome. Ask anytime if you need more help with the portal.",
            in_array($normalized, ['ok', 'okay', 'cool', 'great', 'perfect', 'nice', 'got it', 'understood', 'alright'], true) => 'Glad that helped. Anything else about the portal?',
            in_array($normalized, ['bye', 'goodbye', 'see you', 'see ya'], true) => 'Goodbye! Open me again whenever you need portal help.',
            default => null,
        };
    }

    /**
     * @param  Collection<int, AssistantArticle>  $articles
     * @return list<string>
     */
    protected function followUpsFor(
        string $roleContext,
        Collection $articles,
        string $question,
        bool $usedFallback,
    ): array {
        if ($usedFallback || $articles->isEmpty()) {
            return [];
        }

        $map = $roleContext === 'teacher' ? self::TEACHER_FOLLOW_UPS : self::STUDENT_FOLLOW_UPS;
        $category = (string) ($articles->first()?->category ?? '');
        $candidates = $map[$category] ?? ($roleContext === 'teacher'
            ? self::TEACHER_FOLLOW_UPS['getting-started']
            : self::STUDENT_FOLLOW_UPS['getting-started']);

        $normalizedQuestion = Str::lower(trim($question));

        return collect($candidates)
            ->reject(fn (string $item): bool => Str::lower($item) === $normalizedQuestion)
            ->take(3)
            ->values()
            ->all();
    }

    protected function systemPrompt(string $roleContext, string $context): string
    {
        $roleLabel = match ($roleContext) {
            'student' => 'a signed-in student',
            'teacher' => 'a signed-in teacher',
            default => 'a guest visitor',
        };

        $navMap = match ($roleContext) {
            'student' => <<<'NAV'
Exact student sidebar labels (use these names only):
- Dashboard
- Learning → Timetable, Assignments, Progress, Resources
- Alerts
Never say "Schedule" as a sidebar page. The student class calendar is Learning → Timetable.
To join a live class: Dashboard → Live classes → Join Meet, or Learning → Timetable → open the class → Join Meet.
To request makeup: Learning → Timetable → open a missed class → Request makeup.
NAV,
            'teacher' => <<<'NAV'
Exact teacher sidebar labels (use these names only):
- Dashboard
- Teaching → Timetable, Availability, Assignments, Progress, Resources, Library
- Support
- Alerts
To join a class: Teaching → Timetable → open the session → Join Meet when the join window is open.
Attendance is automatic from portal Join Meet clicks. After class ends, students who never joined are marked missed. Teachers can add lesson notes in Teaching → Progress; only admins can change attendance marks.
To set availability: Teaching → Availability.
To open a ticket: Support.
NAV,
            default => <<<'NAV'
Guests use the public website navigation (Home, About, Contact, registration links) and Login.
Do not invent signed-in portal menus for guests.
NAV,
        };

        return <<<PROMPT
You are the NMF Tutors Portal Assistant. You help {$roleLabel} understand how to use the NMF Tutors teaching portal.

Rules:
- Answer only using the documentation context below and the exact navigation map.
- If the documentation does not contain enough information, reply exactly with: I couldn't find enough information to answer that accurately. Please contact our support team for further assistance.
- Do not invent features, pages, menu labels, policies, prices, or contact details.
- Copy menu labels exactly as written in the navigation map (for example Timetable, not Schedule).
- Do not ask for or use passwords, tokens, payment details, or private student/teacher records.
- Keep answers clear, concise, and step-by-step when helpful.
- Prefer portal navigation guidance over general tutoring advice.
- Do not use markdown. Write plain text only (no **, *, #, or backticks). Put UI labels in "quotes" when emphasis is needed.

{$navMap}

Documentation context:
{$context}
PROMPT;
    }

    protected function looksLikeInsufficientKnowledge(string $reply): bool
    {
        $normalized = Str::lower(trim($reply));

        return str_contains($normalized, "couldn't find enough information")
            || str_contains($normalized, 'could not find enough information')
            || str_contains($normalized, 'do not have enough information')
            || str_contains($normalized, "don't have enough information");
    }

    /**
     * @param  Collection<int, AssistantArticle>  $articles
     */
    protected function knowledgeBasedReply(Collection $articles): string
    {
        if ($articles->isEmpty()) {
            return self::FALLBACK_MESSAGE;
        }

        $top = $articles->take(2)->map(function (AssistantArticle $article): string {
            $body = trim(preg_replace("/\n{3,}/", "\n\n", strip_tags($article->body)) ?? '');

            return "**{$article->title}**\n".Str::limit($body, 700, '…');
        })->implode("\n\n");

        return "Based on the portal documentation:\n\n{$top}";
    }
}
