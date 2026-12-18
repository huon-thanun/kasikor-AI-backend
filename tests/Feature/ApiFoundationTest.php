<?php

use App\Models\Role;

test('api health endpoint returns standardized success format', function () {
    $response = $this->getJson('/api/health');

    $response->assertOk()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['status', 'time'],
        ])
        ->assertJson([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'status' => 'ok',
            ],
        ]);
});

test('unknown api route returns 404 json error', function () {
    $response = $this->get('/api/this-route-does-not-exist');

    $response->assertNotFound()
        ->assertExactJson([
            'success' => false,
            'message' => 'Not found.',
        ]);
});

test('invalid api request returns 422 json validation error', function () {
    $response = $this->postJson('/api/login', []);

    $response->assertUnprocessable()
        ->assertJsonStructure([
            'success',
            'message',
            'errors' => ['phone_number', 'password'],
        ])
        ->assertJson([
            'success' => false,
            'message' => 'Validation failed.',
        ]);
});

test('protected api route without token returns 401 json error', function () {
    $response = $this->get('/api/user');

    $response->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Unauthenticated.',
        ]);
});

test('default farmer and admin roles are seeded in feature tests', function () {
    expect(Role::where('name', 'farmer')->exists())->toBeTrue()
        ->and(Role::where('name', 'admin')->exists())->toBeTrue();
});
