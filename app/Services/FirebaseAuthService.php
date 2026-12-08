<?php

namespace App\Services;

use InvalidArgumentException;
use Kreait\Firebase\Contract\Auth;

class FirebaseAuthService
{
    public function __construct(
        protected Auth $auth
    ) {}

    /**
     * Verify a Firebase ID token and return the verified identity.
     *
     * @return array{uid: string, phone_number: string}
     */
    public function verifyIdToken(string $idToken): array
    {
        if (trim($idToken) === '') {
            throw new InvalidArgumentException('Firebase ID token is required.');
        }

        // Verify signature, issuer, audience, expiration and revocation.
        $verifiedToken = $this->auth->verifyIdToken($idToken, true);

        $claims = $verifiedToken->claims();

        $uid = $claims->get('sub');
        $phoneNumber = $claims->get('phone_number');

        if (! is_string($uid) || $uid === '') {
            throw new InvalidArgumentException('Invalid Firebase user ID.');
        }

        if (! is_string($phoneNumber) || $phoneNumber === '') {
            throw new InvalidArgumentException(
                'The verified Firebase account does not contain a phone number.'
            );
        }

        return [
            'uid' => $uid,
            'phone_number' => $phoneNumber,
        ];
    }
}
