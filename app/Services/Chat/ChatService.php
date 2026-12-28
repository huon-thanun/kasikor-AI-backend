<?php

namespace App\Services\Chat;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Disease;
use App\Models\Scan;
use App\Models\User;

class ChatService
{
    public function __construct(
        protected ChatProvider $provider,
    ) {}

    public function createConversation(User $user, ?Scan $scan = null): ChatConversation
    {
        return ChatConversation::create([
            'user_id' => $user->id,
            'scan_id' => $scan?->id,
            'status' => 'active',
        ]);
    }

    /**
     * Save the user message, build non-PII context, call the chat provider, and persist the assistant reply.
     *
     * @return array{user_message: ChatMessage, assistant_message: ChatMessage, conversation: ChatConversation}
     *
     * @throws ChatRateLimitedException
     * @throws ChatUnavailableException
     */
    public function sendMessage(ChatConversation $conversation, User $user, string $rawMessage): array
    {
        $dailyLimit = (int) config('chat.daily_limit_per_user', 50);

        $todayUserMessageCount = ChatMessage::query()
            ->where('role', 'user')
            ->where('created_at', '>=', now()->startOfDay())
            ->whereHas('conversation', static fn ($q) => $q->where('user_id', $user->id))
            ->count();

        if ($todayUserMessageCount >= $dailyLimit) {
            throw new ChatRateLimitedException('Daily chat limit reached.');
        }

        $content = trim($rawMessage);

        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'sender_type' => 'user',
            'message_type' => 'text',
            'content' => $content,
            'message' => $content,
        ]);

        if (! is_string($conversation->title) || trim($conversation->title) === '') {
            $conversation->title = mb_substr($content, 0, 60);
            $conversation->save();
        } else {
            $conversation->touch();
        }

        $systemPrompt = $this->buildSystemPrompt($conversation);
        $history = $this->buildHistory($conversation);

        // If provider fails (429 / 503), user message stays saved and no fake assistant reply is stored.
        $reply = $this->provider->reply($history, $systemPrompt);

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'sender_type' => 'assistant',
            'message_type' => 'text',
            'content' => $reply->text,
            'message' => $reply->text,
            'model' => $reply->model,
            'model_name' => $reply->model,
            'model_provider' => (string) config('chat.provider', 'fake'),
            'token_usage' => $reply->usage['total_tokens'] ?? null,
        ]);

        $conversation->touch();

        return [
            'user_message' => $userMessage,
            'assistant_message' => $assistantMessage,
            'conversation' => $conversation,
        ];
    }

    public function deleteConversation(ChatConversation $conversation): void
    {
        $conversation->delete();
    }

    public function clearConversations(User $user): void
    {
        $user->chatConversations()->delete();
    }

    protected function buildSystemPrompt(ChatConversation $conversation): string
    {
        $promptPath = resource_path('prompts/agri_assistant_km.md');
        $basePrompt = is_file($promptPath) && is_readable($promptPath)
            ? trim((string) file_get_contents($promptPath))
            : 'You are Kasikor-AI, a helpful Khmer farming assistant.';

        if ($conversation->scan_id === null) {
            return $basePrompt;
        }

        $scan = $conversation->scan()->first();
        if (! $scan instanceof Scan) {
            return $basePrompt;
        }

        $diseaseName = null;
        if (is_string($scan->top_label_key) && $scan->top_label_key !== '') {
            $disease = Disease::query()->where('label_key', $scan->top_label_key)->first();
            if ($disease !== null) {
                $diseaseName = $disease->is_published && is_string($disease->name_km) && $disease->name_km !== ''
                    ? "{$disease->name_km} ({$disease->name_en})"
                    : $disease->name_en;
            }
        }

        $lines = [
            'Scan Context: (AI estimate only — requires confirmation)',
            '- status: '.$scan->status,
            '- top_label_key: '.($scan->top_label_key ?? 'unknown'),
            '- confidence: '.($scan->top_confidence !== null ? (string) $scan->top_confidence : 'unknown'),
        ];

        if (is_string($diseaseName) && $diseaseName !== '') {
            $lines[] = '- disease_name: '.$diseaseName;
        }

        return $basePrompt."\n\n".implode("\n", $lines);
    }

    /**
     * @return list<array{role: 'user'|'assistant', content: string}>
     */
    protected function buildHistory(ChatConversation $conversation): array
    {
        $limit = max(1, (int) config('chat.history_limit', 10));

        $recentMessages = ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $history = [];
        foreach ($recentMessages as $msg) {
            $role = $msg->role === 'assistant' ? 'assistant' : 'user';
            $text = is_string($msg->content) && $msg->content !== ''
                ? $msg->content
                : (is_string($msg->message) ? $msg->message : '');

            if ($text === '') {
                continue;
            }

            $history[] = [
                'role' => $role,
                'content' => $text,
            ];
        }

        return $history;
    }
}
