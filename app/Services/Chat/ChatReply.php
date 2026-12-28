<?php

namespace App\Services\Chat;

readonly class ChatReply
{
    /**
     * @param  array<string, int>|null  $usage
     */
    public function __construct(
        public string $text,
        public string $model,
        public ?array $usage = null,
    ) {}
}
