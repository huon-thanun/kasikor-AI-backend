<?php

namespace App\Policies;

use App\Models\ChatConversation;
use App\Models\User;

class ChatConversationPolicy
{
    public function view(User $user, ChatConversation $conversation): bool
    {
        return (int) $user->getKey() === (int) $conversation->user_id;
    }

    public function update(User $user, ChatConversation $conversation): bool
    {
        return (int) $user->getKey() === (int) $conversation->user_id;
    }

    public function delete(User $user, ChatConversation $conversation): bool
    {
        return (int) $user->getKey() === (int) $conversation->user_id;
    }
}
