<?php

use App\Models\Role;
use App\Models\User;
use App\Services\Auth\FakeFirebaseAuthService;
use App\Services\Auth\FirebaseAuthService;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->fakeFirebase = new FakeFirebaseAuthService;
    app()->bind(FirebaseAuthService::class, fn () => $this->fakeFirebase);
});

test('resets password with fresh OTP token and revokes all Sanctum tokens', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $user = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Sokha',
        'phone_number' => '+85512345678',
        'password' => 'OldPass@123',
    ]);

    $user->createToken('device-1');
    $user->createToken('device-2');
    expect($user->tokens()->count())->toBe(2);

    $response = $this->postJson('/api/auth/reset-password', [
        'id_token' => 'fake-phone:+85512345678',
        'password' => 'NewPass@456',
        'password_confirmation' => 'NewPass@456',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Password reset successful.',
        ]);

    $user->refresh();
    expect(Hash::check('NewPass@456', (string) $user->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

test('rejects password reset when Firebase auth_time is older than 5 minutes', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Sokha',
        'phone_number' => '+85512345678',
        'password' => 'OldPass@123',
    ]);

    $this->postJson('/api/auth/reset-password', [
        'id_token' => 'fake-phone-old:+85512345678',
        'password' => 'NewPass@456',
        'password_confirmation' => 'NewPass@456',
    ])->assertUnauthorized()
        ->assertJson([
            'success' => false,
            'message' => 'OTP verification has expired. Please verify the OTP again.',
        ]);
});

test('returns 404 on password reset when verified phone has no account', function () {
    $this->postJson('/api/auth/reset-password', [
        'id_token' => 'fake-phone:+85599111222',
        'password' => 'NewPass@456',
        'password_confirmation' => 'NewPass@456',
    ])->assertNotFound()
        ->assertExactJson([
            'success' => false,
            'message' => 'No account for this phone number.',
        ]);
});

test('rejects password change when current_password is wrong with 422', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $user = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Sokha',
        'phone_number' => '+85512345678',
        'password' => 'CurrentPass@123',
    ]);

    $token = $user->createToken('mobile')->plainTextToken;

    $this->withToken($token)
        ->putJson('/api/profile/password', [
            'current_password' => 'WrongCurrent@123',
            'password' => 'UpdatedPass@456',
            'password_confirmation' => 'UpdatedPass@456',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password']);
});

test('changes password, revokes other tokens, and keeps the current token', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $user = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Sokha',
        'phone_number' => '+85512345678',
        'password' => 'CurrentPass@123',
    ]);

    $currentNewToken = $user->createToken('current-device');
    $otherNewToken = $user->createToken('other-device');

    $this->withToken($currentNewToken->plainTextToken)
        ->putJson('/api/profile/password', [
            'current_password' => 'CurrentPass@123',
            'password' => 'UpdatedPass@456',
            'password_confirmation' => 'UpdatedPass@456',
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);

    expect($user->tokens()->pluck('id')->all())->toBe([$currentNewToken->accessToken->id])
        ->and($user->tokens()->whereKey($otherNewToken->accessToken->id)->exists())->toBeFalse()
        ->and(Hash::check('UpdatedPass@456', (string) $user->fresh()?->password))->toBeTrue();
});

test('allows a Google-only user with no password to set one without current_password', function () {
    $farmerRole = Role::where('name', 'farmer')->firstOrFail();

    $user = User::create([
        'role_id' => $farmerRole->id,
        'name' => 'Google User',
        'email' => 'google@example.com',
        'firebase_uid' => 'google-uid-55',
        'password' => null,
    ]);

    $token = $user->createToken('mobile')->plainTextToken;

    $this->withToken($token)
        ->putJson('/api/profile/password', [
            'password' => 'FirstPass@123',
            'password_confirmation' => 'FirstPass@123',
        ])
        ->assertOk();

    expect(Hash::check('FirstPass@123', (string) $user->fresh()?->password))->toBeTrue();
});
