<?php

namespace App\Http\Controllers\Api\Chat;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Chat\CreateConversationRequest;
use App\Http\Requests\Chat\SendMessageRequest;
use App\Http\Resources\ChatConversationResource;
use App\Http\Resources\ChatMessageResource;
use App\Models\ChatConversation;
use App\Models\Scan;
use App\Models\User;
use App\Services\Chat\ChatRateLimitedException;
use App\Services\Chat\ChatService;
use App\Services\Chat\ChatUnavailableException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends ApiController
{
    use AuthorizesRequests;

    public const RATE_LIMITED_KM = 'AI រវល់ពេក សូមព្យាយាមម្តងទៀតបន្តិចទៀត';

    public const UNAVAILABLE_KM = 'ប្រព័ន្ធជជែក AI មិនទាន់ដំណើរការ សូមព្យាយាមម្តងទៀត';

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $conversations = ChatConversation::query()
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->latest('id')
            ->paginate(15);

        return $this->paginated($conversations, ChatConversationResource::class);
    }

    public function store(CreateConversationRequest $request, ChatService $chatService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $scanId = $request->validated('scan_id');
        $scan = null;

        if ($scanId !== null) {
            $scan = Scan::query()->findOrFail((int) $scanId);
            $this->authorize('view', $scan);
        }

        $conversation = $chatService->createConversation($user, $scan);

        return $this->success(new ChatConversationResource($conversation), 'Conversation created.', 201);
    }

    public function show(ChatConversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $conversation->load('messages');

        return $this->success(new ChatConversationResource($conversation));
    }

    public function sendMessage(
        SendMessageRequest $request,
        ChatConversation $conversation,
        ChatService $chatService
    ): JsonResponse {
        $this->authorize('update', $conversation);

        /** @var User $user */
        $user = $request->user();

        try {
            $result = $chatService->sendMessage(
                conversation: $conversation,
                user: $user,
                rawMessage: (string) $request->validated('message'),
            );
        } catch (ChatRateLimitedException) {
            return $this->error(self::RATE_LIMITED_KM, [], 429);
        } catch (ChatUnavailableException) {
            return $this->error(self::UNAVAILABLE_KM, [], 503);
        }

        return $this->success([
            'conversation_id' => $result['conversation']->id,
            'title' => $result['conversation']->title,
            'user_message' => new ChatMessageResource($result['user_message']),
            'assistant_message' => new ChatMessageResource($result['assistant_message']),
        ], 'Reply generated.', 201);
    }

    public function destroy(ChatConversation $conversation, ChatService $chatService): JsonResponse
    {
        $this->authorize('delete', $conversation);

        $chatService->deleteConversation($conversation);

        return $this->success(null, 'Conversation deleted.');
    }

    public function destroyAll(Request $request, ChatService $chatService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $chatService->clearConversations($user);

        return $this->success(null, 'All conversations deleted.');
    }
}
