<?php

use App\Contracts\DiseasePredictor;
use App\Models\Crop;
use App\Models\CropCategory;
use App\Models\Role;
use App\Models\ScanHistory;
use App\Models\User;
use App\Services\AI\PredictionItem;
use App\Services\AI\PredictionResult;
use Database\Seeders\DiseaseKnowledgeSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function makeScanFarmer(string $phone = '+85512345678'): User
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
    Storage::fake('public');
    $this->seed(DiseaseKnowledgeSeeder::class);
});

test('unauthenticated requests to scan endpoints return 401', function () {
    $this->getJson('/api/scans')->assertUnauthorized();
    $this->postJson('/api/scans')->assertUnauthorized();
    $this->getJson('/api/scans/1')->assertUnauthorized();
    $this->postJson('/api/scans/1/feedback', ['is_correct' => true])->assertUnauthorized();
    $this->deleteJson('/api/scans/1')->assertUnauthorized();
    $this->deleteJson('/api/scans')->assertUnauthorized();
});

test('uploads a leaf image, runs FakePredictor, and returns joined khmer knowledge', function () {
    $user = makeScanFarmer();
    $token = $user->createToken('mobile')->plainTextToken;

    $cat = CropCategory::create(['name' => 'Cereal']);
    Crop::create(['category_id' => $cat->id, 'name' => 'Rice', 'status' => 'active']);

    $response = $this->withToken($token)
        ->post('/api/scans', [
            'image' => UploadedFile::fake()->image('rice_leaf.jpg', 400, 400),
            'crop' => 'Rice',
        ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'Diagnosis completed.',
            'data' => [
                'crop' => 'Rice',
                'status' => 'completed',
                'model_version' => 'fake-v1.0.0',
            ],
        ])
        ->assertJsonStructure([
            'data' => [
                'id',
                'image_url',
                'top3' => [
                    '*' => [
                        'label_key',
                        'confidence',
                        'disease' => [
                            'name_km',
                            'latin_name',
                            'symptoms',
                            'prevention',
                            'treatment',
                            'care_guide',
                        ],
                    ],
                ],
                'disclaimer',
                'created_at',
            ],
        ])
        ->assertJsonMissingPath('data.image_path');

    $scan = ScanHistory::firstOrFail();
    Storage::disk('public')->assertExists($scan->image_path);
    expect($scan->results()->count())->toBe(3);
});

test('rejects invalid file type and oversized image upload with 422', function () {
    $user = makeScanFarmer();
    $token = $user->createToken('mobile')->plainTextToken;

    $this->withToken($token)
        ->post('/api/scans', [
            'image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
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

test('marks scan as low_confidence with khmer retake message when below threshold', function () {
    app()->bind(DiseasePredictor::class, fn () => new class implements DiseasePredictor
    {
        public function predict(string $absoluteImagePath): PredictionResult
        {
            return new PredictionResult(
                top3: [
                    new PredictionItem('rice_blast', 0.42),
                    new PredictionItem('bacterial_leaf_blight', 0.31),
                    new PredictionItem('mango_anthracnose', 0.27),
                ],
                modelVersion: 'fake-v1.0.0',
            );
        }
    });

    $user = makeScanFarmer();
    $token = $user->createToken('mobile')->plainTextToken;

    $response = $this->withToken($token)
        ->post('/api/scans', [
            'image' => UploadedFile::fake()->image('blurry_leaf.jpg', 300, 300),
        ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'រូបភាពមិនច្បាស់ ឬភាពជឿជាក់ទាប។ សូមថតរូបស្លឹកដំណាំឲ្យច្បាស់ឡើងវិញ ឬពិគ្រោះមន្ត្រីកសិកម្ម។',
            'data' => [
                'status' => 'low_confidence',
                'confidence' => 0.42,
            ],
        ]);
});

test('history lists only current user scans newest first and blocks access to other users scans', function () {
    $owner = makeScanFarmer('+85512111111');
    $other = makeScanFarmer('+85512222222');

    $ownerToken = $owner->createToken('mobile')->plainTextToken;
    $otherToken = $other->createToken('mobile')->plainTextToken;

    $this->withToken($ownerToken)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('leaf1.jpg')], ['Accept' => 'application/json'])
        ->assertCreated();

    $this->withToken($ownerToken)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('leaf2.jpg')], ['Accept' => 'application/json'])
        ->assertCreated();

    app('auth')->forgetGuards();

    $this->withToken($otherToken)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('other.jpg')], ['Accept' => 'application/json'])
        ->assertCreated();

    app('auth')->forgetGuards();

    $list = $this->withToken($ownerToken)->getJson('/api/scans');
    $list->assertOk()
        ->assertJsonPath('data.meta.total', 2);

    $otherScan = ScanHistory::where('user_id', $other->id)->firstOrFail();

    $this->withToken($ownerToken)->getJson("/api/scans/{$otherScan->id}")->assertForbidden();
    $this->withToken($ownerToken)->postJson("/api/scans/{$otherScan->id}/feedback", ['is_correct' => false])->assertForbidden();
    $this->withToken($ownerToken)->deleteJson("/api/scans/{$otherScan->id}")->assertForbidden();
});

test('saves feedback and deletes single scan or clears all scans including files', function () {
    $user = makeScanFarmer();
    $token = $user->createToken('mobile')->plainTextToken;

    $res1 = $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('one.jpg')], ['Accept' => 'application/json'])
        ->assertCreated();
    $scan1Id = $res1->json('data.id');

    $res2 = $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('two.jpg')], ['Accept' => 'application/json'])
        ->assertCreated();
    $scan2Id = $res2->json('data.id');

    $this->withToken($token)
        ->postJson("/api/scans/{$scan1Id}/feedback", [
            'is_correct' => true,
            'note' => 'Matches field observation',
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'is_correct' => true,
                'note' => 'Matches field observation',
            ],
        ]);

    $scan1Path = ScanHistory::findOrFail($scan1Id)->image_path;
    $scan2Path = ScanHistory::findOrFail($scan2Id)->image_path;

    $this->withToken($token)->deleteJson("/api/scans/{$scan1Id}")->assertOk();
    Storage::disk('public')->assertMissing($scan1Path);
    expect(ScanHistory::find($scan1Id))->toBeNull();

    $this->withToken($token)->deleteJson('/api/scans')->assertOk();
    Storage::disk('public')->assertMissing($scan2Path);
    expect(ScanHistory::where('user_id', $user->id)->count())->toBe(0);
});

test('throttles scan uploads at 20 requests per minute per user', function () {
    $user = makeScanFarmer();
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

test('returns 503 when HttpPredictor fails with timeout or 500', function () {
    config()->set('ai.predictor', 'http');
    config()->set('ai.predictor_url', 'http://ai-service.test/predict');

    $user = makeScanFarmer();
    $token = $user->createToken('mobile')->plainTextToken;

    Http::fake([
        'http://ai-service.test/predict' => Http::response(['error' => 'Internal error'], 500),
    ]);

    $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('leaf.jpg')], ['Accept' => 'application/json'])
        ->assertStatus(503)
        ->assertJson(['success' => false]);

    Http::fake([
        'http://ai-service.test/predict' => fn () => throw new ConnectionException('Timed out'),
    ]);

    $this->withToken($token)
        ->post('/api/scans', ['image' => UploadedFile::fake()->image('leaf2.jpg')], ['Accept' => 'application/json'])
        ->assertStatus(503)
        ->assertJson(['success' => false]);
});
