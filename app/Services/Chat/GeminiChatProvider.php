<?php

namespace App\Services\Chat;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GeminiChatProvider implements ChatProvider
{
    public const SAFETY_FALLBACK_KM = 'សូមអភ័យទោស ខ្ញុំមិនអាចឆ្លើយតបសំណួរនេះបានទេ។ សូមសួរសំណួរផ្សេងទាក់ទងនឹងកសិកម្ម ឬពិគ្រោះមន្ត្រីកសិកម្ម។';

    /**
     * @var list<string>
     */
    private const BLOCKED_FINISH_REASONS = [
        'SAFETY',
        'RECITATION',
        'BLOCKLIST',
        'PROHIBITED_CONTENT',
        'SPII',
    ];

    public function __construct(
        protected ?string $apiKey = null,
        protected ?string $model = null,
        protected ?string $baseUrl = null,
        protected int $timeoutSeconds = 30,
        protected int $maxOutputTokens = 800,
        protected int $retryBackoffMs = 100,
    ) {}

    public function reply(array $messages, string $systemPrompt): ChatReply
    {
        $apiKey = $this->apiKey ?? (is_string(config('chat.gemini.api_key')) ? config('chat.gemini.api_key') : '');
        $model = $this->model ?? (is_string(config('chat.gemini.model')) ? config('chat.gemini.model') : '');
        $baseUrl = $this->baseUrl ?? (is_string(config('chat.gemini.base_url')) ? config('chat.gemini.base_url') : 'https://generativelanguage.googleapis.com/v1beta');

        if (trim($apiKey) === '' || trim($model) === '') {
            throw new ChatUnavailableException('Gemini chat provider is not configured.');
        }

        $model = trim($model);
        $endpoint = rtrim(trim($baseUrl), '/')."/models/{$model}:generateContent";

        $payload = [
            'system_instruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => array_map(
                static fn (array $message): array => [
                    'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                    'parts' => [
                        ['text' => $message['content']],
                    ],
                ],
                $messages
            ),
            'generationConfig' => [
                'maxOutputTokens' => $this->maxOutputTokens > 0
                    ? $this->maxOutputTokens
                    : (int) config('chat.max_output_tokens', 800),
                'temperature' => 0.4,
            ],
        ];

        $response = $this->sendWithRetry($endpoint, trim($apiKey), $payload);

        if ($response->status() === 429) {
            throw new ChatRateLimitedException('Gemini API rate limit exceeded.');
        }

        if (! $response->successful()) {
            throw new ChatUnavailableException('Gemini API returned an error response.');
        }

        return $this->parseResponse($response->json(), $model);
    }

    /**
     * Send request and retry once with short backoff on 5xx responses only.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ChatUnavailableException
     */
    protected function sendWithRetry(string $endpoint, string $apiKey, array $payload): Response
    {
        $timeout = $this->timeoutSeconds > 0
            ? $this->timeoutSeconds
            : (int) config('chat.gemini.timeout', 30);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, $payload);

            if ($response->serverError()) {
                if ($this->retryBackoffMs > 0) {
                    usleep($this->retryBackoffMs * 1000);
                }

                $response = Http::timeout($timeout)
                    ->acceptJson()
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->post($endpoint, $payload);
            }

            return $response;
        } catch (ConnectionException $e) {
            throw new ChatUnavailableException('Gemini API connection timed out or failed.', 0, $e);
        }
    }

    protected function parseResponse(mixed $body, string $model): ChatReply
    {
        if (! is_array($body)) {
            throw new ChatUnavailableException('Gemini API returned an invalid payload.');
        }

        $usage = $this->extractUsage($body['usageMetadata'] ?? null);
        $candidates = $body['candidates'] ?? null;

        if (! is_array($candidates) || $candidates === [] || ! is_array($candidates[0] ?? null)) {
            return new ChatReply(
                text: self::SAFETY_FALLBACK_KM,
                model: $model,
                usage: $usage,
            );
        }

        $firstCandidate = $candidates[0];
        $finishReason = isset($firstCandidate['finishReason']) && is_string($firstCandidate['finishReason'])
            ? strtoupper($firstCandidate['finishReason'])
            : null;

        if ($finishReason !== null && in_array($finishReason, self::BLOCKED_FINISH_REASONS, true)) {
            return new ChatReply(
                text: self::SAFETY_FALLBACK_KM,
                model: $model,
                usage: $usage,
            );
        }

        $parts = is_array($firstCandidate['content'] ?? null)
            && is_array($firstCandidate['content']['parts'] ?? null)
                ? $firstCandidate['content']['parts']
                : [];

        $textChunks = [];
        foreach ($parts as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text']) && trim($part['text']) !== '') {
                $textChunks[] = trim($part['text']);
            }
        }

        if ($textChunks === []) {
            return new ChatReply(
                text: self::SAFETY_FALLBACK_KM,
                model: $model,
                usage: $usage,
            );
        }

        return new ChatReply(
            text: implode("\n", $textChunks),
            model: $model,
            usage: $usage,
        );
    }

    /**
     * @return array<string, int>|null
     */
    protected function extractUsage(mixed $metadata): ?array
    {
        if (! is_array($metadata)) {
            return null;
        }

        $usage = [];
        if (isset($metadata['promptTokenCount']) && is_int($metadata['promptTokenCount'])) {
            $usage['prompt_tokens'] = $metadata['promptTokenCount'];
        }
        if (isset($metadata['candidatesTokenCount']) && is_int($metadata['candidatesTokenCount'])) {
            $usage['completion_tokens'] = $metadata['candidatesTokenCount'];
        }
        if (isset($metadata['totalTokenCount']) && is_int($metadata['totalTokenCount'])) {
            $usage['total_tokens'] = $metadata['totalTokenCount'];
        }

        return $usage !== [] ? $usage : null;
    }
}
