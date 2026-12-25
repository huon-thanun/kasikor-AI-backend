<?php

use App\Services\Chat\ChatRateLimitedException;
use App\Services\Chat\ChatUnavailableException;
use App\Services\Chat\GeminiChatProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('gemini provider sends api key in header not url and parses candidate text', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'សូមកាត់ស្លឹកឈឺចោល និងបង្ហូរទឹកឲ្យល្អ។'],
                        ],
                    ],
                    'finishReason' => 'STOP',
                ],
            ],
            'usageMetadata' => [
                'promptTokenCount' => 15,
                'candidatesTokenCount' => 20,
                'totalTokenCount' => 35,
            ],
        ], 200),
    ]);

    $provider = new GeminiChatProvider(
        apiKey: 'secret-gemini-key',
        model: 'gemini-2.5-flash',
        baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
        timeoutSeconds: 30,
        maxOutputTokens: 800,
        retryBackoffMs: 0,
    );

    $reply = $provider->reply(
        messages: [
            ['role' => 'user', 'content' => 'ស្លឹកប៉េងប៉ោះមានស្នាមអុជ'],
            ['role' => 'assistant', 'content' => 'តើស្នាមអុជមានពណ៌អ្វី?'],
            ['role' => 'user', 'content' => 'ពណ៌ត្នោតខ្មៅ'],
        ],
        systemPrompt: 'System instructions here',
    );

    expect($reply->text)->toBe('សូមកាត់ស្លឹកឈឺចោល និងបង្ហូរទឹកឲ្យល្អ។')
        ->and($reply->model)->toBe('gemini-2.5-flash')
        ->and($reply->usage)->toBe([
            'prompt_tokens' => 15,
            'completion_tokens' => 20,
            'total_tokens' => 35,
        ]);

    Http::assertSent(function (Request $request): bool {
        $data = $request->data();

        return $request->hasHeader('x-goog-api-key', 'secret-gemini-key')
            && ! str_contains($request->url(), 'secret-gemini-key')
            && ! str_contains($request->url(), 'key=')
            && $data['system_instruction']['parts'][0]['text'] === 'System instructions here'
            && $data['contents'][0]['role'] === 'user'
            && $data['contents'][1]['role'] === 'model'
            && $data['contents'][2]['role'] === 'user'
            && $data['generationConfig']['maxOutputTokens'] === 800;
    });
});

test('gemini provider maps 429 to ChatRateLimitedException without retrying', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;

        return Http::response(['error' => ['code' => 429, 'message' => 'Quota exceeded']], 429);
    });

    $provider = new GeminiChatProvider('key', 'gemini-2.5-flash', 'https://example.test/v1beta', 30, 800, 0);

    expect(fn () => $provider->reply([['role' => 'user', 'content' => 'hello']], 'sys'))
        ->toThrow(ChatRateLimitedException::class);

    expect($attempts)->toBe(1);
});

test('gemini provider retries once on 5xx and succeeds if second attempt passes', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;
        if ($attempts === 1) {
            return Http::response(['error' => ['code' => 503]], 503);
        }

        return Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'ចម្លើយជោគជ័យ']]], 'finishReason' => 'STOP'],
            ],
        ], 200);
    });

    $provider = new GeminiChatProvider('key', 'gemini-2.5-flash', 'https://example.test/v1beta', 30, 800, 0);
    $reply = $provider->reply([['role' => 'user', 'content' => 'hello']], 'sys');

    expect($attempts)->toBe(2)
        ->and($reply->text)->toBe('ចម្លើយជោគជ័យ');
});

test('gemini provider throws ChatUnavailableException on timeout', function () {
    Http::fake(fn () => throw new ConnectionException('Timed out'));

    $provider = new GeminiChatProvider('key', 'gemini-2.5-flash', 'https://example.test/v1beta', 30, 800, 0);

    expect(fn () => $provider->reply([['role' => 'user', 'content' => 'hello']], 'sys'))
        ->toThrow(ChatUnavailableException::class);
});

test('gemini provider returns friendly khmer fallback on empty candidates or safety block', function () {
    Http::fake([
        'https://example.test/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
            'candidates' => [],
        ], 200),
    ]);

    $provider = new GeminiChatProvider('key', 'gemini-2.5-flash', 'https://example.test/v1beta', 30, 800, 0);
    expect($provider->reply([['role' => 'user', 'content' => 'test']], 'sys')->text)
        ->toBe(GeminiChatProvider::SAFETY_FALLBACK_KM);
});

test('gemini provider returns friendly khmer fallback when finishReason is SAFETY', function () {
    Http::fake([
        'https://example.test/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
            'candidates' => [
                [
                    'finishReason' => 'SAFETY',
                    'content' => ['parts' => []],
                ],
            ],
        ], 200),
    ]);

    $provider = new GeminiChatProvider('key', 'gemini-2.5-flash', 'https://example.test/v1beta', 30, 800, 0);
    expect($provider->reply([['role' => 'user', 'content' => 'test']], 'sys')->text)
        ->toBe(GeminiChatProvider::SAFETY_FALLBACK_KM);
});

test('gemini provider requires model name without hardcoded fallback', function () {
    $provider = new GeminiChatProvider('key', '', 'https://example.test/v1beta', 30, 800, 0);

    expect(fn () => $provider->reply([['role' => 'user', 'content' => 'test']], 'sys'))
        ->toThrow(ChatUnavailableException::class);
});
