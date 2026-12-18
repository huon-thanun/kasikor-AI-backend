<?php

namespace App\Services\Auth;

use App\Models\FarmerProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        protected FirebaseAuthService $firebaseAuth
    ) {}

    /**
     * Register a new farmer account with a normalized phone number.
     *
     * @return array{user: User, token: string}
     */
    public function register(string $name, string $phoneNumber, string $password): array
    {
        $farmerRole = $this->resolveFarmerRole();

        return DB::transaction(function () use ($farmerRole, $name, $phoneNumber, $password): array {
            $user = User::create([
                'role_id' => $farmerRole->id,
                'name' => $name,
                'phone_number' => $phoneNumber,
                'password' => $password,
            ]);

            FarmerProfile::create([
                'user_id' => $user->id,
            ]);

            $user->load(['role', 'farmerProfile']);
            $token = $user->createToken('mobile')->plainTextToken;

            return [
                'user' => $user,
                'token' => $token,
            ];
        });
    }

    /**
     * Authenticate a user by phone number and password.
     *
     * @return array{user: User, token: string}|null
     */
    public function login(string $rawPhoneNumber, string $password): ?array
    {
        $phoneNumber = PhoneNumber::tryNormalize($rawPhoneNumber);

        if ($phoneNumber === null) {
            return null;
        }

        $user = User::with(['role', 'farmerProfile'])
            ->where('phone_number', $phoneNumber)
            ->first();

        if (
            ! $user ||
            ! is_string($user->password) ||
            $user->password === '' ||
            ! Hash::check($password, $user->password)
        ) {
            return null;
        }

        return [
            'user' => $user,
            'token' => $user->createToken('mobile')->plainTextToken,
        ];
    }

    /**
     * Authenticate or register a user via a verified Firebase ID token.
     *
     * @return array{user: User, token: string}
     *
     * @throws InvalidFirebaseTokenException
     * @throws ValidationException
     * @throws MissingRoleException
     */
    public function authenticateWithFirebase(string $idToken, string $provider, ?string $fallbackName = null): array
    {
        $firebaseUser = $this->firebaseAuth->verifyToken($idToken);

        if ($provider === 'phone') {
            if ($firebaseUser->signInProvider !== 'phone') {
                throw ValidationException::withMessages([
                    'provider' => ['The Firebase token provider does not match phone authentication.'],
                ]);
            }

            $normalizedPhone = PhoneNumber::tryNormalize($firebaseUser->phoneNumber);
            if ($normalizedPhone === null) {
                throw ValidationException::withMessages([
                    'id_token' => ['The Firebase token does not contain a valid Cambodian phone number.'],
                ]);
            }

            return $this->resolvePhoneFirebaseUser($firebaseUser, $normalizedPhone, $fallbackName);
        }

        if ($firebaseUser->signInProvider !== 'google.com') {
            throw ValidationException::withMessages([
                'provider' => ['The Firebase token provider does not match Google authentication.'],
            ]);
        }

        if ($firebaseUser->email === null || $firebaseUser->email === '') {
            throw ValidationException::withMessages([
                'id_token' => ['The Google Firebase token does not contain an email address.'],
            ]);
        }

        return $this->resolveGoogleFirebaseUser($firebaseUser, $fallbackName);
    }

    /**
     * Reset a user's password using a fresh Firebase phone OTP token (auth_time <= 5 minutes).
     *
     * @return 'ok'|'expired_otp'|'not_found'
     *
     * @throws InvalidFirebaseTokenException
     */
    public function resetPasswordWithFirebase(string $idToken, string $newPassword): string
    {
        $firebaseUser = $this->firebaseAuth->verifyToken($idToken);

        if ($firebaseUser->signInProvider !== 'phone' || $firebaseUser->phoneNumber === null) {
            throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
        }

        $normalizedPhone = PhoneNumber::tryNormalize($firebaseUser->phoneNumber);
        if ($normalizedPhone === null) {
            throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
        }

        $fiveMinutesAgo = now()->subMinutes(5)->getTimestamp();
        if ($firebaseUser->authTime === null || $firebaseUser->authTime < $fiveMinutesAgo) {
            return 'expired_otp';
        }

        $user = User::where('phone_number', $normalizedPhone)->first();

        if (! $user) {
            return 'not_found';
        }

        DB::transaction(function () use ($user, $newPassword, $firebaseUser): void {
            $user->update([
                'password' => $newPassword,
                'firebase_uid' => $user->firebase_uid ?? $firebaseUser->uid,
                'phone_verified_at' => $user->phone_verified_at ?? now(),
            ]);

            $user->tokens()->delete();
        });

        return 'ok';
    }

    /**
     * Update the authenticated user's profile and optional avatar.
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateProfile(User $user, array $validated, ?UploadedFile $avatar = null): User
    {
        return DB::transaction(function () use ($user, $validated, $avatar): User {
            if ($avatar !== null) {
                $oldAvatar = $user->avatar;
                $storedPath = $avatar->store('avatars', 'public');

                if (is_string($storedPath) && $storedPath !== '') {
                    $user->avatar = $storedPath;

                    if (
                        is_string($oldAvatar) &&
                        $oldAvatar !== '' &&
                        ! str_starts_with($oldAvatar, 'http://') &&
                        ! str_starts_with($oldAvatar, 'https://')
                    ) {
                        Storage::disk('public')->delete($oldAvatar);
                    }
                }
            }

            if (array_key_exists('name', $validated) && is_string($validated['name'])) {
                $user->name = $validated['name'];
            }

            $user->save();

            $profileFields = Arr::only($validated, [
                'province',
                'district',
                'farm_size',
                'farm_size_unit',
            ]);

            if ($profileFields !== []) {
                $user->farmerProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    $profileFields
                );
            } else {
                $user->farmerProfile()->firstOrCreate(['user_id' => $user->id]);
            }

            return $user->load(['role', 'farmerProfile']);
        });
    }

    /**
     * Update the authenticated user's password and revoke all other Sanctum tokens.
     */
    public function changePassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->update([
                'password' => $newPassword,
            ]);

            $currentTokenId = $user->currentAccessToken()->getKey();

            if ($currentTokenId !== null) {
                $user->tokens()->whereKeyNot($currentTokenId)->delete();
            }
        });
    }

    /**
     * @return array{user: User, token: string}
     */
    protected function resolvePhoneFirebaseUser(
        FirebaseUserData $firebaseUser,
        string $normalizedPhone,
        ?string $fallbackName
    ): array {
        $farmerRole = $this->resolveFarmerRole();

        return DB::transaction(function () use ($farmerRole, $firebaseUser, $normalizedPhone, $fallbackName): array {
            $user = User::where('firebase_uid', $firebaseUser->uid)->first()
                ?? User::where('phone_number', $normalizedPhone)->first();

            if ($user) {
                $user->update([
                    'firebase_uid' => $firebaseUser->uid,
                    'phone_number' => $user->phone_number ?? $normalizedPhone,
                    'phone_verified_at' => $user->phone_verified_at ?? now(),
                ]);
            } else {
                $resolvedName = $this->nonEmptyString($fallbackName)
                    ?? $firebaseUser->name
                    ?? 'Farmer';

                $user = User::create([
                    'role_id' => $farmerRole->id,
                    'name' => $resolvedName,
                    'phone_number' => $normalizedPhone,
                    'firebase_uid' => $firebaseUser->uid,
                    'phone_verified_at' => now(),
                    'password' => null,
                ]);
            }

            $user->farmerProfile()->firstOrCreate(['user_id' => $user->id]);
            $user->load(['role', 'farmerProfile']);

            return [
                'user' => $user,
                'token' => $user->createToken('mobile')->plainTextToken,
            ];
        });
    }

    /**
     * @return array{user: User, token: string}
     */
    protected function resolveGoogleFirebaseUser(
        FirebaseUserData $firebaseUser,
        ?string $fallbackName
    ): array {
        $farmerRole = $this->resolveFarmerRole();
        $email = (string) $firebaseUser->email;

        return DB::transaction(function () use ($farmerRole, $firebaseUser, $email, $fallbackName): array {
            $user = User::where('firebase_uid', $firebaseUser->uid)->first()
                ?? User::where('email', $email)->first();

            if ($user) {
                $user->update([
                    'firebase_uid' => $firebaseUser->uid,
                    'email' => $user->email ?? $email,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'avatar' => $user->avatar ?? $firebaseUser->picture,
                ]);
            } else {
                $resolvedName = $firebaseUser->name
                    ?? $this->nonEmptyString($fallbackName)
                    ?? Str::headline(Str::before($email, '@'));

                $user = User::create([
                    'role_id' => $farmerRole->id,
                    'name' => $resolvedName,
                    'email' => $email,
                    'email_verified_at' => now(),
                    'firebase_uid' => $firebaseUser->uid,
                    'avatar' => $firebaseUser->picture,
                    'phone_number' => null,
                    'password' => null,
                ]);
            }

            $user->farmerProfile()->firstOrCreate(['user_id' => $user->id]);
            $user->load(['role', 'farmerProfile']);

            return [
                'user' => $user,
                'token' => $user->createToken('mobile')->plainTextToken,
            ];
        });
    }

    protected function resolveFarmerRole(): Role
    {
        $role = Role::where('name', 'farmer')->first();

        if (! $role) {
            Log::error('Required role "farmer" is missing from the roles table.');

            throw new MissingRoleException('Required farmer role is missing.');
        }

        return $role;
    }

    protected function nonEmptyString(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
