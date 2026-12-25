<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Chat Provider
    |--------------------------------------------------------------------------
    |
    | Supported providers: "fake" (deterministic Khmer replies for dev/testing), "gemini".
    |
    */

    'provider' => env('CHAT_PROVIDER', 'fake'),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 30),
    ],

    'history_limit' => (int) env('CHAT_HISTORY_LIMIT', 10),

    'max_message_chars' => (int) env('CHAT_MAX_MESSAGE_CHARS', 1000),

    'rate_per_minute' => (int) env('CHAT_RATE_PER_MINUTE', 10),

    'daily_limit_per_user' => (int) env('CHAT_DAILY_LIMIT_PER_USER', 50),

    'max_output_tokens' => (int) env('CHAT_MAX_OUTPUT_TOKENS', 800),
];
