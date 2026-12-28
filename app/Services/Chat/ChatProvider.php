<?php

namespace App\Services\Chat;

interface ChatProvider
{
    /**
     * Generate an assistant reply from ordered chat messages and a system prompt.
     *
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     *
     * @throws ChatRateLimitedException
     * @throws ChatUnavailableException
     */
    public function reply(array $messages, string $systemPrompt): ChatReply;
}
