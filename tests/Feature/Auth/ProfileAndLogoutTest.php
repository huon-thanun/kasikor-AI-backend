<?php

use App\Models\FarmerProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('gets profile via /api/profile and /api/user alias without sensitive fields', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $user = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Bopha',
        'phone_number' => '+85512345678',
        'firebase_uid' => 'secret-firebase-uid',
        'password' => 'Kasikor@123',
    ]);

    FarmerProfile::create([
        'user_id' => $user->id,
        'province' => 'Battambang',
        'district' => 'Sangkae',
        'farm_size' => 2.50,
        'farm_size_unit' => 'hectare',
    ]);

    $token = $user->createToken('mobile')->plainTextToken;

    foreach (['/api/profile', '/api/user'] as $endpoint) {
        $this->withToken($token)
            ->getJson($endpoint)
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => 'Bopha',
                    'phone_number' => '+85512345678',
                    'role' => 'farmer',
                    'has_password' => true,
                    'farmer_profile' => [
                        'province' => 'Battambang',
                        'district' => 'Sangkae',
                        'farm_size' => 2.5,
                        'farm_size_unit' => 'hectare',
                    ],
                ],
            ])
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.firebase_uid');
    }
});

test('updates profile fields and uploads avatar to public disk', function () {
    Storage::fake('public');

    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $user = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Old Name',
        'phone_number' => '+85512345678',
        'password' => 'Kasikor@123',
    ]);

    $token = $user->createToken('mobile')->plainTextToken;

    $response = $this->withToken($token)
        ->put('/api/profile', [
            'name' => 'New Name',
            'province' => 'Siem Reap',
            'district' => 'Puok',
            'farm_size' => 3.75,
            'farm_size_unit' => 'acre',
            'avatar' => UploadedFile::fake()->image('farmer.jpg', 300, 300),
        ], ['Accept' => 'application/json']);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => [
                'name' => 'New Name',
                'farmer_profile' => [
                    'province' => 'Siem Reap',
                    'district' => 'Puok',
                    'farm_size' => 3.75,
                    'farm_size_unit' => 'acre',
                ],
            ],
        ]);

    $user->refresh();
    expect($user->avatar)->not->toBeNull();
    Storage::disk('public')->assertExists((string) $user->avatar);
    expect($response->json('data.avatar_url'))->toContain('/storage/avatars/');
});

test('logout deletes only the current token', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $user = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Bopha',
        'phone_number' => '+85512345678',
        'password' => 'Kasikor@123',
    ]);

    $tokenA = $user->createToken('phone-a');
    $tokenB = $user->createToken('phone-b');

    $this->withToken($tokenA->plainTextToken)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Logout successful.',
        ]);

    expect($user->tokens()->whereKey($tokenA->accessToken->id)->exists())->toBeFalse()
        ->and($user->tokens()->whereKey($tokenB->accessToken->id)->exists())->toBeTrue();
});
