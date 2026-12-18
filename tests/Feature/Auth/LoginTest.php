<?php

use App\Models\Role;
use App\Models\User;

test('logs in an existing user using any valid cambodian phone format', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Dara',
        'phone_number' => '+85512345678',
        'password' => 'Kasikor@123',
    ]);

    $response = $this->postJson('/api/login', [
        'phone_number' => '012345678',
        'password' => 'Kasikor@123',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => [
                    'name' => 'Dara',
                    'phone_number' => '+85512345678',
                    'role' => 'farmer',
                    'has_password' => true,
                ],
                'token_type' => 'Bearer',
            ],
        ]);
});

test('returns generic 401 for wrong password or unknown phone', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Dara',
        'phone_number' => '+85512345678',
        'password' => 'Kasikor@123',
    ]);

    $wrongPass = $this->postJson('/api/login', [
        'phone_number' => '012345678',
        'password' => 'WrongPass@123',
    ]);

    $unknownPhone = $this->postJson('/api/login', [
        'phone_number' => '099888777',
        'password' => 'Kasikor@123',
    ]);

    $wrongPass->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Invalid phone number or password.',
        ]);

    $unknownPhone->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Invalid phone number or password.',
        ]);
});

test('returns generic 401 when a passwordless Google-only user attempts password login', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Google Farmer',
        'phone_number' => '+85512999888',
        'email' => 'farmer@gmail.com',
        'firebase_uid' => 'google-uid-1',
        'password' => null,
    ]);

    $this->postJson('/api/login', [
        'phone_number' => '012999888',
        'password' => 'Anything@123',
    ])->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Invalid phone number or password.',
        ]);
});

test('throttles login after 5 attempts per minute with 429 and Retry-After header', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/login', [
            'phone_number' => '012345678',
            'password' => 'WrongPass@123',
        ])->assertUnauthorized();
    }

    $throttled = $this->postJson('/api/login', [
        'phone_number' => '012345678',
        'password' => 'WrongPass@123',
    ]);

    $throttled->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJson([
            'success' => false,
            'message' => 'Too many requests. Try again later.',
        ]);
});
