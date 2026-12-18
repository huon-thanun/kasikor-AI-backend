<?php

namespace App\Services\Auth;

use Illuminate\Support\Str;

class FakeFirebaseAuthService extends FirebaseAuthService
{
    /**
     * @var array<string, FirebaseUserData>
     */
    protected array $tokens = [];

    public function __construct()
    {
        parent::__construct(null);
    }

    /**
     * Register a custom fake token for testing specific claims.
     */
    public function withToken(string $token, FirebaseUserData $userData): self
    {
        $this->tokens[$token] = $userData;

        return $this;
    }

    public function verifyToken(string $idToken): FirebaseUserData
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new InvalidFirebaseTokenException('Fake Firebase tokens are disabled outside local and testing environments.');
        }

        $trimmed = trim($idToken);

        if ($trimmed === '') {
            throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
        }

        if (isset($this->tokens[$trimmed])) {
            return $this->tokens[$trimmed];
        }

        if (str_starts_with($trimmed, 'fake-phone:') || str_starts_with($trimmed, 'fake-phone-old:')) {
            $isOld = str_starts_with($trimmed, 'fake-phone-old:');
            $rawPhone = Str::after($trimmed, ':');
            $normalizedPhone = PhoneNumber::tryNormalize($rawPhone);

            if ($normalizedPhone === null) {
                throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
            }

            return new FirebaseUserData(
                uid: 'fake-phone-uid-'.$normalizedPhone,
                phoneNumber: $normalizedPhone,
                email: null,
                name: null,
                picture: null,
                signInProvider: 'phone',
                authTime: $isOld
                    ? now()->subMinutes(10)->getTimestamp()
                    : now()->getTimestamp(),
            );
        }

        if (str_starts_with($trimmed, 'fake-google:')) {
            $email = strtolower(trim(Str::after($trimmed, 'fake-google:')));

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
            }

            return new FirebaseUserData(
                uid: 'fake-google-uid-'.$email,
                phoneNumber: null,
                email: $email,
                name: Str::headline(Str::before($email, '@')),
                picture: 'https://lh3.googleusercontent.com/a/default-user',
                signInProvider: 'google.com',
                authTime: now()->getTimestamp(),
            );
        }

        throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
    }
}
