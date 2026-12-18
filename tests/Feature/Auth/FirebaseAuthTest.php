<?php

use App\Models\Role;
use App\Models\User;
use App\Services\Auth\FakeFirebaseAuthService;
use App\Services\Auth\FirebaseAuthService;
use App\Services\Auth\FirebaseUserData;

beforeEach(function () {
    $this->fakeFirebase = new FakeFirebaseAuthService;
    app()->bind(FirebaseAuthService::class, fn () => $this->fakeFirebase);
});

test('authenticates a new farmer via Firebase phone token', function () {
    $response = $this->postJson('/api/auth/firebase', [
        'id_token' => 'fake-phone:+85512345678',
        'provider' => 'phone',
        'name' => 'Vanna',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'user' => [
                    'name' => 'Vanna',
                    'phone_number' => '+85512345678',
                    'role' => 'farmer',
                    'has_password' => false,
                ],
                'token_type' => 'Bearer',
            ],
        ]);

    $user = User::where('phone_number', '+85512345678')->firstOrFail();
    expect($user->firebase_uid)->toBe('fake-phone-uid-+85512345678')
        ->and($user->phone_verified_at)->not->toBeNull()
        ->and($user->farmerProfile)->not->toBeNull();
});

test('links firebase_uid to existing phone user without creating a duplicate', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $existing = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Existing Phone User',
        'phone_number' => '+85512345678',
        'password' => 'Kasikor@123',
    ]);

    $response = $this->postJson('/api/auth/firebase', [
        'id_token' => 'fake-phone:+85512345678',
        'provider' => 'phone',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.id', $existing->id)
        ->assertJsonPath('data.user.has_password', true);

    expect(User::count())->toBe(1)
        ->and($existing->fresh()?->firebase_uid)->toBe('fake-phone-uid-+85512345678');
});

test('creates a new Google farmer with null password and null phone', function () {
    $this->fakeFirebase->withToken('google-token-new', new FirebaseUserData(
        uid: 'google-uid-100',
        phoneNumber: null,
        email: 'chantha@gmail.com',
        name: 'Chantha Google',
        picture: 'https://example.com/chantha.jpg',
        signInProvider: 'google.com',
        authTime: now()->getTimestamp(),
    ));

    $response = $this->postJson('/api/auth/firebase', [
        'id_token' => 'google-token-new',
        'provider' => 'google',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'user' => [
                    'name' => 'Chantha Google',
                    'email' => 'chantha@gmail.com',
                    'phone_number' => null,
                    'avatar_url' => 'https://example.com/chantha.jpg',
                    'role' => 'farmer',
                    'has_password' => false,
                ],
                'token_type' => 'Bearer',
            ],
        ]);
});

test('links Google sign-in to an existing account matching by email', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $existing = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Pre-existing Email User',
        'email' => 'linked@example.com',
        'phone_number' => '+85512777666',
        'password' => 'Kasikor@123',
    ]);

    $response = $this->postJson('/api/auth/firebase', [
        'id_token' => 'fake-google:linked@example.com',
        'provider' => 'google',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.id', $existing->id)
        ->assertJsonPath('data.user.phone_number', '+85512777666');

    expect(User::count())->toBe(1)
        ->and($existing->fresh()?->firebase_uid)->toBe('fake-google-uid-linked@example.com');
});

test('rejects provider mismatch with 422', function () {
    $this->postJson('/api/auth/firebase', [
        'id_token' => 'fake-phone:+85512345678',
        'provider' => 'google',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['provider']);

    $this->postJson('/api/auth/firebase', [
        'id_token' => 'fake-google:user@example.com',
        'provider' => 'phone',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['provider']);
});

test('rejects invalid or expired Firebase token with 401', function () {
    $this->postJson('/api/auth/firebase', [
        'id_token' => 'invalid-firebase-token',
        'provider' => 'phone',
    ])->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Invalid or expired Firebase token.',
        ]);
});

test('works in fake mode and on password routes even when Firebase credentials file is missing', function () {
    // Unbind test fake to exercise real FirebaseAuthService lazy resolution
    app()->offsetUnset(FirebaseAuthService::class);
    config()->set('firebase.projects.app.credentials', base_path('storage/app/firebase/does-not-exist.json'));

    config()->set('firebase.fake', false);
    $this->postJson('/api/register', [
        'name' => 'CI Clean Clone Farmer',
        'phone_number' => '012345678',
        'password' => 'Kasikor@123',
        'password_confirmation' => 'Kasikor@123',
    ])->assertCreated();

    config()->set('firebase.fake', true);
    $this->postJson('/api/auth/firebase', [
        'id_token' => 'fake-phone:+85512345678',
        'provider' => 'phone',
    ])->assertOk();
});
