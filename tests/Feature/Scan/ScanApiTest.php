<?php

use App\Models\Disease;
use App\Models\Role;
use App\Models\Scan;
use App\Models\User;
use App\Services\Ai\ScanDecision;
use Database\Seeders\DiseaseSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function makeScanUser(string $phone = '+85512345678'): User
{
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    return User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Farmer '.$phone,
        'phone_number' => $phone,
        'password' => 'Kasikor@123',
    ]);
}

beforeEach(function () {
    Storage::fake('local');
    $this->seed(DiseaseSeeder::class);
});

test('disease seeder is idempotent and creates 19 rows from classes.json', function () {
    expect(Disease::whereNotNull('label_key')->count())->toBe(19);

    $this->seed(DiseaseSeeder::class);

    expect(Disease::whereNotNull('label_key')->count())->toBe(19);

    $healthy = Disease::where('label_key', 'Tomato___healthy')->firstOrFail();
    expect($healthy->crop_key)->toBe('Tomato')
        ->and($healthy->is_healthy)->toBeTrue()
        ->and($healthy->is_published)->toBeFalse()
        ->and($healthy->name_km)->toBeNull()
        ->and($healthy->care_guide_km)->toBeNull();
});

test('unauthenticated requests to scan endpoints return 401', function () {
    $this->getJson('/api/scans')->assertUnauthorized();
    $this->postJson('/api/scans')->assertUnauthorized();
    $this->getJson('/api/scans/1')->assertUnauthorized();
    $this->get('/api/scans/1/image')->assertUnauthorized();
    $this->postJson('/api/scans/1/feedback', ['correct' => true])->assertUnauthorized();
    $this->deleteJson('/api/scans/1')->assertUnauthorized();
    $this->deleteJson('/api/scans')->assertUnauthorized();
});

test('uploads image to private disk, calls HttpPredictor with X-Api-Key, saves scan, and returns top3', function () {
    config()->set('ai.predictor', 'http');
    config()->set('ai.predictor_url', 'http://127.0.0.1:8001/predict');
    config()->set('ai.predictor_api_key', 'test-api-key');

    Http::fake([
        'http://127.0.0.1:8001/predict' => Http::response([
            'model_version' => 'mnv2-pv-20261223-v1',
            'predictions' => [
                ['label_key' => 'Tomato___Bacterial_spot', 'confidence' => 0.91],
                ['label_key' => 'Tomato___Septoria_leaf_spot', 'confidence' => 0.06],
                ['label_key' => 'Tomato___Early_blight', 'confidence' => 0.02],
            ],
            'latency_ms' => 30,
        ], 200),
    ]);

    $user = makeScanUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $response = $this->withToken($token)
        ->post('/api/scans', [
            'image' => UploadedFile::fake()->image('client_secret_name.jpg', 300, 300),
        ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'ok',
                'message_km' => null,
                'model_version' => 'mnv2-pv-20261223-v1',
                'latency_ms' => 30,
                'diagnosis' => [
                    'label_key' => 'Tomato___Bacterial_spot',
                    'confidence' => 0.91,
                ],
            ],
        ])
        ->assertJsonCount(3, 'data.predictions');

    $scan = Scan::firstOrFail();
    expect($scan->image_path)->toStartWith("scans/{$user->id}/")
        ->and($scan->image_path)->not->toContain('client_secret_name');
    Storage::disk('local')->assertExists($scan->image_path);

    Http::assertSent(function (Request $request): bool {
        return $request->hasHeader('X-Api-Key', 'test-api-key')
            && $request->isMultipart()
            && str_contains($request->body(), 'name="image"');
    });

    // Owner can stream the private image
    $this->withToken($token)
        ->get("/api/scans/{$scan->id}/image")
        ->assertOk();
});

test('returns low_confidence with null diagnosis when below threshold or mixed crops', function () {
    config()->set('ai.predictor', 'http');
    config()->set('ai.predictor_url', 'http://127.0.0.1:8001/predict');
    config()->set('ai.predictor_api_key', 'test-key');

    $user = makeScanUser();
    $token = $user->createToken('mobile')->plainTextToken;

    // Case 1: below threshold (0.54)
    Http::fake([
        'http://127.0.0.1:8001/predict' => Http::response([
            'model_version' => 'mnv2-pv-20261223-v1',
            'predictions' => [
                ['label_key' => 'Tomato___Bacterial_spot', 'confidence' => 0.54],
                ['label_key' => 'Tomato___Septoria_leaf_spot', 'confidence' => 0.30],
                ['label_key' => 'Tomato___Early_blight', 'confidence' => 0.10],
            ],
            'latency_ms' => 25,
        ], 200),
    ]);

    $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('blur.jpg')], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'low_confidence',
                'message_km' => ScanDecision::LOW_CONFIDENCE_MESSAGE_KM,
                'diagnosis' => null,
            ],
        ]);

    // Case 2: mixed crops (corn/potato/tomato with 0.45)
    Http::fake([
        'http://127.0.0.1:8001/predict' => Http::response([
            'model_version' => 'mnv2-pv-20261223-v1',
            'predictions' => [
                ['label_key' => 'Corn_(maize)___Common_rust_', 'confidence' => 0.45],
                ['label_key' => 'Potato___Early_blight', 'confidence' => 0.30],
                ['label_key' => 'Tomato___Late_blight', 'confidence' => 0.20],
            ],
            'latency_ms' => 22,
        ], 200),
    ]);

    $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('mixed.jpg')], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJson([
            'success' => true,
            'data' => [
                'status' => 'low_confidence',
                'diagnosis' => null,
            ],
        ]);
});

test('handles healthy label and unknown label_key without crashing', function () {
    config()->set('ai.predictor', 'http');
    config()->set('ai.predictor_url', 'http://127.0.0.1:8001/predict');
    config()->set('ai.predictor_api_key', 'test-key');

    Http::fake([
        'http://127.0.0.1:8001/predict' => Http::response([
            'model_version' => 'mnv2-pv-20261223-v1',
            'predictions' => [
                ['label_key' => 'Tomato___healthy', 'confidence' => 0.94],
                ['label_key' => 'Tomato___Unknown_Future_Class', 'confidence' => 0.04],
            ],
            'latency_ms' => 18,
        ], 200),
    ]);

    $user = makeScanUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('healthy.jpg')], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.diagnosis.disease.is_healthy', true)
        ->assertJsonPath('data.predictions.1.label_key', 'Tomato___Unknown_Future_Class')
        ->assertJsonPath('data.predictions.1.disease', null);
});

test('validates missing file, non-image, wrong mime, and oversized upload', function () {
    $user = makeScanUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/scans', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['image']);

    $this->withToken($token)
        ->post('/api/scans', [
            'image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['image']);

    $this->withToken($token)
        ->post('/api/scans', [
            'image' => UploadedFile::fake()->create('doc.gif', 100, 'image/gif'),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['image']);

    $this->withToken($token)
        ->post('/api/scans', [
            'image' => UploadedFile::fake()->image('huge.jpg')->size(6000),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['image']);
});

test('enforces ownership policy on show, image, feedback, delete, and clears all scans with files', function () {
    $owner = makeScanUser('+85512111111');
    $other = makeScanUser('+85512222222');

    $ownerToken = $owner->createToken('mobile')->plainTextToken;
    $otherToken = $other->createToken('mobile')->plainTextToken;

    $res1 = $this->withToken($ownerToken)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])
        ->assertCreated();
    $scan1Id = $res1->json('data.id');

    $res2 = $this->withToken($ownerToken)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json'])
        ->assertCreated();
    $scan2Id = $res2->json('data.id');

    app('auth')->forgetGuards();

    $this->withToken($otherToken)->getJson("/api/scans/{$scan1Id}")->assertForbidden();
    $this->withToken($otherToken)->get("/api/scans/{$scan1Id}/image")->assertForbidden();
    $this->withToken($otherToken)->postJson("/api/scans/{$scan1Id}/feedback", ['correct' => false])->assertForbidden();
    $this->withToken($otherToken)->deleteJson("/api/scans/{$scan1Id}")->assertForbidden();

    app('auth')->forgetGuards();

    // Owner submits feedback
    $this->withToken($ownerToken)
        ->postJson("/api/scans/{$scan1Id}/feedback", [
            'correct' => false,
            'correct_label_key' => 'Tomato___Early_blight',
            'note' => 'Actually early blight',
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'correct' => false,
                'correct_label_key' => 'Tomato___Early_blight',
                'note' => 'Actually early blight',
            ],
        ]);

    // Owner history lists own 2 scans
    $this->withToken($ownerToken)
        ->getJson('/api/scans')
        ->assertOk()
        ->assertJsonPath('data.meta.total', 2);

    $path1 = Scan::findOrFail($scan1Id)->image_path;
    $path2 = Scan::findOrFail($scan2Id)->image_path;

    // Delete one
    $this->withToken($ownerToken)->deleteJson("/api/scans/{$scan1Id}")->assertOk();
    Storage::disk('local')->assertMissing($path1);
    expect(Scan::find($scan1Id))->toBeNull();

    // Delete all remaining
    $this->withToken($ownerToken)->deleteJson('/api/scans')->assertOk();
    Storage::disk('local')->assertMissing($path2);
    expect(Scan::where('user_id', $owner->id)->count())->toBe(0);
});

test('returns 503 with Khmer message and saves nothing when AI service fails', function () {
    config()->set('ai.predictor', 'http');
    config()->set('ai.predictor_url', 'http://127.0.0.1:8001/predict');
    config()->set('ai.predictor_api_key', 'test-key');

    $user = makeScanUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $cases = [
        'timeout' => fn () => throw new ConnectionException('Timed out'),
        'unauthorized' => Http::response(['detail' => 'Bad key'], 401),
        'malformed' => Http::response(['bad' => 'payload'], 200),
    ];

    foreach ($cases as $name => $handler) {
        Http::fake(['http://127.0.0.1:8001/predict' => $handler]);

        $this->withToken($token)
            ->post('/api/scans', ['image' => UploadedFile::fake()->image("{$name}.jpg")], ['Accept' => 'application/json'])
            ->assertStatus(503)
            ->assertExactJson([
                'success' => false,
                'message' => 'ប្រព័ន្ធវិភាគមិនទាន់ដំណើរការ សូមព្យាយាមម្តងទៀត',
            ]);
    }

    expect(Scan::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles("scans/{$user->id}"))->toBe([]);
});

test('unpublished diseases hide care guide fields and are excluded from public knowledge endpoints', function () {
    $unpublished = Disease::where('label_key', 'Tomato___Bacterial_spot')->firstOrFail();
    $unpublished->update([
        'name_km' => 'Unverified Name',
        'description_km' => 'Unverified Desc',
        'symptoms_km' => 'Unverified Symptoms',
        'care_guide_km' => 'Unverified Care Guide',
        'is_published' => false,
    ]);

    $published = Disease::where('label_key', 'Potato___Early_blight')->firstOrFail();
    $published->update([
        'name_km' => 'ជំងឺដំឡូង',
        'description_km' => 'ការពិពណ៌នា',
        'symptoms_km' => 'រោគសញ្ញា',
        'care_guide_km' => 'វិធីថែទាំ',
        'is_published' => true,
    ]);

    // Public endpoints only return published diseases
    $this->getJson('/api/diseases')
        ->assertOk()
        ->assertJsonPath('data.meta.total', 1)
        ->assertJsonPath('data.items.0.label_key', 'Potato___Early_blight')
        ->assertJsonPath('data.items.0.care_guide_km', 'វិធីថែទាំ');

    $this->getJson('/api/diseases/Potato___Early_blight')
        ->assertOk()
        ->assertJsonPath('data.care_guide_km', 'វិធីថែទាំ');

    $this->getJson('/api/diseases/Tomato___Bacterial_spot')
        ->assertNotFound();

    // Scan response also hides care guide fields for unpublished diseases
    config()->set('ai.predictor', 'http');
    config()->set('ai.predictor_url', 'http://127.0.0.1:8001/predict');
    config()->set('ai.predictor_api_key', 'test-key');

    Http::fake([
        'http://127.0.0.1:8001/predict' => Http::response([
            'model_version' => 'mnv2-pv-20261223-v1',
            'predictions' => [
                ['label_key' => 'Tomato___Bacterial_spot', 'confidence' => 0.92],
            ],
            'latency_ms' => 15,
        ], 200),
    ]);

    $user = makeScanUser();
    $token = $user->createToken('mobile')->plainTextToken;

    $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('unpub.jpg')], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.diagnosis.disease.is_published', false)
        ->assertJsonPath('data.diagnosis.disease.care_guide_km', null)
        ->assertJsonPath('data.diagnosis.disease.description_km', null)
        ->assertJsonPath('data.diagnosis.disease.symptoms_km', null);
});

test('throttles scan uploads at 20 requests per minute per user', function () {
    $user = makeScanUser();
    $token = $user->createToken('mobile')->plainTextToken;

    for ($i = 0; $i < 20; $i++) {
        $this->withToken($token)
            ->post('/api/scans', ['image' => UploadedFile::fake()->image("leaf_{$i}.jpg")], ['Accept' => 'application/json'])
            ->assertCreated();
    }

    $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('leaf_21.jpg')], ['Accept' => 'application/json'])
        ->assertTooManyRequests()
        ->assertJson([
            'success' => false,
            'message' => 'Too many requests. Try again later.',
        ]);
});
