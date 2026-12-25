<?php

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Role;
use App\Models\Scan;
use App\Models\User;
use Database\Seeders\DiseaseSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function makeChatUser(string $phone = '+85512345678', string $email = 'sokha.private@example.com'): User
{
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    return User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Private Farmer Name',
        'phone_number' => $phone,
        'email' => $email,
        'password' => 'Kasikor@123',
    ]);
}

beforeEach(function () {
    $this->seed(DiseaseSeeder::class);
});

test('unauthenticated requests to chat endpoints return 401', function () {
    $this->getJson('/api/chat/conversations')->assertUnauthorized();
    $this->postJson('/api/chat/conversations')->assertUnauthorized();
    $this->getJson('/api/chat/conversations/1')->assertUnauthorized();
    $this->postJson('/api/chat/conversations/1/messages', ['message' => 'hi'])->assertUnauthorized();
    $this->deleteJson('/api/chat/conversations/1')->assertUnauthorized();
    $this->deleteJson('/api/chat/conversations')->assertUnauthorized();
});

test('uses fake provider by default and generates title from first user message', function () {
    $user = makeChatUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $convRes = $this->withToken($token)
        ->postJson('/api/chat/conversations')
        ->assertCreated();
    $conversationId = $convRes->json('data.id');

    $longMessage = 'តើខ្ញុំគួរថែទាំដំណាំប៉េងប៉ោះដូចម្តេចនៅពេលមានស្នាមអុជពណ៌ត្នោតលើស្លឹកច្រើន?';

    $msgRes = $this->withToken($token)
        ->postJson("/api/chat/conversations/{$conversationId}/messages", [
            'message' => $longMessage,
        ])
        ->assertCreated()
        ->assertJson([
            'success' => true,
            'data' => [
                'conversation_id' => $conversationId,
                'user_message' => [
                    'role' => 'user',
                    'content' => $longMessage,
                ],
                'assistant_message' => [
                    'role' => 'assistant',
                    'model' => 'fake-gemini',
                ],
            ],
        ]);

    expect(mb_strlen((string) $msgRes->json('data.title')))->toBeLessThanOrEqual(60);

    $this->withToken($token)
        ->getJson("/api/chat/conversations/{$conversationId}")
        ->assertOk()
        ->assertJsonCount(2, 'data.messages')
        ->assertJsonPath('data.messages.0.role', 'user')
        ->assertJsonPath('data.messages.1.role', 'assistant');
});

test('includes scan context without PII, respects history limit, and sends Gemini key in header only', function () {
    config()->set('chat.provider', 'gemini');
    config()->set('chat.gemini.api_key', 'super-secret-gemini-key');
    config()->set('chat.gemini.model', 'gemini-2.5-flash');
    config()->set('chat.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
    config()->set('chat.history_limit', 2);

    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [['text' => 'សូមកាត់ស្លឹកឈឺចោល និងពិគ្រោះមន្ត្រីកសិកម្ម។']],
                    ],
                    'finishReason' => 'STOP',
                ],
            ],
        ], 200),
    ]);

    $user = makeChatUser('+85512999888', 'secret.farmer@example.com');
    $token = $user->createToken('mobile')->plainTextToken;

    $scan = Scan::create([
        'user_id' => $user->id,
        'image_path' => "scans/{$user->id}/abc.jpg",
        'status' => 'ok',
        'top_label_key' => 'Tomato___Bacterial_spot',
        'top_confidence' => 0.88,
        'predictions' => [
            ['label_key' => 'Tomato___Bacterial_spot', 'confidence' => 0.88],
        ],
        'model_version' => 'mnv2-pv-20261223-v1',
        'latency_ms' => 25,
    ]);

    $convId = $this->withToken($token)
        ->postJson('/api/chat/conversations', ['scan_id' => $scan->id])
        ->assertCreated()
        ->json('data.id');

    // Pre-populate 3 older messages so history_limit=2 only sends the latest 2 messages (1 old + 1 new)
    ChatMessage::create(['conversation_id' => $convId, 'role' => 'user', 'sender_type' => 'user', 'content' => 'Old 1', 'message' => 'Old 1']);
    ChatMessage::create(['conversation_id' => $convId, 'role' => 'assistant', 'sender_type' => 'assistant', 'content' => 'Old 2', 'message' => 'Old 2']);
    ChatMessage::create(['conversation_id' => $convId, 'role' => 'user', 'sender_type' => 'user', 'content' => 'Old 3', 'message' => 'Old 3']);

    $this->withToken($token)
        ->postJson("/api/chat/conversations/{$convId}/messages", [
            'message' => 'តើត្រូវធ្វើដូចម្តេច?',
        ])
        ->assertCreated();

    Http::assertSent(function (Request $request): bool {
        $bodyJson = json_encode($request->data()) ?: '';
        $systemText = $request->data()['system_instruction']['parts'][0]['text'] ?? '';
        $contents = $request->data()['contents'] ?? [];

        return $request->hasHeader('x-goog-api-key', 'super-secret-gemini-key')
            && ! str_contains($request->url(), 'super-secret-gemini-key')
            && str_contains($systemText, 'Tomato___Bacterial_spot')
            && str_contains($systemText, '0.88')
            && ! str_contains($bodyJson, 'Private Farmer Name')
            && ! str_contains($bodyJson, 'secret.farmer@example.com')
            && ! str_contains($bodyJson, '+85512999888')
            && count($contents) === 2
            && $contents[0]['parts'][0]['text'] === 'Old 3'
            && $contents[1]['parts'][0]['text'] === 'តើត្រូវធ្វើដូចម្តេច?';
    });
});

test('keeps saved user message and does not save fake assistant reply on provider 429 or 503', function () {
    config()->set('chat.provider', 'gemini');
    config()->set('chat.gemini.api_key', 'test-key');
    config()->set('chat.gemini.model', 'gemini-2.5-flash');
    config()->set('chat.gemini.base_url', 'https://example.test/v1beta');

    $user = makeChatUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $convId = $this->withToken($token)
        ->postJson('/api/chat/conversations')
        ->assertCreated()
        ->json('data.id');

    Http::fake([
        'https://example.test/v1beta/models/gemini-2.5-flash:generateContent' => Http::response(['error' => 'Rate limited'], 429),
    ]);

    $this->withToken($token)
        ->postJson("/api/chat/conversations/{$convId}/messages", ['message' => 'សំណួរទី១'])
        ->assertTooManyRequests()
        ->assertExactJson([
            'success' => false,
            'message' => 'AI រវល់ពេក សូមព្យាយាមម្តងទៀតបន្តិចទៀត',
        ]);

    expect(ChatMessage::where('conversation_id', $convId)->where('role', 'user')->count())->toBe(1)
        ->and(ChatMessage::where('conversation_id', $convId)->where('role', 'assistant')->count())->toBe(0);
});

test('returns 503 on Gemini timeout while preserving user message', function () {
    config()->set('chat.provider', 'gemini');
    config()->set('chat.gemini.api_key', 'test-key');
    config()->set('chat.gemini.model', 'gemini-2.5-flash');
    config()->set('chat.gemini.base_url', 'https://example.test/v1beta');

    Http::fake(fn () => throw new ConnectionException('Timed out'));

    $user = makeChatUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $convId = $this->withToken($token)
        ->postJson('/api/chat/conversations')
        ->assertCreated()
        ->json('data.id');

    $this->withToken($token)
        ->postJson("/api/chat/conversations/{$convId}/messages", ['message' => 'សំណួរ timeout'])
        ->assertStatus(503)
        ->assertJson(['success' => false]);

    expect(ChatMessage::where('conversation_id', $convId)->where('role', 'user')->count())->toBe(1)
        ->and(ChatMessage::where('conversation_id', $convId)->where('role', 'assistant')->count())->toBe(0);
});

test('validates empty and overly long messages', function () {
    config()->set('chat.max_message_chars', 50);

    $user = makeChatUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $convId = $this->withToken($token)
        ->postJson('/api/chat/conversations')
        ->assertCreated()
        ->json('data.id');

    $this->withToken($token)
        ->postJson("/api/chat/conversations/{$convId}/messages", ['message' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);

    $this->withToken($token)
        ->postJson("/api/chat/conversations/{$convId}/messages", ['message' => str_repeat('a', 51)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);
});

test('enforces ownership on scan link, show, send, delete, and cascades message deletion', function () {
    $owner = makeChatUser('+85512111111', 'owner@example.com');
    $other = makeChatUser('+85512222222', 'other@example.com');

    $ownerToken = $owner->createToken('mobile')->plainTextToken;
    $otherToken = $other->createToken('mobile')->plainTextToken;

    $ownerScan = Scan::create([
        'user_id' => $owner->id,
        'image_path' => "scans/{$owner->id}/x.jpg",
        'status' => 'ok',
        'top_label_key' => 'Tomato___healthy',
        'top_confidence' => 0.92,
        'predictions' => [['label_key' => 'Tomato___healthy', 'confidence' => 0.92]],
        'model_version' => 'v1',
        'latency_ms' => 10,
    ]);

    $conv1Id = $this->withToken($ownerToken)->postJson('/api/chat/conversations')->assertCreated()->json('data.id');
    $conv2Id = $this->withToken($ownerToken)->postJson('/api/chat/conversations')->assertCreated()->json('data.id');
    $this->withToken($ownerToken)->postJson("/api/chat/conversations/{$conv1Id}/messages", ['message' => 'hello'])->assertCreated();

    app('auth')->forgetGuards();

    // Other user cannot link owner's scan or access owner's conversations
    $this->withToken($otherToken)->postJson('/api/chat/conversations', ['scan_id' => $ownerScan->id])->assertForbidden();
    $this->withToken($otherToken)->getJson("/api/chat/conversations/{$conv1Id}")->assertForbidden();
    $this->withToken($otherToken)->postJson("/api/chat/conversations/{$conv1Id}/messages", ['message' => 'hack'])->assertForbidden();
    $this->withToken($otherToken)->deleteJson("/api/chat/conversations/{$conv1Id}")->assertForbidden();
    $this->withToken($otherToken)->getJson('/api/chat/conversations/99999')->assertNotFound();

    app('auth')->forgetGuards();

    // Delete single conversation cascades messages
    $this->withToken($ownerToken)->deleteJson("/api/chat/conversations/{$conv1Id}")->assertOk();
    expect(ChatConversation::find($conv1Id))->toBeNull()
        ->and(ChatMessage::where('conversation_id', $conv1Id)->count())->toBe(0);

    // Delete all remaining conversations
    $this->withToken($ownerToken)->deleteJson('/api/chat/conversations')->assertOk();
    expect(ChatConversation::where('user_id', $owner->id)->count())->toBe(0)
        ->and(ChatConversation::find($conv2Id))->toBeNull();
});

test('enforces per-minute throttle and daily user cap', function () {
    config()->set('chat.rate_per_minute', 2);
    config()->set('chat.daily_limit_per_user', 50);

    $user = makeChatUser();
    $token = $user->createToken('mobile')->plainTextToken;
    $convId = $this->withToken($token)->postJson('/api/chat/conversations')->assertCreated()->json('data.id');

    $this->withToken($token)->postJson("/api/chat/conversations/{$convId}/messages", ['message' => 'm1'])->assertCreated();
    $this->withToken($token)->postJson("/api/chat/conversations/{$convId}/messages", ['message' => 'm2'])->assertCreated();
    $this->withToken($token)->postJson("/api/chat/conversations/{$convId}/messages", ['message' => 'm3'])->assertTooManyRequests();

    // Daily cap check with a second user
    config()->set('chat.rate_per_minute', 20);
    config()->set('chat.daily_limit_per_user', 2);

    $user2 = makeChatUser('+85512999000', 'cap@example.com');
    $token2 = $user2->createToken('mobile')->plainTextToken;
    app('auth')->forgetGuards();

    $conv2Id = $this->withToken($token2)->postJson('/api/chat/conversations')->assertCreated()->json('data.id');
    $this->withToken($token2)->postJson("/api/chat/conversations/{$conv2Id}/messages", ['message' => 'd1'])->assertCreated();
    $this->withToken($token2)->postJson("/api/chat/conversations/{$conv2Id}/messages", ['message' => 'd2'])->assertCreated();
    $this->withToken($token2)
        ->postJson("/api/chat/conversations/{$conv2Id}/messages", ['message' => 'd3'])
        ->assertTooManyRequests()
        ->assertExactJson([
            'success' => false,
            'message' => 'AI រវល់ពេក សូមព្យាយាមម្តងទៀតបន្តិចទៀត',
        ]);
});
