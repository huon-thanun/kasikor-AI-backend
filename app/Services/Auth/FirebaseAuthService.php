<?php

namespace App\Services\Auth;

use DateTimeInterface;
use Kreait\Firebase\Contract\Auth;
use Throwable;

class FirebaseAuthService
{
    protected ?Auth $auth = null;

    /**
     * Explicitly provide a Firebase Auth contract instance (for testing or custom wiring).
     */
    public function withAuth(Auth $auth): self
    {
        $this->auth = $auth;

        return $this;
    }

    /**
     * Lazily resolve the Firebase Auth client so missing credentials files never break non-Firebase or fake flows.
     */
    protected function resolveAuth(): Auth
    {
        return $this->auth ??= app(Auth::class);
    }

    /**
     * Verify a Firebase ID token (signature, expiry, revocation) and return identity claims.
     *
     * @throws InvalidFirebaseTokenException
     */
    public function verifyToken(string $idToken): FirebaseUserData
    {
        $trimmed = trim($idToken);

        if ($trimmed === '') {
            throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
        }

        if (app()->environment(['local', 'testing']) && (bool) config('firebase.fake', false)) {
            return (new FakeFirebaseAuthService)->verifyToken($trimmed);
        }

        try {
            $verifiedToken = $this->resolveAuth()->verifyIdToken($trimmed, true);
        } catch (Throwable $e) {
            throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.', 0, $e);
        }

        $claims = $verifiedToken->claims();

        $uid = $claims->get('sub');
        if (! is_string($uid) || trim($uid) === '') {
            throw new InvalidFirebaseTokenException('Invalid or expired Firebase token.');
        }

        $rawPhone = $claims->get('phone_number');
        $phoneNumber = null;
        if (is_string($rawPhone) && trim($rawPhone) !== '') {
            $phoneNumber = PhoneNumber::tryNormalize($rawPhone) ?? trim($rawPhone);
        }

        $rawEmail = $claims->get('email');
        $email = is_string($rawEmail) && trim($rawEmail) !== ''
            ? strtolower(trim($rawEmail))
            : null;

        $rawName = $claims->get('name');
        $name = is_string($rawName) && trim($rawName) !== ''
            ? trim($rawName)
            : null;

        $rawPicture = $claims->get('picture');
        $picture = is_string($rawPicture) && trim($rawPicture) !== ''
            ? trim($rawPicture)
            : null;

        $firebaseClaim = $claims->get('firebase');
        $signInProvider = is_array($firebaseClaim)
            && isset($firebaseClaim['sign_in_provider'])
            && is_string($firebaseClaim['sign_in_provider'])
                ? $firebaseClaim['sign_in_provider']
                : null;

        $rawAuthTime = $claims->get('auth_time');
        $authTime = null;
        if ($rawAuthTime instanceof DateTimeInterface) {
            $authTime = $rawAuthTime->getTimestamp();
        } elseif (is_int($rawAuthTime) || is_numeric($rawAuthTime)) {
            $authTime = (int) $rawAuthTime;
        }

        return new FirebaseUserData(
            uid: trim($uid),
            phoneNumber: $phoneNumber,
            email: $email,
            name: $name,
            picture: $picture,
            signInProvider: $signInProvider,
            authTime: $authTime,
        );
    }
}
