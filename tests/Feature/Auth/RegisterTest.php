<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Log;

test('registers a new farmer with normalized phone and farmer profile', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Sokha Farmer',
        'phone_number' => '012 345 678',
        'password' => 'Kasikor@123',
        'password_confirmation' => 'Kasikor@123',
    ]);

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'Registration successful.',
            'data' => [
                'user' => [
                    'name' => 'Sokha Farmer',
                    'phone_number' => '+85512345678',
                    'email' => null,
                    'avatar_url' => null,
                    'role' => 'farmer',
                    'has_password' => true,
                    'farmer_profile' => [
                        'province' => null,
                        'district' => null,
                        'farm_size' => null,
                        'farm_size_unit' => null,
                    ],
                ],
                'token_type' => 'Bearer',
            ],
        ])
        ->assertJsonMissingPath('data.user.password')
        ->assertJsonMissingPath('data.user.firebase_uid');

    $user = User::where('phone_number', '+85512345678')->firstOrFail();
    expect($user->farmerProfile)->not->toBeNull()
        ->and($user->tokens()->first()?->name)->toBe('mobile');
});

test('rejects duplicate phone number submitted in a different format', function () {
    $this->postJson('/api/register', [
        'name' => 'First User',
        'phone_number' => '012345678',
        'password' => 'Kasikor@123',
        'password_confirmation' => 'Kasikor@123',
    ])->assertCreated();

    $this->postJson('/api/register', [
        'name' => 'Duplicate Without Zero',
        'phone_number' => '12345678',
        'password' => 'Kasikor@123',
        'password_confirmation' => 'Kasikor@123',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['phone_number']);

    $this->postJson('/api/register', [
        'name' => 'Duplicate E164',
        'phone_number' => '+85512345678',
        'password' => 'Kasikor@123',
        'password_confirmation' => 'Kasikor@123',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['phone_number']);
});

test('rejects weak passwords during registration', function (string $weakPassword) {
    $this->postJson('/api/register', [
        'name' => 'Sokha',
        'phone_number' => '012345678',
        'password' => $weakPassword,
        'password_confirmation' => $weakPassword,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
})->with([
    'too short' => ['Ab1!'],
    'no uppercase' => ['kasikor@123'],
    'no number' => ['Kasikor@abc'],
    'no special character' => ['Kasikor1234'],
]);

test('returns 500 and logs error when farmer role is missing', function () {
    Log::spy();
    Role::where('name', 'farmer')->delete();

    $response = $this->postJson('/api/register', [
        'name' => 'Sokha',
        'phone_number' => '012345678',
        'password' => 'Kasikor@123',
        'password_confirmation' => 'Kasikor@123',
    ]);

    $response->assertStatus(500)
        ->assertJson([
            'success' => false,
            'message' => 'Registration is temporarily unavailable.',
        ]);

    Log::shouldHaveReceived('error')->once();
});
